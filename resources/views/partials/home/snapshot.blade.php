{{-- Public, read-only greenhouse snapshot. No controls. Updated by public/js/home.js from /snapshot.json. --}}
@php
    $m = $snapshot['metrics'] ?? [];
    $soilVal = $m['soil_moisture'] ?? null;
    $tiles = [
        ['temperature_c', 'Air temperature', '°C', isset($m['temperature_c']) ? number_format((float) $m['temperature_c'], 1) : '–'],
        ['humidity_pct', 'Relative humidity', '%', isset($m['humidity_pct']) ? number_format((float) $m['humidity_pct'], 0) : '–'],
        ['soil_moisture', 'Soil moisture', '%', $soilVal !== null ? number_format((float) $soilVal, 0) : '–'],
        ['light_lux', 'Light', 'lux', isset($m['light_lux']) ? number_format((float) $m['light_lux'], 0) : '–'],
        ['water_distance_cm', 'Water level (distance)', 'cm', isset($m['water_distance_cm']) ? number_format((float) $m['water_distance_cm'], 1) : '–'],
        ['gas_raw', 'Air quality (raw)', '', isset($m['gas_raw']) ? number_format((float) $m['gas_raw'], 0) : '–'],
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
            Sample values shown — controller is offline.
        @elseif ($snapshot['simulated'])
            Simulated values shown — test mode active.
        @else
            Live readings from the greenhouse controller.
        @endif
        View-only (staff sign-in required for controls).
    </p>
</div>
