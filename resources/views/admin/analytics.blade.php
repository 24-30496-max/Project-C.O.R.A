@extends('layouts.app')
@section('title', 'Analytics')
@push('head')
<script src="{{ asset('js/vendor/echarts.min.js') }}" defer></script>
<script src="{{ asset('js/admin-analytics.js') }}" defer></script>
@endpush

@php
    $fmtTime = fn ($s) => $s >= 60 ? intdiv((int) $s, 60).'m '.((int) $s % 60).'s' : (int) $s.'s';
    $pagesPayload = $topPages->map(fn ($p) => [
        'path' => $p->path,
        'views' => (int) $p->views,
        'avg_label' => $p->avg_seconds ? $fmtTime(round($p->avg_seconds)) : '–',
    ])->values();
    $devicesPayload = $devices->map(fn ($d) => [
        'name' => ucfirst($d->device_type),
        'value' => (int) $d->views,
    ])->values();
@endphp

@section('content')
<div class="page-head">
    <div>
        <h1>Site analytics</h1>
        <p>How people use the public site and the dashboard. Visitors are counted by a scrambled session code, never by name or address.</p>
    </div>
</div>

<div class="stat-grid">
    <div class="stat"><div class="n">{{ number_format($summary['views_today']) }}</div><div class="l">Page views today</div></div>
    <div class="stat"><div class="n">{{ number_format($summary['views_7d']) }}</div><div class="l">Page views, 7 days</div></div>
    <div class="stat"><div class="n">{{ number_format($summary['visitors_7d']) }}</div><div class="l">Visitors, 7 days</div></div>
    <div class="stat"><div class="n">{{ $summary['avg_seconds'] ? $fmtTime($summary['avg_seconds']) : '–' }}</div><div class="l">Average time on page</div></div>
    <div class="stat"><div class="n">{{ number_format($summary['members']) }}</div><div class="l">Accounts</div></div>
    <div class="stat {{ $summary['pending_users'] > 0 ? 'stat-warn' : '' }}"><div class="n">{{ number_format($summary['pending_users']) }}</div><div class="l"><a href="{{ route('admin.users') }}">Awaiting approval</a></div></div>
    <div class="stat {{ $summary['new_messages'] > 0 ? 'stat-warn' : '' }}"><div class="n">{{ number_format($summary['new_messages']) }}</div><div class="l"><a href="{{ route('admin.messages') }}">New messages</a></div></div>
    <div class="stat {{ $summary['errors_7d'] > 0 ? 'stat-warn' : '' }}"><div class="n">{{ number_format($summary['errors_7d']) }}</div><div class="l"><a href="{{ route('admin.errors') }}">Errors, 7 days</a></div></div>
</div>

<section class="chart-card mt-3" aria-labelledby="trend-h">
    <h2 id="trend-h">Last 14 days</h2>
    <div class="analytics-chart analytics-chart-trend mt-1" data-analytics-trend="{{ json_encode($series) }}" role="img" aria-label="Dual-axis combo chart of page views and visitors for each of the last 14 days. A table follows."></div>
    <details class="mt-2">
        <summary>View as a table</summary>
        <div class="table-wrap mt-1"><table class="data">
            <thead><tr><th>Day</th><th class="num">Page views</th><th class="num">Visitors</th></tr></thead>
            <tbody>@foreach ($series as $d)<tr><td>{{ $d['label'] }}</td><td class="num">{{ $d['views'] }}</td><td class="num">{{ $d['visitors'] }}</td></tr>@endforeach</tbody>
        </table></div>
    </details>
</section>

<div class="grid grid-2 mt-3">
    <section class="chart-card" aria-labelledby="pages-h">
        <h2 id="pages-h" class="mb-2">Most visited pages (30 days)</h2>
        @if ($topPages->isEmpty())
            <p class="empty">No page views recorded yet. Browse the public site and they will appear here.</p>
        @else
            <div class="analytics-chart analytics-chart-pages" data-analytics-pages="{{ json_encode($pagesPayload) }}" role="img" aria-label="Horizontal bar chart of most visited pages in the last 30 days."></div>
        @endif
    </section>

    <section class="chart-card" aria-labelledby="devices-h">
        <h2 id="devices-h" class="mb-2">Devices (30 days)</h2>
        @if ($devices->isEmpty())
            <p class="empty">No data yet.</p>
        @else
            <div class="analytics-chart analytics-chart-devices" data-analytics-devices="{{ json_encode($devicesPayload) }}" role="img" aria-label="Donut chart of device types in the last 30 days."></div>
            <ul class="analytics-device-pills">
                @foreach ($devices as $d)
                    <li><span class="chip chip-mute">{{ ucfirst($d->device_type) }}: <strong>{{ number_format($d->views) }}</strong></span></li>
                @endforeach
            </ul>
        @endif
    </section>
</div>

<section class="mt-3" aria-labelledby="art-h">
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
</section>
@endsection
