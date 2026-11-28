
<?php
    $paths = [
        ['01', 'Sensor Module → Device API', 'HTTP · every 1 min', 'Sends temperature, humidity, soil moisture, light, water level, and air-quality readings over Wi-Fi.'],
        ['02', 'Device API ↔ Database (MySQL)', 'SQL', 'Validates target bounds, stores timestamped sensor readings, and updates controller heartbeat.'],
        ['03', 'Device API → Automation Engine', 'Internal call', 'Triggers local-to-server rule evaluation immediately on every incoming reading.'],
        ['04', 'Automation Engine ↔ Database (MySQL)', 'SQL', 'Reads target ranges and active manual overrides; queues pending actuator commands.'],
        ['05', 'Device API → Actuator Control Module', 'HTTP · every 15 s', 'Delivers pending relay and servo commands and records actuator state acknowledgements.'],
        ['06', 'Database (MySQL) → Alert Service', 'SQL · every 5 min', 'Queries threshold breaches and 45-second silent-controller timeouts.'],
        ['07', 'Alert Service → SMS / Email Gateway', 'HTTPS', 'Dispatches throttled alert notices to the Farm Owner (default max 5 repeats per issue).'],
        ['08', 'Dashboard API ↔ Database (MySQL)', 'SQL', 'Reads live telemetry, historical charts, and alerts, and persists updated target ranges.'],
        ['09', 'Dashboard API → Automation Engine', 'Internal call', 'Applies manual equipment overrides and emergency-stop locks from the console.'],
        ['10', 'Web Dashboard ↔ Dashboard API', 'HTTP', 'Exchanges live screen data, chart series, calibration changes, and control commands.'],
        ['11', 'NTP Time Server → ESP32-S3', 'NTP', 'Synchronizes the controller clock, with the DS3231 RTC as offline battery fallback.'],
        ['12', 'Farm Owner and Staff ↔ Web Dashboard', 'HTTP', 'Role-based browser access for live monitoring, target calibration, and manual overrides.'],
        ['13', 'Dashboard API → SMS / Email Gateway', 'HTTP', 'Sends test SMS verification and account/notification dispatches.'],
    ];
?>

<div class="path-ledger" aria-label="13-path connection key">
    <div class="path-ledger-head">
        <h3>13-Path Connection Key</h3>
        <span class="muted small">Monospace index matching the diagram above</span>
    </div>
    <ol class="path-ledger-list">
        <?php $__currentLoopData = $paths; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$num, $route, $channel, $detail]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <li class="path-ledger-row">
                <span class="path-ledger-index"><?php echo e($num); ?></span>
                <div class="path-ledger-route">
                    <strong><?php echo e($route); ?></strong>
                    <span class="path-ledger-channel"><?php echo e($channel); ?></span>
                </div>
                <p class="path-ledger-detail"><?php echo e($detail); ?></p>
            </li>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </ol>
</div>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/partials/showcase/integration-paths.blade.php ENDPATH**/ ?>