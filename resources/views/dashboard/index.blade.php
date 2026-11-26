@extends('layouts.app')
@section('title', 'Live readings')
@push('head')<script src="{{ asset('js/dashboard.js') }}" defer></script>@endpush

@php
    $f = $unit === 'f';
    $fmt = function (array $m) use ($f) {
        if ($m['value'] === null) { return '–'; }
        $v = (float) $m['value'];
        if ($m['key'] === 'temperature_c' && $f) { $v = $v * 9 / 5 + 32; }
        if ($m['key'] === 'light_lux') { return $v >= 1000 ? number_format($v / 1000, 1).'k' : (string) round($v); }
        if (in_array($m['key'], ['water_distance_cm', 'temperature_c', 'humidity_pct'], true)) { return number_format($v, 1); }
        return (string) round($v);
    };
    $unitOf = fn (array $m) => $m['key'] === 'temperature_c' ? ($f ? '°F' : '°C') : ($m['unit'] ?? '');
    $pos = function (array $m, $v) {
        $lo = $m['scale']['min']; $hi = $m['scale']['max'];
        if ($m['scale']['log']) { $lo = 0; $hi = log10($hi + 1); $v = log10(max($v, 0) + 1); }
        return max(0, min(100, (($v - $lo) / ($hi - $lo)) * 100));
    };
    $dev = $snapshot['device'];
@endphp

@section('content')
<div id="live" class="cmd" data-url="{{ route('dashboard.api.latest') }}" data-temp-unit="{{ $unit }}">
    <div class="page-head">
        <h1>Live readings</h1>
        <p>What the greenhouse sees right now. This page updates by itself every few seconds.</p>
    </div>

    @include('dashboard._status')

    <section aria-labelledby="alerts-h" class="cmd-block">
        <div class="section-head"><h2 id="alerts-h">Active alerts</h2><a href="{{ route('dashboard.alerts') }}">Alert history</a></div>
        <div id="alert-list">
            @forelse ($snapshot['alerts'] as $a)
                <div class="alert-row {{ $a['severity'] }}">
                    <div><span class="title">{{ $a['message'] }}</span>@if ($a['detail'])<div class="small">{{ $a['detail'] }}</div>@endif</div>
                </div>
            @empty
                <p class="empty">No active alerts. Everything is within its target range.</p>
            @endforelse
        </div>
    </section>

    <section aria-labelledby="metrics-h" class="cmd-block">
        <div class="section-head"><h2 id="metrics-h">Sensors</h2><p class="cmd-legend" aria-hidden="true"><span class="status status-ok">In range</span><span class="status status-warn">Out of range</span><span class="status status-crit">Critical</span></p></div>
        <div class="metric-grid">
            @foreach ($snapshot['metrics'] as $m)
                <article class="metric" data-metric="{{ $m['key'] }}" data-status="{{ $m['status'] }}">
                    <header>
                        <h3>{{ $m['label'] }}</h3>
                        <span data-chip class="chip @if ($m['status'] === 'ok') chip-ok @elseif (in_array($m['status'], ['low', 'high'])) chip-warn @elseif ($m['status'] === 'critical') chip-bad @else chip-mute @endif">{{ $m['status_text'] }}</span>
                    </header>
                    <p class="value"><span data-v>{{ $fmt($m) }}</span><span class="unit" data-u>{{ $m['value'] === null ? '' : $unitOf($m) }}</span></p>
                    <div class="strip" aria-hidden="true">
                        @if ($m['min'] !== null || $m['max'] !== null)
                            @php($a = $m['min'] !== null ? $pos($m, $m['min']) : 0)
                            @php($b = $m['max'] !== null ? $pos($m, $m['max']) : 100)
                            <span class="band" data-band="{{ round($a, 1) }}:{{ round($b - $a, 1) }}"></span>
                        @endif
                        <span class="marker" data-marker @if ($m['value'] === null) hidden @endif></span>
                    </div>
                    <p class="strip-legend">
                        <span>@if ($m['min'] !== null){{ $m['key'] === 'temperature_c' && $f ? round($m['min'] * 9 / 5 + 32, 1) : rtrim(rtrim(number_format($m['min'], 1), '0'), '.') }}@else&nbsp;@endif</span>
                        <span>target range</span>
                        <span>@if ($m['max'] !== null){{ $m['key'] === 'temperature_c' && $f ? round($m['max'] * 9 / 5 + 32, 1) : rtrim(rtrim(number_format($m['max'], 1), '0'), '.') }}@else&nbsp;@endif</span>
                    </p>
                    @unless ($m['calibrated'])<p class="strip-note">Starting value. Calibrate it for your greenhouse.</p>@endunless
                </article>
            @endforeach
        </div>
    </section>

    <section aria-labelledby="equip-h" class="cmd-block">
        <div class="section-head"><h2 id="equip-h">Equipment</h2><a class="btn btn-sm" href="{{ route('dashboard.equipment') }}">Control equipment</a></div>
        <div class="equip-grid">
            @foreach ($snapshot['equipment'] as $e)
                <div class="equip" data-equip="{{ $e['key'] }}">
                    <h3>{{ $e['label'] }}</h3>
                    <p class="state"><span class="lamp @if ($e['is_on']) on @endif" data-lamp></span><span data-state>{{ $e['state'] }}</span></p>
                    <p class="meta" data-pending @if (! $e['pending']) hidden @endif>Waiting for the controller to confirm.</p>
                </div>
            @endforeach
        </div>
    </section>
</div>
@endsection
