{{-- Public, read-only greenhouse snapshot. No controls. Updated by public/js/home.js from /snapshot.json. --}}
@php
    $m = $snapshot['metrics'];
    $tiles = [
        ['temperature_c', 'Air temperature', '°C', number_format($m['temperature_c'], 1)],
        ['humidity_pct', 'Relative humidity', '%', number_format($m['humidity_pct'], 0)],
        ['soil_raw', 'Soil moisture (raw)', '', number_format($m['soil_raw'], 0)],
        ['light_lux', 'Light', 'lux', number_format($m['light_lux'], 0)],
        ['water_distance_cm', 'Water level (distance)', 'cm', number_format($m['water_distance_cm'], 1)],
        ['gas_raw', 'Air quality (raw)', '', number_format($m['gas_raw'], 0)],
    ];
@endphp
<div class="card cx-snapshot" data-snapshot data-url="{{ route('home.snapshot') }}" data-interval="20000">
    <div class="cx-snap-head">
        <h3>Live greenhouse snapshot</h3>
        <p class="cx-pill {{ $snapshot['online'] ? 'is-online' : 'is-offline' }}" data-snap-pill role="status">
            <span class="cx-pill-dot" aria-hidden="true"></span>
            <span data-snap-pill-text>{{ $snapshot['online'] ? 'Controller Online' : 'Controller Offline (45s Fail-Safe)' }}</span>
        </p>
    </div>
    <div class="stat-grid mt-2">
        @foreach ($tiles as [$key, $label, $unit, $value])
            <div class="stat"><div class="n"><span data-snap="{{ $key }}">{{ $value }}</span>@if ($unit) <small>{{ $unit }}</small>@endif</div><div class="l">{{ $label }}</div></div>
        @endforeach
    </div>
    <p class="hint mt-2" data-snap-note>
        @if ($snapshot['demo'])
            Demo baseline values: no controller has reported yet.
        @elseif ($snapshot['simulated'])
            Values come from the demo simulator.
        @else
            Latest reading from the greenhouse controller.
        @endif
        Read-only view. Controls are for signed-in staff only.
    </p>
</div>
