@extends('layouts.app')
@section('title', 'Target ranges')

@section('content')
<div class="cmd">
<div class="page-head">
    <div>
        <h1>Target ranges</h1>
        <p>Configure the sensor limits that trigger alerts and highlight green zones on your charts. Leave fields blank for no limit, use 0 seconds for continuous actuator runs, and mark each sensor Calibrated once field-tested.</p>
    </div>
</div>

@can('administer')
@php
    $totalCount = $ranges->count();
    $calibratedCount = $ranges->filter(fn ($r) => (bool) old("ranges.{$r->metric}.calibrated", $r->is_calibrated))->count();
    $invertedHints = [
        'soil_raw' => 'Higher = Drier',
        'water_distance_cm' => 'Larger = Lower Tank',
    ];
    $reading = $latestReading ?? null;
@endphp
<form class="targets-form" method="post" action="{{ route('dashboard.targets.update') }}" data-targets-form novalidate>
    @csrf @method('PUT')

    <div class="targets-summary">
        <span class="chip {{ $calibratedCount === $totalCount ? 'chip-ok' : 'chip-warn' }}" data-cal-summary>
            <span data-cal-count>{{ $calibratedCount }} of {{ $totalCount }} calibrated</span>
        </span>
        @if ($reading?->recorded_at)
            <span class="targets-reading-time muted">Live reference from {{ $reading->recorded_at->diffForHumans() }}</span>
        @endif
    </div>

    <div class="targets-list">
        @foreach ($ranges as $r)
            @php
                $isCalibrated = (bool) old("ranges.{$r->metric}.calibrated", $r->is_calibrated);
                $isDhtFault = $reading && ! $reading->dht_ok && in_array($r->metric, ['temperature_c', 'humidity_pct'], true);
                $liveVal = ($reading && ! $isDhtFault) ? $reading->{$r->metric} : null;
                $formattedLive = $liveVal !== null ? rtrim(rtrim(number_format((float) $liveVal, 2), '0'), '.') : null;
            @endphp
            <section class="range-row {{ $isCalibrated ? 'is-calibrated' : 'is-uncalibrated' }}" data-range-card aria-labelledby="range-title-{{ $r->metric }}">
                <div class="range-meta">
                    <span class="range-index" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                    <span class="range-status-bar" aria-hidden="true"></span>
                    <div class="range-title-group">
                        <h2 id="range-title-{{ $r->metric }}" class="name">
                            {{ $r->label }}
                            @if ($r->unit)<span class="range-unit">({{ $r->unit }})</span>@endif
                        </h2>
                        <div class="range-submeta">
                            @if (isset($invertedHints[$r->metric]))
                                <span class="range-hint-pill">{{ $invertedHints[$r->metric] }}</span>
                            @endif
                            @if ($isDhtFault)
                                <span class="range-live range-live-fault">Live: Sensor fault</span>
                            @elseif ($formattedLive !== null)
                                <span class="range-live">Live: <strong>{{ $formattedLive }}@if ($r->unit) {{ $r->unit }}@endif</strong></span>
                            @elseif ($reading)
                                <span class="range-live range-live-empty">Live: –</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="range-main">
                    <div class="range-fields">
                        <div class="field">
                            <label for="min-{{ $r->metric }}">Minimum</label>
                            <input id="min-{{ $r->metric }}" type="number" step="any" name="ranges[{{ $r->metric }}][min]" value="{{ old("ranges.{$r->metric}.min", $r->min_value) }}">
                        </div>
                        <div class="field">
                            <label for="max-{{ $r->metric }}">Maximum</label>
                            <input id="max-{{ $r->metric }}" type="number" step="any" name="ranges[{{ $r->metric }}][max]" value="{{ old("ranges.{$r->metric}.max", $r->max_value) }}" @if ($errors->has("ranges.{$r->metric}.max")) aria-invalid="true" @endif>
                            @if ($errors->has("ranges.{$r->metric}.max"))<p class="error">{{ $errors->first("ranges.{$r->metric}.max") }}</p>@endif
                        </div>
                        <div class="field">
                            <label for="ton-{{ $r->metric }}">Time of ON (seconds)</label>
                            <input id="ton-{{ $r->metric }}" type="number" step="1" min="0" max="3600" name="ranges[{{ $r->metric }}][time_on_seconds]" value="{{ old("ranges.{$r->metric}.time_on_seconds", $r->time_on_seconds) }}" @if ($errors->has("ranges.{$r->metric}.time_on_seconds")) aria-invalid="true" @endif>
                            @if ($errors->has("ranges.{$r->metric}.time_on_seconds"))<p class="error">{{ $errors->first("ranges.{$r->metric}.time_on_seconds") }}</p>@endif
                        </div>
                        <div class="field">
                            <label for="rep-{{ $r->metric }}">Max SMS alerts</label>
                            <input id="rep-{{ $r->metric }}" type="number" step="1" min="0" max="20" name="ranges[{{ $r->metric }}][max_alert_repeats]" value="{{ old("ranges.{$r->metric}.max_alert_repeats", $r->max_alert_repeats ?? 5) }}" @if ($errors->has("ranges.{$r->metric}.max_alert_repeats")) aria-invalid="true" @endif>
                            @if ($errors->has("ranges.{$r->metric}.max_alert_repeats"))<p class="error">{{ $errors->first("ranges.{$r->metric}.max_alert_repeats") }}</p>@endif
                        </div>
                    </div>

                    @if ($r->note)<p class="note">{{ $r->note }}</p>@endif
                </div>

                <div class="range-cal">
                    <input type="hidden" name="ranges[{{ $r->metric }}][calibrated]" value="0">
                    <label class="cal-toggle" for="cal-{{ $r->metric }}">
                        <input id="cal-{{ $r->metric }}" class="cal-toggle-input" type="checkbox" name="ranges[{{ $r->metric }}][calibrated]" value="1" data-cal-toggle @checked($isCalibrated)>
                        <span class="cal-toggle-track" aria-hidden="true"></span>
                        <span class="cal-toggle-text">Calibrated</span>
                    </label>
                </div>
            </section>
        @endforeach
    </div>

    <div class="form-actions targets-actions">
        <span class="targets-actions-hint muted">Applies to website alerts and chart green zones.</span>
        <button class="btn btn-primary" type="submit">Save target ranges</button>
    </div>
</form>
<p class="muted mt-2 maxw-m">These values control the website's alerts and bands. The greenhouse's own rules run on the controller and use the values programmed into its firmware, so change both when you recalibrate.</p>
@else
<div class="table-wrap"><table class="data">
    <thead><tr><th>Measurement</th><th class="num">Minimum</th><th class="num">Maximum</th><th class="num">Time of ON</th><th class="num">Max SMS alerts</th><th>Status</th></tr></thead>
    <tbody>
    @foreach ($ranges as $r)
        <tr>
            <td>{{ $r->label }}</td>
            <td class="num">{{ $r->min_value !== null ? rtrim(rtrim(number_format($r->min_value, 2), '0'), '.') : '–' }} {{ $r->unit }}</td>
            <td class="num">{{ $r->max_value !== null ? rtrim(rtrim(number_format($r->max_value, 2), '0'), '.') : '–' }} {{ $r->unit }}</td>
            <td class="num">{{ (int) $r->time_on_seconds }} s</td>
            <td class="num">{{ $r->max_alert_repeats ?? 5 }}</td>
            <td><span class="chip @unless ($r->is_calibrated) chip-warn @endunless">{{ $r->is_calibrated ? 'Calibrated' : 'Starting value' }}</span></td>
        </tr>
    @endforeach
    </tbody>
</table></div>
<p class="muted mt-2">Only an Owner/Admin can change these.</p>
@endcan
</div>
@endsection
