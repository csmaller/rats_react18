<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Biography;
use App\Models\PageView;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function index(Request $request): View
    {
        $range = $request->query('range', '30');
        if (! in_array($range, ['today', '7', '30'], true)) {
            $range = '30';
        }

        $metric = $request->query('metric', 'visitors');
        if (! in_array($metric, ['visitors', 'views'], true)) {
            $metric = 'visitors';
        }

        $start = match ($range) {
            'today' => now('America/Denver')->startOfDay(),
            '7' => now('America/Denver')->subDays(6)->startOfDay(),
            default => now('America/Denver')->subDays(29)->startOfDay(),
        };

        $views = PageView::query()->where('created_at', '>=', $start);
        $pages = (clone $views)
            ->selectRaw('path, count(*) as view_count, count(distinct visitor) as visitor_count')
            ->groupBy('path')
            ->orderByDesc('view_count')
            ->get();

        $paths = $pages->pluck('path')->reject(fn ($path) => $path === '/#home')->values()->all();
        array_unshift($paths, '/#home');
        foreach (['/event/main-video', '/event/epk-song-list'] as $event) {
            if (! in_array($event, $paths, true)) {
                $paths[] = $event;
            }
        }
        $selected = $this->selectedPath($request->query('page'), $paths);

        $names = Biography::query()
            ->whereIn('slug', collect($paths)
                ->map(fn ($path) => str_starts_with($path, '/members/') ? substr($path, 9) : null)
                ->filter()
                ->unique()
                ->values())
            ->pluck('name', 'slug');

        $labels = collect($paths)->mapWithKeys(fn ($path) => [
            $path => $this->label($path, $names->all()),
        ]);

        return view('admin.analytics', [
            'range' => $range,
            'metric' => $metric,
            'selected' => $selected,
            'total' => (clone $views)->count(),
            'people' => (clone $views)->distinct()->count('visitor'),
            'pages' => $pages,
            'recent' => (clone $views)->latest()->limit(40)->get(),
            'labels' => $labels,
            'series' => $this->series($selected, $start),
        ]);
    }

    /**
     * @param  array<int, string>  $paths
     */
    private function selectedPath(mixed $page, array $paths): string
    {
        if (! is_string($page) || ! in_array($page, $paths, true)) {
            return '/#home';
        }

        return $page;
    }

    /**
     * @return array<int, array{date: string, label: string, visitors: int, views: int}>
     */
    private function series(string $path, Carbon $start): array
    {
        $counts = PageView::query()
            ->where('path', $path)
            ->where('created_at', '>=', $start)
            ->get(['visitor', 'created_at'])
            ->groupBy(fn (PageView $view) => $view->created_at->timezone('America/Denver')->toDateString())
            ->map(fn ($group) => [
                'visitors' => $group->unique('visitor')->count(),
                'views' => $group->count(),
            ]);

        $series = [];
        $day = $start->copy()->timezone('America/Denver')->startOfDay();
        $end = now('America/Denver')->startOfDay();

        while ($day->lte($end)) {
            $count = $counts[$day->toDateString()] ?? ['visitors' => 0, 'views' => 0];
            $series[] = [
                'date' => $day->toDateString(),
                'label' => $day->format('M j'),
                'visitors' => (int) $count['visitors'],
                'views' => (int) $count['views'],
            ];
            $day->addDay();
        }

        return $series;
    }

    /**
     * @param  array<string, string>  $names
     */
    private function label(string $path, array $names): string
    {
        $known = [
            '/' => 'Home',
            '/#home' => 'Home',
            '/#shows' => 'Home · Shows',
            '/#media' => 'Home · Media',
            '/gigs' => 'Gig Schedule',
            '/#contact' => 'Home · Contact',
            '/#songs' => 'Home · Songs',
            '/#epk' => 'Home · EPK',
            '/epk' => 'EPK',
            '/media' => 'Media',
            '/event/main-video' => 'Main video',
            '/event/epk-song-list' => 'EPK song list',
        ];

        if (isset($known[$path])) {
            return $known[$path];
        }

        if (str_starts_with($path, '/members/')) {
            $slug = substr($path, 9);

            return 'Member · '.($names[$slug] ?? $slug);
        }

        return $path;
    }
}
