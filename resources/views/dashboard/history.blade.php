@extends('layouts.app')
@section('title', 'History')
@push('head')<script src="{{ asset('js/history.js') }}" defer></script>@endpush

@php
    $labels = $metrics->mapWithKeys(fn ($m) => [$m->metric => ['label' => $m->label, 'unit' => $m->unit]]);
    $first = $metrics->first()?->metric;
@endphp

@section('content')
<div id="history" class="cmd" data-url="{{ route('dashboard.api.history') }}" data-telemetry="history" data-first="{{ $first }}" data-range="{{ $defaultRange }}" data-temp-unit="{{ $unit }}" data-labels="{{ json_encode($labels) }}">
    <div class="page-head">
        <h1>History</h1>
        <p>How each reading changed over time. The green band is the target range.</p>
    </div>

    <div class="cluster mb-2">
        <div class="tabs" id="metric-tabs" role="group" aria-label="Sensor">
            @foreach ($metrics as $m)
                <button type="button" data-metric="{{ $m->metric }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ \Illuminate\Support\Str::before($m->label, ' (') }}</button>
            @endforeach
        </div>
    </div>
    <div class="cluster mb-2">
        <div class="tabs" id="range-tabs" role="group" aria-label="Period">
            @foreach (['1h' => '1 hour', '6h' => '6 hours', '24h' => '24 hours', '7d' => '7 days'] as $v => $l)
                <button type="button" data-range="{{ $v }}" aria-pressed="{{ $defaultRange === $v ? 'true' : 'false' }}">{{ $l }}</button>
            @endforeach
        </div>
    </div>

    <div class="chart-card">
        <h2 id="chart-title">&nbsp;</h2>
        <div id="chart" class="chart-wide mt-1" aria-live="polite"></div>
    </div>
    <div id="stats" class="stat-grid mt-2"></div>

    <section class="cmd-block">
        <div class="section-head"><h2>Download the data</h2></div>
        <p class="muted mt-1">Every reading as a spreadsheet file (CSV). Times are in UTC.</p>
        <div class="cluster mt-1">
            <a class="btn btn-sm" href="{{ route('dashboard.export', ['days' => 1]) }}">Last 24 hours</a>
            <a class="btn btn-sm" href="{{ route('dashboard.export', ['days' => 7]) }}">Last 7 days</a>
        </div>
    </section>
</div>
@endsection
