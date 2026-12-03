@php
    $steps = [
        ['Sensors send a fresh reading', 'Every 20 seconds', 'A fresh greenhouse update arrives',
            'The controller checks temperature, humidity, soil moisture, light, water level and gas. It sends these six readings to C.O.R.A. every 20 seconds, and the dashboard records when the update arrived.',
            "POST /api/v1/device/telemetry\n\n{\n  \"temperature_c\": 27.4,\n  \"humidity_pct\": 66.0,\n  \"soil_raw\": 1650,\n  \"light_lux\": 5200,\n  \"water_distance_cm\": 8.5,\n  \"gas_raw\": 910,\n  \"dht_ok\": true\n}\n\nReading received; timestamp saved."],
        ['C.O.R.A. checks the conditions', 'Immediately', 'Farm settings guide the next step',
            'As soon as a reading arrives, C.O.R.A. compares it with the farm owner’s chosen ranges and checks for any manual equipment settings. If a change is needed, it prepares one while following the system’s safety protections.',
            "Rules Engine → equipment_commands\n\nReading: temperature above the farm's set limit\nRelay protection: at least 60 seconds between changes\n\n{\n  \"equipment_key\": \"humidifier\",\n  \"action\": \"ON\",\n  \"status\": \"pending\"\n}"],
        ['Equipment checks in', 'Every 15 seconds', 'The controller checks for new instructions',
            'Every 15 seconds, the controller checks whether C.O.R.A. has an equipment change for it. It applies any needed change to the pump, fans, humidifier, lights or shade cover, then reports the current equipment status.',
            "GET /api/v1/device/poll\n\n{\n  \"emergency_locked\": false,\n  \"commands\": [\n    { \"command_id\": 12, \"equipment_key\": \"humidifier\", \"action\": \"ON\" }\n  ]\n}\n\nPOST /api/v1/device/ack\n{\n  \"command_id\": 12,\n  \"equipment_key\": \"humidifier\",\n  \"is_on\": true,\n  \"source\": \"auto\"\n}"],
        ['The farm owner gets an SMS alert', 'Under 1 minute · up to 5 texts', 'Only the owner receives critical text alerts',
            'For a critical issue, or if the controller has been silent for 45 seconds, C.O.R.A. texts the Farm Owner in under a minute. It sends no more than five texts for the same issue. Farm Staff can see alerts on the dashboard but do not receive these texts.',
            "Owner-only SMS sent in under 1 minute (example)\n\nsms_logs\n{\n  \"alert_code\": \"TEMP_HIGH\",\n  \"kind\": \"alert\",\n  \"number_masked\": \"09••••••67\",\n  \"status\": \"sent\"\n}\n\nRepeat count: 1 of 5 maximum per issue."],
    ];
@endphp
<div class="cx-stepper" data-stepper>
    <ol class="cx-steps" role="tablist" aria-label="Web-to-IoT data flow">
        @foreach ($steps as $i => [$title, $timing, $heading])
            <li>
                <button class="cx-step @if ($i === 0) is-active @endif" type="button" role="tab" data-step aria-selected="{{ $i === 0 ? 'true' : 'false' }}">
                    <span class="cx-step-n">{{ $i + 1 }}</span>
                    <span class="cx-step-t">{{ $title }}</span>
                    <span class="cx-step-m">{{ $timing }}</span>
                </button>
            </li>
        @endforeach
    </ol>
    <div class="cx-step-panels">
        @foreach ($steps as $i => [$title, $timing, $heading, $explain, $example])
            <div class="cx-step-panel" data-step-panel role="tabpanel">
                <p class="cx-step-meta">Step {{ $i + 1 }} of {{ count($steps) }}, {{ $timing }}</p>
                <h3>{{ $heading }}</h3>
                <p class="mt-1">{{ $explain }}</p>
                <pre class="pre mt-2">{{ $example }}</pre>
            </div>
        @endforeach
    </div>
</div>
