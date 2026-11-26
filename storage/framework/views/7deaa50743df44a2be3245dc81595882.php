<?php
    $steps = [
        ['ESP32-S3 senses', 'every 20 s', 'POST /api/v1/device/telemetry',
            'The Sensor Module reads all six parameters and posts them to the Device API, authenticated by the SHA-256 hashed X-API-Key. The server validates the ranges, stores a timestamped sensor_readings row and updates devices.last_seen_at.',
            "POST /api/v1/device/telemetry\nX-API-Key: <device key>\n\n{\n  \"temperature_c\": 27.4,\n  \"humidity_pct\": 66.0,\n  \"soil_raw\": 1650,\n  \"light_lux\": 5200,\n  \"water_distance_cm\": 8.5,\n  \"gas_raw\": 910,\n  \"dht_ok\": true\n}\n\n200 { \"status\": \"ok\", \"reading_id\": 4821 }"],
        ['Laravel Device API and Rules Engine', 'on every reading', 'Automation Engine → equipment_commands',
            'Each incoming reading triggers the Automation Engine at once. It compares the values with the Owner-set target_ranges and any active manual overrides, applies hysteresis and relay-hold protection, and queues a pending command in equipment_commands.',
            "Reading: temperature_c = 31.2 (limit 30)\n\nRules Engine:\n  target_ranges.temperature_c  max 30\n  hysteresis 1 °C, minimum relay hold 60 s\n\nQueued command (equipment_commands):\n{\n  \"equipment_key\": \"humidifier\",\n  \"action\": \"ON\",\n  \"status\": \"pending\"\n}"],
        ['Actuator poll and ack', 'every 15 s', 'GET /api/v1/device/poll · POST /api/v1/device/ack',
            'The Actuator Control Module polls for pending commands, target ranges and the emergency lock, switches the relays or the servo, then acknowledges the new state so it is recorded in equipment_events.',
            "GET /api/v1/device/poll\n200 {\n  \"emergency_locked\": false,\n  \"target_ranges\": { \"temperature\": { \"min_value\": 20, \"max_value\": 25, \"time_on_seconds\": 0 } },\n  \"commands\": [ { \"command_id\": 12, \"equipment_key\": \"humidifier\", \"action\": \"ON\" } ]\n}\n\nPOST /api/v1/device/ack\n{ \"command_id\": 12, \"equipment_key\": \"humidifier\", \"is_on\": true, \"source\": \"auto\" }\n200 { \"status\": \"acknowledged\" }"],
        ['Owner-only Semaphore SMS', '5× cap', 'Alert Service → Semaphore gateway',
            'The Alert Service watches for breaches and for a controller silent for 45 seconds. It texts the Farm Owner only, within 1 minute, then repeats at most 5 times per issue (5 minutes apart by default; both adjustable by the Owner). Farm Staff see alerts on the dashboard only.',
            "Illustrative alert and log record (not a real message):\n\n\"C.O.R.A.: temperature high at Nora's Farm (31.2 C). 1 of 5.\"\n\nsms_logs\n{\n  \"alert_code\": \"TEMP_HIGH\",\n  \"kind\": \"alert\",\n  \"number_masked\": \"09••••••67\",\n  \"status\": \"sent\"\n}\n\nsms_sent_count: 1 / 5   next repeat in 5 min"],
    ];
?>
<div class="cx-stepper" data-stepper>
    <ol class="cx-steps" role="tablist" aria-label="Web-to-IoT data flow">
        <?php $__currentLoopData = $steps; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => [$title, $timing, $endpoint]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <li>
                <button class="cx-step <?php if($i === 0): ?> is-active <?php endif; ?>" type="button" role="tab" data-step aria-selected="<?php echo e($i === 0 ? 'true' : 'false'); ?>">
                    <span class="cx-step-n"><?php echo e($i + 1); ?></span>
                    <span class="cx-step-t"><?php echo e($title); ?></span>
                    <span class="cx-step-m"><?php echo e($timing); ?></span>
                </button>
            </li>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </ol>
    <div class="cx-step-panels">
        <?php $__currentLoopData = $steps; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => [$title, $timing, $endpoint, $explain, $json]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="cx-step-panel" data-step-panel role="tabpanel">
                <p class="cx-step-meta">Step <?php echo e($i + 1); ?> of <?php echo e(count($steps)); ?>, <?php echo e($timing); ?></p>
                <h3><?php echo e($endpoint); ?></h3>
                <p class="mt-1"><?php echo e($explain); ?></p>
                <pre class="pre mt-2"><?php echo e($json); ?></pre>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
</div>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/partials/home/stepper.blade.php ENDPATH**/ ?>