<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MetaConnection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class InstagramController extends Controller
{
    private const VERSION = 'v26.0';

    public function edit(Request $request): View
    {
        return view('admin.instagram', [
            'connection' => MetaConnection::current(),
            'redirectUri' => $this->redirectUri($request),
            'pages' => $request->session()->get('meta_pages', []),
            'usingEnvToken' => filled(config('rats.meta_access_token')),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $connection = MetaConnection::current();
        $data = $request->validate([
            'app_id' => ['required', 'string', 'max:64'],
            'app_secret' => [$connection->exists && filled($connection->app_secret) ? 'nullable' : 'required', 'string', 'max:255'],
        ]);
        $appId = trim($data['app_id']);

        if ($connection->exists && $connection->app_id !== $appId) {
            $connection->fill([
                'page_id' => null,
                'page_name' => null,
                'ig_user_id' => null,
                'access_token' => null,
            ]);
            $connection->connected_at = null;
        }

        $connection->app_id = $appId;

        if (filled($data['app_secret'] ?? null)) {
            $connection->app_secret = $data['app_secret'];
        }

        $connection->save();

        return redirect()
            ->route('admin.instagram.edit')
            ->with('status', 'Meta app saved.');
    }

    public function connect(Request $request): RedirectResponse
    {
        $connection = MetaConnection::current();

        if (! $connection->isReady()) {
            return redirect()
                ->route('admin.instagram.edit')
                ->withErrors(['app_id' => 'Save the Meta app ID and secret first.']);
        }

        $state = Str::random(40);
        $request->session()->put('meta_state', $state);

        $query = http_build_query([
            'client_id' => $connection->app_id,
            'redirect_uri' => $this->redirectUri($request),
            'state' => $state,
            'response_type' => 'code',
            'scope' => 'pages_show_list,pages_read_engagement,instagram_basic,instagram_content_publish,business_management',
        ]);

        return redirect()->away('https://www.facebook.com/'.self::VERSION.'/dialog/oauth?'.$query);
    }

    public function callback(Request $request): RedirectResponse
    {
        $expected = $request->session()->pull('meta_state');

        if (! is_string($expected) || ! hash_equals($expected, $request->string('state')->toString())) {
            return $this->fail('Instagram connection was cancelled.');
        }

        if ($request->filled('error')) {
            $reason = trim($request->string('error_description')->toString());

            return $this->fail($reason !== '' ? $reason : 'Instagram connection was cancelled.');
        }

        $connection = MetaConnection::current();

        if (! $connection->isReady()) {
            return $this->fail('Save the Meta app ID and secret first.');
        }

        try {
            $pages = $this->pages($connection, $request->string('code')->toString(), $request);
        } catch (Throwable $e) {
            return $this->fail($e->getMessage());
        }

        if ($pages === []) {
            return $this->fail('That login has no Instagram professional account on a Facebook Page.');
        }

        if (count($pages) === 1) {
            $this->storePage($connection, $pages[0]);

            return redirect()
                ->route('admin.instagram.edit')
                ->with('status', 'Instagram connected.');
        }

        $request->session()->put('meta_pages', $pages);

        return redirect()
            ->route('admin.instagram.edit')
            ->with('status', 'Choose the Page that should receive new gigs.');
    }

    public function choose(Request $request): RedirectResponse
    {
        $pages = $request->session()->get('meta_pages', []);
        $index = $request->integer('page');
        $page = is_array($pages) ? ($pages[$index] ?? null) : null;

        if (! is_array($page) || ! isset($page['ig_user_id'], $page['access_token'])) {
            return $this->fail('Choose a Page to connect.');
        }

        $this->storePage(MetaConnection::current(), $page);
        $request->session()->forget('meta_pages');

        return redirect()
            ->route('admin.instagram.edit')
            ->with('status', 'Instagram connected.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $connection = MetaConnection::query()->first();

        if ($connection) {
            $connection->fill([
                'page_id' => null,
                'page_name' => null,
                'ig_user_id' => null,
                'access_token' => null,
            ]);
            $connection->connected_at = null;
            $connection->save();
        }

        $request->session()->forget('meta_pages');

        return redirect()
            ->route('admin.instagram.edit')
            ->with('status', 'Instagram disconnected.');
    }

    /**
     * @param  array{page_id?: string, page_name?: string, ig_user_id: string, access_token: string}  $page
     */
    private function storePage(MetaConnection $connection, array $page): void
    {
        $connection->fill([
            'page_id' => $page['page_id'] ?? null,
            'page_name' => $page['page_name'] ?? null,
            'ig_user_id' => $page['ig_user_id'],
            'access_token' => $page['access_token'],
        ]);
        $connection->connected_at = now();
        $connection->save();
    }

    /**
     * @return list<array{page_id: string, page_name: string, ig_user_id: string, access_token: string}>
     */
    private function pages(MetaConnection $connection, string $code, Request $request): array
    {
        $redirect = $this->redirectUri($request);
        $short = $this->token([
            'client_id' => $connection->app_id,
            'client_secret' => $connection->app_secret,
            'redirect_uri' => $redirect,
            'code' => $code,
        ]);
        $long = $this->token([
            'grant_type' => 'fb_exchange_token',
            'client_id' => $connection->app_id,
            'client_secret' => $connection->app_secret,
            'fb_exchange_token' => $short,
        ]);
        $accountsResponse = Http::withToken($long)
            ->acceptJson()
            ->timeout(20)
            ->get($this->endpoint('me/accounts'), ['fields' => 'id,name,access_token']);

        if ($accountsResponse->failed()) {
            throw new RuntimeException((string) ($accountsResponse->json('error.message') ?: 'Meta did not list the Pages.'));
        }

        $accounts = $accountsResponse->json('data');
        $pages = [];

        foreach (is_array($accounts) ? $accounts : [] as $account) {
            if (! is_array($account) || ! isset($account['id'], $account['access_token'])) {
                continue;
            }

            $detail = Http::withToken($account['access_token'])
                ->acceptJson()
                ->timeout(20)
                ->get($this->endpoint((string) $account['id']), ['fields' => 'instagram_business_account'])
                ->json('instagram_business_account.id');

            if (! is_string($detail) || $detail === '') {
                continue;
            }

            $pages[] = [
                'page_id' => (string) $account['id'],
                'page_name' => (string) ($account['name'] ?? 'Facebook Page'),
                'ig_user_id' => $detail,
                'access_token' => (string) $account['access_token'],
            ];
        }

        return $pages;
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function token(array $query): string
    {
        $response = Http::asForm()
            ->acceptJson()
            ->timeout(20)
            ->post($this->endpoint('oauth/access_token'), $query);

        if ($response->failed()) {
            throw new RuntimeException((string) ($response->json('error.message') ?: 'Meta did not return an access token.'));
        }

        $token = $response->json('access_token');

        if (! is_string($token) || $token === '') {
            throw new RuntimeException('Meta did not return an access token.');
        }

        return $token;
    }

    private function endpoint(string $path): string
    {
        return 'https://graph.facebook.com/'.self::VERSION.'/'.ltrim($path, '/');
    }

    private function redirectUri(Request $request): string
    {
        if ($request->getHost() === 'ratsband.com') {
            return 'https://ratsband.com/admin/instagram/callback';
        }

        return route('admin.instagram.callback');
    }

    private function fail(string $message): RedirectResponse
    {
        $message = preg_replace('/(client_secret|access_token|code)=[^&\s]+/', '$1=redacted', $message) ?: 'Instagram connection failed.';

        return redirect()
            ->route('admin.instagram.edit')
            ->withErrors(['app_id' => mb_substr($message, 0, 240)]);
    }
}
