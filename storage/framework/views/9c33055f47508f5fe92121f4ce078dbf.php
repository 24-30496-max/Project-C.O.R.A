
<?php
    $paths = [
        ['ESP32-S3 Sensor Module → Device API', '<code>POST /api/v1/device/telemetry</code>', 'JSON readings every 20 seconds over Wi-Fi, authenticated with a SHA-256 hashed <code>X-API-Key</code>.'],
        ['Device API ↔ MySQL', 'SQL', 'Validates ranges, stores timestamped <code>sensor_readings</code> and updates <code>devices.last_seen_at</code>.'],
        ['Device API → Automation Engine', 'Internal call', 'Rule evaluation starts immediately on every incoming reading.'],
        ['Automation Engine ↔ MySQL', 'SQL', 'Reads <code>target_ranges</code> and active manual overrides, and queues pending commands in <code>equipment_commands</code>.'],
        ['ESP32-S3 Actuator Module ↔ Device API', '<code>GET /api/v1/device/poll</code>, <code>POST /api/v1/device/ack</code>', 'Polls every 15 seconds for pending commands, switches relays and the servo, then posts the new state back to <code>equipment_events</code>.'],
        ['Alert Service ↔ MySQL and Semaphore SMS', 'SQL, HTTPS', 'Checks out-of-range breaches and the 45-second silent-controller timeout, then sends throttled SMS to the Farm Owner only (default maximum 5 repeats, 5 minutes apart).'],
        ['NTP server → ESP32-S3', 'NTP over Wi-Fi', 'Synchronises the controller clock, with the DS3231 RTC as the fallback.'],
        ['Web Dashboard ↔ Dashboard API and Auth', 'HTTP', 'Role-based UI for Owner and Staff: live telemetry, history charts, Time of ON and thresholds, manual overrides and emergency stop, and CSV/report export.'],
    ];
?>
<div class="table-wrap">
    <table class="data">
        <thead><tr><th>#</th><th>Path</th><th>Channel</th><th>What it carries</th></tr></thead>
        <tbody>
            <?php $__currentLoopData = $paths; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => [$path, $channel, $detail]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr><td><?php echo e($i + 1); ?></td><td><strong><?php echo e($path); ?></strong></td><td><?php echo $channel; ?></td><td><?php echo $detail; ?></td></tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody>
    </table>
</div>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/partials/showcase/integration-paths.blade.php ENDPATH**/ ?>