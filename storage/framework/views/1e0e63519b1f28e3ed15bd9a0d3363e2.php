
<?php
    $tables = [
        ['users', 'Owner and Farm Staff accounts, roles, approval, and the Owner\'s alert mobile number.', 'id, name, email, password, role, is_approved, phone, sms_alerts'],
        ['devices', 'The ESP32-S3 controller. Only the SHA-256 hash of its API key is stored.', 'id, name, api_key_hash, emergency_locked, firmware, last_ip, last_seen_at'],
        ['sensor_readings', 'Timestamped telemetry, one row per 20-second report.', 'id, device_id, temperature_c, humidity_pct, soil_raw, light_lux, water_distance_cm, gas_raw, recorded_at'],
        ['target_ranges', 'Owner-configured limits per metric, Time of ON and the SMS repeat limit.', 'id, metric, min_value, max_value, time_on_seconds, max_alert_repeats, is_calibrated, updated_by'],
        ['equipment', 'The five actuator groups and their current state.', 'id, key, label, is_on, last_source, last_changed_at'],
        ['equipment_commands', 'The command queue the controller collects when it polls.', 'id, device_id, equipment_id, action, requested_by, status, delivered_at, applied_at'],
        ['equipment_events', 'History of every state change acknowledged by the controller.', 'id, equipment_id, is_on, source (auto, manual, fallback, emergency), user_id, created_at'],
        ['alerts', 'Out-of-range and silent-controller alerts, opened and closed automatically.', 'id, code, severity, message, opened_at, resolved_at, acknowledged_by, sms_sent_count'],
        ['sms_logs', 'Every Semaphore message attempt. Numbers are stored masked.', 'id, user_id, alert_code, kind, number_masked, status, provider_id, created_at'],
        ['activity_logs', 'Audit trail of who did what.', 'id, user_id, action, description, meta, created_at'],
    ];
?>
<div class="table-wrap">
    <table class="data">
        <thead><tr><th>#</th><th>Table</th><th>Purpose</th><th>Key columns</th></tr></thead>
        <tbody>
            <?php $__currentLoopData = $tables; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => [$name, $purpose, $columns]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr><td><?php echo e($i + 1); ?></td><td><code><?php echo e($name); ?></code></td><td><?php echo e($purpose); ?></td><td class="small"><?php echo e($columns); ?></td></tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody>
    </table>
</div>
<p class="hint mt-1">Relationships: a <code>device</code> has many <code>sensor_readings</code> and <code>equipment_commands</code>; <code>equipment</code> has many <code>equipment_commands</code> and <code>equipment_events</code>; <code>users</code> are referenced by commands, events, alerts, SMS logs, target-range edits and activity logs. The website also keeps content tables (articles, comments, FAQs, testimonials, contact messages, page views and an error log) that are separate from the 10 core tables.</p>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/partials/showcase/erd.blade.php ENDPATH**/ ?>