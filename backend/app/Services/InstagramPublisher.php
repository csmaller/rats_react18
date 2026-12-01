<?php

namespace App\Services;

use App\Models\Gig;
use App\Models\MetaConnection;
use App\Support\InstagramImage;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class InstagramPublisher
{
    private const VERSION = 'v26.0';

    private const PAGE = 'rageagainstthesupremes';

    public function isConfigured(): bool
    {
        return filled(config('rats.meta_access_token'))
            || (bool) MetaConnection::query()->first()?->isConnected();
    }

    public function publishNewFlyer(Gig $gig, string $message): string
    {
        if ($gig->flyer_path === null || ! $this->isConfigured()) {
            return $message;
        }

        try {
            $connection = $this->connection();
        } catch (Throwable $e) {
            return $message.' '.$this->failure('Facebook', $e);
        }

        $notes = [];

        if (filled($connection->page_id)) {
            try {
                $this->publishFacebook($connection, $gig);
                $notes[] = 'Posted to Facebook.';
            } catch (Throwable $e) {
                $notes[] = $this->failure('Facebook', $e);
            }
        }

        if (filled($connection->ig_user_id)) {
            try {
                $this->publish($connection, $gig);
                $notes[] = 'Posted to Instagram.';
            } catch (Throwable $e) {
                $notes[] = $this->failure('Instagram', $e);
            }
        }

        return $message.' '.implode(' ', $notes);
    }

    private function connection(): MetaConnection
    {
        $token = config('rats.meta_access_token');

        if (is_string($token) && $token !== '') {
            return $this->fromEnvToken($token);
        }

        $stored = MetaConnection::query()->first();

        if ($stored?->isConnected()) {
            return $stored;
        }

        throw new RuntimeException('That token is not linked to @rageagainstthesupremes.');
    }

    private function fromEnvToken(string $token): MetaConnection
    {
        $instagram = $this->assignedInstagram($token);

        try {
            $page = $this->facebookPage($token);
        } catch (RuntimeException $e) {
            if (! $instagram instanceof MetaConnection) {
                throw $e;
            }

            $page = null;
        }

        if ($instagram instanceof MetaConnection) {
            if ($page instanceof MetaConnection) {
                $instagram->page_id = $page->page_id;
                $instagram->page_name = $page->page_name;
                $instagram->setAttribute('page_access_token', $page->access_token);
            }

            return $instagram;
        }

        if ($page instanceof MetaConnection) {
            return $page;
        }

        throw new RuntimeException('That token is not linked to @rageagainstthesupremes.');
    }

    private function assignedInstagram(string $token): ?MetaConnection
    {
        try {
            $response = Http::withToken($token)
                ->acceptJson()
                ->timeout(20)
                ->get($this->endpoint('me/assigned_instagram_accounts'), [
                    'fields' => 'id,username',
                    'limit' => 20,
                ]);
            $rows = $this->json($response)['data'] ?? [];
        } catch (RuntimeException) {
            return null;
        }

        if (! is_array($rows)) {
            return null;
        }

        $chosen = null;

        foreach ($rows as $row) {
            if (! is_array($row) || ! is_string($row['id'] ?? null) || $row['id'] === '') {
                continue;
            }

            $username = strtolower((string) ($row['username'] ?? ''));

            if ($username === self::PAGE || count($rows) === 1) {
                $chosen = $row;
                if ($username === self::PAGE) {
                    break;
                }
            }
        }

        if ($chosen === null) {
            return null;
        }

        $connection = new MetaConnection;
        $connection->forceFill([
            'page_name' => '@'.($chosen['username'] ?? self::PAGE),
            'ig_user_id' => $chosen['id'],
            'access_token' => $token,
        ]);

        return $connection;
    }

    private function facebookPage(string $token): ?MetaConnection
    {
        $pages = $this->pages($token, 'me/accounts');
        $connection = $this->matchingPage($pages, $token);

        if ($connection instanceof MetaConnection) {
            return $connection;
        }

        try {
            $assigned = $this->pages($token, 'me/assigned_pages');
        } catch (RuntimeException $e) {
            if ($pages === []) {
                $named = $this->pageByName($token);

                if ($named instanceof MetaConnection) {
                    return $named;
                }

                throw $e;
            }

            $assigned = [];
        }

        $connection = $this->matchingPage($assigned, $token);

        if ($connection instanceof MetaConnection) {
            return $connection;
        }

        $named = $this->pageByName($token);

        if ($named instanceof MetaConnection) {
            return $named;
        }

        throw new RuntimeException('That token is not linked to the rageagainstthesupremes Facebook Page.');
    }

    private function pageByName(string $token): ?MetaConnection
    {
        try {
            $page = $this->json(Http::withToken($token)
                ->acceptJson()
                ->timeout(20)
                ->get($this->endpoint(self::PAGE), [
                    'fields' => 'id,name,access_token,instagram_business_account{id,username}',
                ]));
        } catch (RuntimeException) {
            return null;
        }

        return $this->matchingPage([$page], $token);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function pages(string $token, string $path): array
    {
        $response = Http::withToken($token)
            ->acceptJson()
            ->timeout(20)
            ->get($this->endpoint($path), [
                'fields' => 'id,name,access_token,instagram_business_account{id,username}',
                'limit' => 50,
            ]);
        $data = $this->json($response)['data'] ?? [];

        return is_array($data) ? array_values(array_filter($data, 'is_array')) : [];
    }

    /**
     * @param  list<array<string, mixed>>  $pages
     */
    private function matchingPage(array $pages, string $token): ?MetaConnection
    {
        $candidates = [];

        foreach ($pages as $page) {
            if (! is_array($page)) {
                continue;
            }

            $pageId = $page['id'] ?? null;

            if (is_int($pageId)) {
                $pageId = (string) $pageId;
                $page['id'] = $pageId;
            }

            if (! is_string($pageId) || $pageId === '') {
                continue;
            }

            $candidates[] = $page;
        }

        $chosen = null;

        foreach ($candidates as $page) {
            $username = strtolower((string) ($page['instagram_business_account']['username'] ?? ''));
            $name = strtolower((string) ($page['name'] ?? ''));

            if ($username === self::PAGE || $name === self::PAGE) {
                $chosen = $page;
                break;
            }
        }

        if ($chosen === null && count($candidates) === 1) {
            $chosen = $candidates[0];
        }

        if ($chosen === null) {
            return null;
        }

        $pageToken = is_string($chosen['access_token'] ?? null) && $chosen['access_token'] !== ''
            ? $chosen['access_token']
            : $token;
        $instagramId = $chosen['instagram_business_account']['id'] ?? null;

        if ((! is_string($instagramId) || $instagramId === '') && ! array_key_exists('instagram_business_account', $chosen)) {
            try {
                $detail = $this->json(Http::withToken($pageToken)
                    ->acceptJson()
                    ->timeout(20)
                    ->get($this->endpoint($chosen['id']), [
                        'fields' => 'instagram_business_account{id,username}',
                    ]));
                $instagramId = $detail['instagram_business_account']['id'] ?? null;
            } catch (RuntimeException) {
                $instagramId = null;
            }
        }

        $connection = new MetaConnection;
        $connection->forceFill([
            'page_id' => $chosen['id'],
            'page_name' => $chosen['name'] ?? 'RATS',
            'ig_user_id' => is_string($instagramId) && $instagramId !== '' ? $instagramId : null,
            'access_token' => $pageToken,
        ]);

        return $connection;
    }

    private function publishFacebook(MetaConnection $connection, Gig $gig): void
    {
        if (! filled($connection->page_id)) {
            throw new RuntimeException('That token is not linked to the rageagainstthesupremes Facebook Page.');
        }

        $pageToken = $connection->getAttribute('page_access_token');
        $token = is_string($pageToken) && $pageToken !== '' ? $pageToken : (string) $connection->access_token;
        $result = $this->post($connection, $connection->page_id.'/photos', [
            'url' => $this->origin().$gig->flyer_path,
            'caption' => $this->caption($gig),
            'published' => true,
        ], $token);

        if (($result['id'] ?? '') === '') {
            throw new RuntimeException('Facebook did not accept the flyer.');
        }
    }

    private function publish(MetaConnection $connection, Gig $gig): void
    {
        $path = InstagramImage::jpeg($gig->flyer_path, $gig->id);
        $payload = [
            'image_url' => $this->origin().$path,
            'caption' => $this->caption($gig),
        ];
        $locationId = $this->locationId($connection, $gig->location);

        if ($locationId !== null) {
            $payload['location_id'] = $locationId;
        }

        $container = $this->post($connection, $connection->ig_user_id.'/media', $payload);
        $containerId = (string) ($container['id'] ?? '');

        if ($containerId === '') {
            throw new RuntimeException('Instagram did not accept the flyer.');
        }

        for ($attempt = 0; $attempt < 3; $attempt++) {
            $status = $this->get($connection, $containerId, ['fields' => 'status_code']);
            $code = (string) ($status['status_code'] ?? 'FINISHED');

            if ($code === 'FINISHED' || $code === 'PUBLISHED') {
                break;
            }

            if ($code === 'ERROR' || $code === 'EXPIRED') {
                throw new RuntimeException('Instagram could not prepare the flyer.');
            }

            if ($attempt < 2) {
                sleep(1);
            }
        }

        $this->post($connection, $connection->ig_user_id.'/media_publish', [
            'creation_id' => $containerId,
        ]);
    }

    private function caption(Gig $gig): string
    {
        $schedule = $gig->schedule();
        $lines = [
            $schedule['date_label'],
            $gig->venue,
        ];

        if (filled($gig->location)) {
            $lines[] = $gig->location;
        }

        $lines[] = $schedule['starts_at'].' – '.$schedule['ends_at'];

        if (filled($gig->description)) {
            $lines[] = '';
            $lines[] = $gig->description;
        }

        return mb_substr(implode("\n", $lines), 0, 2200);
    }

    private function locationId(MetaConnection $connection, ?string $location): ?string
    {
        $query = trim((string) $location);

        if ($query === '') {
            return null;
        }

        try {
            $response = Http::withToken((string) $connection->access_token)
                ->acceptJson()
                ->timeout(20)
                ->get($this->endpoint('pages/search'), [
                    'q' => $query,
                    'fields' => 'id,name',
                    'limit' => 5,
                ]);
            $rows = $this->json($response)['data'] ?? [];
        } catch (RuntimeException) {
            return null;
        }

        if (! is_array($rows)) {
            return null;
        }

        $needle = strtolower($query);

        foreach ($rows as $row) {
            if (! is_array($row) || ! isset($row['id'])) {
                continue;
            }

            $name = strtolower((string) ($row['name'] ?? ''));

            if ($name === $needle || str_contains($name, $needle) || str_contains($needle, $name)) {
                return (string) $row['id'];
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function post(MetaConnection $connection, string $path, array $payload, ?string $token = null): array
    {
        $response = Http::withToken($token ?: (string) $connection->access_token)
            ->acceptJson()
            ->timeout(20)
            ->post($this->endpoint($path), $payload);

        return $this->json($response);
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private function get(MetaConnection $connection, string $path, array $query): array
    {
        $response = Http::withToken($connection->access_token)
            ->acceptJson()
            ->timeout(20)
            ->get($this->endpoint($path), $query);

        return $this->json($response);
    }

    private function endpoint(string $path): string
    {
        return 'https://graph.facebook.com/'.self::VERSION.'/'.ltrim($path, '/');
    }

    private function origin(): string
    {
        if (request()->getHost() === 'ratsband.com') {
            return 'https://ratsband.com';
        }

        $configured = rtrim((string) config('rats.site_url'), '/');

        if (str_starts_with($configured, 'https://')) {
            return $configured;
        }

        return rtrim((string) config('app.url'), '/');
    }

    /**
     * @return array<string, mixed>
     */
    private function json(Response $response): array
    {
        if ($response->failed()) {
            throw new RuntimeException((string) ($response->json('error.message') ?: 'Meta returned an error.'));
        }

        $json = $response->json();

        return is_array($json) ? $json : [];
    }

    private function failure(string $network, Throwable $e): string
    {
        return $network.' did not post: '.rtrim($this->safe($e), '.').'.';
    }

    private function safe(Throwable $e): string
    {
        $message = preg_replace('/access_token=[^&\s]+/', 'access_token=redacted', $e->getMessage()) ?: 'Meta returned an error.';

        return mb_substr($message, 0, 240);
    }
}
