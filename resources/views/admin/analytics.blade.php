@extends('layouts.app')
@section('title', 'Analytics')

@php
    $fmtTime = fn ($s) => $s >= 60 ? intdiv((int) $s, 60).'m '.((int) $s % 60).'s' : (int) $s.'s';
    $max = max(1, collect($series)->max('views'));
    $step = $max <= 10 ? 2 : (int) (10 ** floor(log10($max)));
    $top = (int) (ceil($max / $step) * $step);
    $W = 720; $H = 240; $L = 40; $B = 32; $T = 10;
    $slot = ($W - $L - 8) / count($series);
    $bw = $slot * 0.34;
    $Y = fn ($v) => $T + (1 - $v / $top) * ($H - $T - $B);
@endphp

@section('content')
<div class="page-head">
    <h1>Site analytics</h1>
    <p>How people use the public site and the dashboard. Visitors are counted by a scrambled session code, never by name or address.</p>
</div>

<div class="stat-grid">
    <div class="stat"><div class="n">{{ number_format($summary['views_today']) }}</div><div class="l">Page views today</div></div>
    <div class="stat"><div class="n">{{ number_format($summary['views_7d']) }}</div><div class="l">Page views, 7 days</div></div>
    <div class="stat"><div class="n">{{ number_format($summary['visitors_7d']) }}</div><div class="l">Visitors, 7 days</div></div>
    <div class="stat"><div class="n">{{ $summary['avg_seconds'] ? $fmtTime($summary['avg_seconds']) : '–' }}</div><div class="l">Average time on page</div></div>
    <div class="stat"><div class="n">{{ number_format($summary['members']) }}</div><div class="l">Accounts</div></div>
    <div class="stat"><div class="n">{{ $summary['pending_users'] }}</div><div class="l"><a href="{{ route('admin.users') }}">Awaiting approval</a></div></div>
    <div class="stat"><div class="n">{{ $summary['new_messages'] }}</div><div class="l"><a href="{{ route('admin.messages') }}">New messages</a></div></div>
    <div class="stat"><div class="n">{{ $summary['errors_7d'] }}</div><div class="l"><a href="{{ route('admin.errors') }}">Errors, 7 days</a></div></div>
</div>

<section class="chart-card mt-3" aria-labelledby="trend-h">
    <h2 id="trend-h">Last 14 days</h2>
    <div class="chart-wide mt-1">
        <svg viewBox="0 0 {{ $W }} {{ $H }}" role="img" aria-label="Bar chart of page views and visitors for each of the last 14 days. A table follows.">
            @for ($i = 0; $i <= 4; $i++)
                @php($v = $top * $i / 4)
                <line class="ch-axis" x1="{{ $L }}" x2="{{ $W - 8 }}" y1="{{ $Y($v) }}" y2="{{ $Y($v) }}"/>
                <text class="ch-text" x="{{ $L - 6 }}" y="{{ $Y($v) + 4 }}" text-anchor="end">{{ round($v) }}</text>
            @endfor
            @foreach ($series as $i => $d)
                @php($x = $L + $i * $slot + $slot * 0.12)
                <rect class="ch-bar" x="{{ round($x, 1) }}" y="{{ round($Y($d['views']), 1) }}" width="{{ round($bw, 1) }}" height="{{ round(($H - $B) - $Y($d['views']), 1) }}"><title>{{ $d['label'] }}: {{ $d['views'] }} views</title></rect>
                <rect class="ch-bar2" x="{{ round($x + $bw + 2, 1) }}" y="{{ round($Y($d['visitors']), 1) }}" width="{{ round($bw, 1) }}" height="{{ round(($H - $B) - $Y($d['visitors']), 1) }}"><title>{{ $d['label'] }}: {{ $d['visitors'] }} visitors</title></rect>
                @if ($i % 2 === 0)<text class="ch-text" x="{{ round($x + $bw, 1) }}" y="{{ $H - 10 }}" text-anchor="middle">{{ $d['label'] }}</text>@endif
            @endforeach
        </svg>
    </div>
    <p class="legend"><span><i class="ch-bar-key"></i>Page views</span><span><i class="ch-bar2-key"></i>Visitors</span></p>
    <details class="mt-2">
        <summary>View as a table</summary>
        <div class="table-wrap mt-1"><table class="data">
            <thead><tr><th>Day</th><th class="num">Page views</th><th class="num">Visitors</th></tr></thead>
            <tbody>@foreach ($series as $d)<tr><td>{{ $d['label'] }}</td><td class="num">{{ $d['views'] }}</td><td class="num">{{ $d['visitors'] }}</td></tr>@endforeach</tbody>
        </table></div>
    </details>
</section>

<div class="grid grid-2 mt-3">
    <section aria-labelledby="pages-h">
        <h2 id="pages-h" class="mb-2">Most visited pages (30 days)</h2>
        @if ($topPages->isEmpty())
            <p class="empty">No page views recorded yet. Browse the public site and they will appear here.</p>
        @else
        <div class="table-wrap"><table class="data">
            <thead><tr><th>Page</th><th class="num">Views</th><th class="num">Avg. time</th></tr></thead>
            <tbody>
            @foreach ($topPages as $p)
                <tr><td>{{ $p->path }}</td><td class="num">{{ $p->views }}</td><td class="num">{{ $p->avg_seconds ? $fmtTime(round($p->avg_seconds)) : '–' }}</td></tr>
            @endforeach
            </tbody>
        </table></div>
        @endif
    </section>
    <section aria-labelledby="art-h">
        <h2 id="art-h" class="mb-2">Articles</h2>
        <div class="table-wrap"><table class="data">
            <thead><tr><th>Article</th><th class="num">Views</th><th class="num">Likes</th><th class="num">Shares</th><th class="num">Comments</th></tr></thead>
            <tbody>
            @forelse ($articles as $a)
                <tr><td>{{ \Illuminate\Support\Str::limit($a->title, 44) }}</td><td class="num">{{ $a->page_views_count }}</td><td class="num">{{ $a->likes_count }}</td><td class="num">{{ $a->shares_count }}</td><td class="num">{{ $a->comments_count }}</td></tr>
            @empty
                <tr><td colspan="5">No articles yet.</td></tr>
            @endforelse
            </tbody>
        </table></div>

        <h2 class="mb-2 mt-3">Devices (30 days)</h2>
        <div class="table-wrap"><table class="data">
            <thead><tr><th>Device</th><th class="num">Views</th></tr></thead>
            <tbody>
            @forelse ($devices as $d)
                <tr><td>{{ ucfirst($d->device_type) }}</td><td class="num">{{ $d->views }}</td></tr>
            @empty
                <tr><td colspan="2">No data yet.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>
</div>
@endsection
