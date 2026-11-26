@extends('layouts.app')
@section('title', 'Target ranges')

@section('content')
<div class="cmd">
<div class="page-head">
    <h1>Target ranges</h1>
    <p>The limits that open alerts and draw the green bands. Tick "Calibrated" once a limit has been checked against your own greenhouse. Leave a box empty for no limit. "Time of ON" is how long the linked equipment runs per cycle (0 = runs while the reading is out of range). "Max SMS alerts" caps the repeat texts sent to the Owner for one ongoing problem (default 5).</p>
</div>

@can('administer')
<form class="form-card" method="post" action="{{ route('dashboard.targets.update') }}" novalidate>
    @csrf @method('PUT')
    @foreach ($ranges as $r)
        <div class="range-row">
            <div class="name">{{ $r->label }} @if ($r->unit)<span class="muted">({{ $r->unit }})</span>@endif</div>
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
                <label for="rep-{{ $r->metric }}">Max SMS alerts (default 5)</label>
                <input id="rep-{{ $r->metric }}" type="number" step="1" min="0" max="20" name="ranges[{{ $r->metric }}][max_alert_repeats]" value="{{ old("ranges.{$r->metric}.max_alert_repeats", $r->max_alert_repeats ?? 5) }}" @if ($errors->has("ranges.{$r->metric}.max_alert_repeats")) aria-invalid="true" @endif>
                @if ($errors->has("ranges.{$r->metric}.max_alert_repeats"))<p class="error">{{ $errors->first("ranges.{$r->metric}.max_alert_repeats") }}</p>@endif
            </div>
            <div class="check">
                <input type="hidden" name="ranges[{{ $r->metric }}][calibrated]" value="0">
                <input id="cal-{{ $r->metric }}" type="checkbox" name="ranges[{{ $r->metric }}][calibrated]" value="1" @checked(old("ranges.{$r->metric}.calibrated", $r->is_calibrated))>
                <label for="cal-{{ $r->metric }}">Calibrated</label>
            </div>
            @if ($r->note)<p class="note">{{ $r->note }}</p>@endif
        </div>
    @endforeach
    <div class="form-actions"><button class="btn btn-primary" type="submit">Save target ranges</button></div>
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
