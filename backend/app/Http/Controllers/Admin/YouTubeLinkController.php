<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\YouTubeLinkRequest;
use App\Models\MediaLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class YouTubeLinkController extends Controller
{
    public function index(): View
    {
        return view('admin.videos.index', [
            'links' => $this->query()->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.videos.form', [
            'link' => new MediaLink(['is_published' => true]),
        ]);
    }

    public function store(YouTubeLinkRequest $request): RedirectResponse
    {
        $payload = $this->payload($request);

        DB::transaction(function () use ($payload): void {
            $link = MediaLink::query()->create($payload);
            $this->place($link, (int) $payload['sort_order']);
        });

        return redirect()
            ->route('admin.youtube.index')
            ->with('status', 'Video link added. It shows in the Videos section.');
    }

    public function edit(MediaLink $youtube): View
    {
        return view('admin.videos.form', [
            'link' => $this->video($youtube),
        ]);
    }

    public function update(YouTubeLinkRequest $request, MediaLink $youtube): RedirectResponse
    {
        $link = $this->video($youtube);
        $payload = $this->payload($request, $link);
        $orderChanged = (int) $link->sort_order !== (int) $payload['sort_order'];

        DB::transaction(function () use ($link, $payload, $orderChanged): void {
            $link->update($payload);

            if ($orderChanged) {
                $this->place($link, (int) $payload['sort_order']);
            } else {
                $this->compact();
            }
        });

        return redirect()
            ->route('admin.youtube.index')
            ->with('status', 'Video link updated.');
    }

    public function destroy(MediaLink $youtube): RedirectResponse
    {
        DB::transaction(function () use ($youtube): void {
            $this->video($youtube)->delete();
            $this->compact();
        });

        return redirect()
            ->route('admin.youtube.index')
            ->with('status', 'Video link removed.');
    }

    /**
     * @return array{type: string, title: string, url: string, platform: string, sort_order: int, is_published: bool}
     */
    private function payload(YouTubeLinkRequest $request, ?MediaLink $link = null): array
    {
        $data = $request->validated();

        if ($data['sort_order'] === null) {
            $data['sort_order'] = $link?->sort_order ?? ((int) $this->query()->max('sort_order') + 1);
        }

        return [
            'type' => MediaLink::TYPE_VIDEO,
            'title' => $data['title'],
            'url' => $data['url'],
            'platform' => 'youtube',
            'sort_order' => $data['sort_order'],
            'is_published' => $data['is_published'],
        ];
    }

    private function query()
    {
        return $this->videos()
            ->orderBy('sort_order')
            ->orderBy('title')
            ->orderBy('id');
    }

    private function videos()
    {
        return MediaLink::query()
            ->where('type', MediaLink::TYPE_VIDEO)
            ->where('platform', 'youtube');
    }

    private function place(MediaLink $link, int $position): void
    {
        $ordered = $this->orderedVideos()
            ->reject(fn (MediaLink $video): bool => $video->is($link))
            ->values();
        $index = min(max($position, 1), $ordered->count() + 1) - 1;
        $ordered->splice($index, 0, [$link]);
        $this->writeOrder($ordered);
    }

    private function compact(): void
    {
        $this->writeOrder($this->orderedVideos());
    }

    /**
     * @param \Illuminate\Support\Collection<int, MediaLink> $videos
     */
    private function writeOrder($videos): void
    {
        foreach ($videos->values() as $offset => $video) {
            $number = $offset + 1;

            if ((int) $video->sort_order !== $number) {
                $video->forceFill(['sort_order' => $number])->save();
            }
        }
    }

    /**
     * @return \Illuminate\Support\Collection<int, MediaLink>
     */
    private function orderedVideos()
    {
        return $this->query()->get();
    }

    private function video(MediaLink $link): MediaLink
    {
        abort_unless(
            $link->type === MediaLink::TYPE_VIDEO && $link->platform === 'youtube',
            404,
        );

        return $link;
    }
}
