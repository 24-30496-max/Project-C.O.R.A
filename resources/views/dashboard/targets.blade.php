@extends('layouts.app')
@section('title', 'Target Ranges & Calibration')

@section('content')
<div class="cmd">
<div class="page-head">
    <div>
        <p class="profile-eyebrow">Greenhouse 01 / Sensor Configuration</p>
        <h1>Target Ranges &amp; Calibration</h1>
        <p>Set sensor thresholds, actuator run times, and limits on SMS alerts.</p>
    </div>
</div>

@can('administer')
@php
    $totalCount = $ranges->count();
    $calibratedCount = $ranges->filter(fn ($r) => (bool) old("ranges.{$r->metric}.calibrated", $r->is_calibrated))->count();
    $sensorTitles = [
        'temperature_c' => 'Temperature',
        'humidity_pct' => 'Humidity',
        'soil_moisture' => 'Soil Moisture',
        'soil_raw' => 'Soil Moisture',
        'light_lux' => 'Ambient Light',
        'water_distance_cm' => 'Water Reservoir Level',
        'gas_raw' => 'Air Quality / Gas',
    ];
    $equipmentLabels = [
        'temperature_c' => 'Controls Exhaust Fan',
        'humidity_pct' => 'Controls Misting System',
        'soil_moisture' => 'Controls Irrigation Pump',
        'soil_raw' => 'Controls Irrigation Pump',
        'light_lux' => 'Alert only',
        'water_distance_cm' => 'Alert only',
        'gas_raw' => 'Controls Ventilation Fans',
    ];
    $invertedHints = [
        'water_distance_cm' => 'Larger = Lower Tank',
    ];
    $reading = $latestReading ?? null;
    $readingAt = $reading?->recorded_at;
    $isLive = $readingAt ? $readingAt->greaterThanOrEqualTo(now()->subSeconds(30)) : false;
    $faultCount = 0;
    if ($reading) {
        foreach (\App\Models\SensorReading::METRICS as $metric) {
            $isDhtFault = ! $reading->dht_ok && in_array($metric, ['temperature_c', 'humidity_pct'], true);
            $val = $reading->{$metric};
            if ($metric === 'soil_moisture' && $val === null) {
                $val = \App\Support\SensorConverter::soilPct($reading->soil_raw);
            }
            $valid = ! $isDhtFault && $val !== null && is_numeric($val) && is_finite((float) $val);
            if (! $valid) {
                $faultCount++;
            }
        }
    }
@endphp
<form class="targets-form" method="post" action="{{ route('dashboard.targets.update') }}" data-targets-form novalidate>
    @csrf @method('PUT')

    <div class="targets-summary-card">
        <div class="targets-summary-left">
            <span class="targets-summary-label">Calibration progress</span>
            <span class="chip {{ $calibratedCount === $totalCount ? 'chip-ok' : 'chip-warn' }}" data-cal-summary>
                <span data-cal-count>{{ $calibratedCount }} of {{ $totalCount }} sensors calibrated</span>
            </span>
        </div>
        <div class="targets-summary-right">
            @if (! $reading || ! $readingAt)
                <span class="chip chip-warn">No sensor data</span>
            @else
                @if ($faultCount === 0)
                    <span class="chip chip-ok">All 6 sensors healthy</span>
                @else
                    <span class="chip chip-bad">{{ $faultCount }} {{ \Illuminate\Support\Str::plural('sensor', $faultCount) }} fault</span>
                @endif
                <span class="chip {{ $isLive ? 'chip-ok' : 'chip-warn' }}">
                    {{ $isLive ? 'Live' : 'Last seen' }} · {{ $readingAt->diffForHumans() }}
                </span>
            @endif
        </div>
    </div>

    <div class="targets-card">
        <div class="targets-card-head">
            <div>
                <h2>Sensor settings</h2>
                <p class="muted">Time ON is measured in seconds. Set Max SMS Alerts to 0 to disable SMS for a sensor.</p>
            </div>
        </div>

        <div class="targets-table-wrap">
            <table class="targets-table">
                <thead>
                    <tr>
                        <th>Sensor / Unit</th>
                        <th>Live Current Reading</th>
                        <th>
                            Min
                            <span class="th-sub">Alert below</span>
                        </th>
                        <th>
                            Max
                            <span class="th-sub">Alert above</span>
                        </th>
                        <th>
                            Time ON (seconds)
                            <span class="th-sub">Actuator sec</span>
                        </th>
                        <th>
                            Max SMS Alerts
                            <span class="th-sub">Cap / alert</span>
                        </th>
                        <th>Calibrated</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($ranges as $r)
                        @php
                            $isCalibrated = (bool) old("ranges.{$r->metric}.calibrated", $r->is_calibrated);
                            $isDhtFault = $reading && ! $reading->dht_ok && in_array($r->metric, ['temperature_c', 'humidity_pct'], true);
                            $rawLiveVal = ($reading && ! $isDhtFault) ? $reading->{$r->metric} : null;
                            if ($r->metric === 'soil_moisture' && $rawLiveVal === null && $reading?->soil_raw !== null) {
                                $liveVal = \App\Support\SensorConverter::soilPct($reading->soil_raw);
                            } else {
                                $liveVal = \App\Support\SensorConverter::convert($r->metric, $rawLiveVal);
                            }
                            $formattedLive = $liveVal !== null ? rtrim(rtrim(number_format((float) $liveVal, 1), '0'), '.') : null;
                            $outOfRange = $liveVal !== null && (
                                ($r->min_value !== null && (float) $liveVal < (float) $r->min_value) ||
                                ($r->max_value !== null && (float) $liveVal > (float) $r->max_value)
                            );
                        @endphp
                        <tr class="{{ $isCalibrated ? 'is-calibrated' : 'is-uncalibrated' }}" data-range-card>
                            <td class="td-sensor">
                                <div class="sensor-title">{{ $sensorTitles[$r->metric] ?? $r->label }}</div>
                                <div class="sensor-meta-mono">{{ $r->metric === 'soil_raw' ? 'soil_moisture' : $r->metric }} · {{ in_array($r->metric, ['soil_raw', 'soil_moisture', 'gas_raw'], true) ? '%' : $r->unit }}</div>
                                <div class="sensor-equip">
                                    <span>{{ $equipmentLabels[$r->metric] ?? 'Alert only' }}</span>
                                    @if (isset($invertedHints[$r->metric]))
                                        <span class="range-hint-pill">{{ $invertedHints[$r->metric] }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="td-live">
                                @if ($isDhtFault)
                                    <span class="chip chip-bad">Sensor fault</span>
                                @elseif ($formattedLive !== null)
                                    <span class="chip {{ $outOfRange ? 'chip-warn' : 'chip-ok' }}">
                                        {{ $formattedLive }} {{ in_array($r->metric, ['soil_raw', 'soil_moisture', 'gas_raw'], true) ? '%' : $r->unit }}
                                    </span>
                                @else
                                    <span class="chip chip-mute">–</span>
                                @endif
                            </td>
                            <td class="td-input">
                                <input id="min-{{ $r->metric }}" class="targets-input" type="number" step="any" name="ranges[{{ $r->metric }}][min]" value="{{ old("ranges.{$r->metric}.min", $r->min_value) }}" aria-label="{{ $sensorTitles[$r->metric] ?? $r->label }} minimum">
                            </td>
                            <td class="td-input">
                                <input id="max-{{ $r->metric }}" class="targets-input" type="number" step="any" name="ranges[{{ $r->metric }}][max]" value="{{ old("ranges.{$r->metric}.max", $r->max_value) }}" aria-label="{{ $sensorTitles[$r->metric] ?? $r->label }} maximum" @if ($errors->has("ranges.{$r->metric}.max")) aria-invalid="true" @endif>
                                @if ($errors->has("ranges.{$r->metric}.max"))<p class="error">{{ $errors->first("ranges.{$r->metric}.max") }}</p>@endif
                            </td>
                            <td class="td-input">
                                <input id="ton-{{ $r->metric }}" class="targets-input" type="number" step="1" min="0" max="3600" name="ranges[{{ $r->metric }}][time_on_seconds]" value="{{ old("ranges.{$r->metric}.time_on_seconds", $r->time_on_seconds) }}" aria-label="{{ $sensorTitles[$r->metric] ?? $r->label }} time on seconds" @if ($errors->has("ranges.{$r->metric}.time_on_seconds")) aria-invalid="true" @endif>
                                @if ($errors->has("ranges.{$r->metric}.time_on_seconds"))<p class="error">{{ $errors->first("ranges.{$r->metric}.time_on_seconds") }}</p>@endif
                            </td>
                            <td class="td-input">
                                <input id="rep-{{ $r->metric }}" class="targets-input" type="number" step="1" min="0" max="20" name="ranges[{{ $r->metric }}][max_alert_repeats]" value="{{ old("ranges.{$r->metric}.max_alert_repeats", $r->max_alert_repeats ?? 5) }}" aria-label="{{ $sensorTitles[$r->metric] ?? $r->label }} max SMS alerts" @if ($errors->has("ranges.{$r->metric}.max_alert_repeats")) aria-invalid="true" @endif>
                                @if ($errors->has("ranges.{$r->metric}.max_alert_repeats"))<p class="error">{{ $errors->first("ranges.{$r->metric}.max_alert_repeats") }}</p>@endif
                            </td>
                            <td class="td-cal">
                                <input type="hidden" name="ranges[{{ $r->metric }}][calibrated]" value="0">
                                <label class="cal-toggle cal-toggle-compact" for="cal-{{ $r->metric }}">
                                    <input id="cal-{{ $r->metric }}" class="cal-toggle-input" type="checkbox" name="ranges[{{ $r->metric }}][calibrated]" value="1" data-cal-toggle @checked($isCalibrated)>
                                    <span class="cal-toggle-track" aria-hidden="true"></span>
                                    <span class="cal-toggle-text" data-cal-state>{{ $isCalibrated ? 'Yes' : 'No' }}</span>
                                </label>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="targets-card-foot">
            <span class="muted">Changes apply to Greenhouse 01.</span>
            <button class="btn btn-primary" type="submit">Save Target Ranges</button>
        </div>
    </div>
</form>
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
