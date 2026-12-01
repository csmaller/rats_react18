@extends('admin.layout')

@section('title', 'Analytics')

@section('content')
    <div class="toolbar">
        <h1>Analytics</h1>
        <nav class="filters">
            <a href="{{ route('admin.analytics', ['range' => 'today', 'page' => $selected, 'metric' => $metric]) }}" @class(['current' => $range === 'today'])>Today</a>
            <a href="{{ route('admin.analytics', ['range' => '7', 'page' => $selected, 'metric' => $metric]) }}" @class(['current' => $range === '7'])>7 days</a>
            <a href="{{ route('admin.analytics', ['range' => '30', 'page' => $selected, 'metric' => $metric]) }}" @class(['current' => $range === '30'])>30 days</a>
        </nav>
    </div>

    <div class="stats">
        <div class="stat">
            <strong>{{ number_format($total) }}</strong>
            <span>Page views</span>
        </div>
        <div class="stat">
            <strong>{{ number_format($people) }}</strong>
            <span>Visitors</span>
        </div>
        <div class="stat">
            <strong>{{ number_format($pages->count()) }}</strong>
            <span>Pages seen</span>
        </div>
    </div>

    <p class="hint">Every public page is counted, including each section of the home page. Visitors stay anonymous.</p>

    @php
        $pointCount = max(count($series), 1);
        $peak = max(1, (int) collect($series)->max($metric));
        $ticks = array_values(array_unique([0, (int) ceil($peak / 2), $peak]));
        $width = 640;
        $height = 280;
        $left = 44;
        $top = 16;
        $plotWidth = $width - $left - 12;
        $plotHeight = $height - $top - 52;
        $slot = $plotWidth / $pointCount;
        $barWidth = max(2, $slot - 6);
        $labelEvery = $pointCount > 14 ? 5 : 1;
        $axis = $metric === 'views' ? 'Views' : 'Visitors';
        $unit = $metric === 'views' ? 'view' : 'visitor';
    @endphp

    <div class="panel chart-panel">
        <div class="chart-controls">
            <form class="chart-filter" method="GET" action="{{ route('admin.analytics') }}">
                <input type="hidden" name="range" value="{{ $range }}">
                <input type="hidden" name="metric" value="{{ $metric }}">
                <label>
                    Page
                    <select name="page" aria-label="Page" onchange="this.form.submit()">
                        @foreach ($labels as $path => $label)
                            <option value="{{ $path }}" @selected($selected === $path)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            </form>
            <nav class="filters">
                <a href="{{ route('admin.analytics', ['range' => $range, 'page' => $selected, 'metric' => 'visitors']) }}" @class(['current' => $metric === 'visitors'])>Visitors</a>
                <a href="{{ route('admin.analytics', ['range' => $range, 'page' => $selected, 'metric' => 'views']) }}" @class(['current' => $metric === 'views'])>Views</a>
            </nav>
        </div>
        <svg class="chart" viewBox="0 0 {{ $width }} {{ $height }}" role="img" aria-label="{{ $axis }} by date for {{ $labels[$selected] }}">
            <text class="chart-axis" x="14" y="128" transform="rotate(-90 14 128)" text-anchor="middle">{{ $axis }}</text>
            @foreach ($ticks as $tick)
                @php $y = $top + $plotHeight - ($tick / $peak) * $plotHeight; @endphp
                <line class="chart-grid" x1="{{ $left }}" y1="{{ $y }}" x2="{{ $width - 12 }}" y2="{{ $y }}"></line>
                <text class="chart-axis" x="{{ $left - 8 }}" y="{{ $y + 4 }}" text-anchor="end">{{ $tick }}</text>
            @endforeach
            @foreach ($series as $index => $point)
                @php
                    $amount = $point[$metric];
                    $barHeight = ($amount / $peak) * $plotHeight;
                    $x = $left + ($index * $slot) + (($slot - $barWidth) / 2);
                    $y = $top + $plotHeight - $barHeight;
                @endphp
                <g>
                    <title>{{ $point['label'] }}: {{ $amount }} {{ $amount === 1 ? $unit : $unit.'s' }}</title>
                    @if ($barHeight > 0)
                        <rect class="chart-bar" x="{{ $x }}" y="{{ $y }}" width="{{ $barWidth }}" height="{{ $barHeight }}"></rect>
                    @endif
                </g>
                @if ($index % $labelEvery === 0 || $index === $pointCount - 1)
                    <text class="chart-axis" x="{{ $left + ($index * $slot) + ($slot / 2) }}" y="{{ $height - 28 }}" text-anchor="middle">{{ $point['label'] }}</text>
                @endif
            @endforeach
            <text class="chart-axis" x="{{ $left + ($plotWidth / 2) }}" y="{{ $height - 8 }}" text-anchor="middle">Date</text>
        </svg>
    </div>

    <div class="panel">
        <table>
            <thead>
                <tr>
                    <th>Page</th>
                    <th>Views</th>
                    <th>Visitors</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pages as $page)
                    <tr>
                        <td>{{ $labels[$page->path] ?? $page->path }}</td>
                        <td>{{ number_format($page->view_count) }}</td>
                        <td>{{ number_format($page->visitor_count) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3">No visits in this period.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <h2>Recent visits</h2>
    <div class="panel">
        <table>
            <thead>
                <tr>
                    <th>When</th>
                    <th>Page</th>
                    <th>From</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($recent as $view)
                    <tr>
                        <td>{{ $view->created_at->timezone('America/Denver')->format('M j, g:i a') }}</td>
                        <td>{{ $labels[$view->path] ?? $view->path }}</td>
                        <td>{{ $view->source() }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3">No visits in this period.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
