
<?php
    $sensors = [
        ['DHT22', 'Air temperature (°C) and relative humidity (%)', 'Targets 20–25 °C and 50–80 % RH', '<code>temperature_c</code>, <code>humidity_pct</code>'],
        ['Capacitive soil-moisture sensor', 'Substrate moisture in the coconut coir cups', 'Higher raw value means drier', '<code>soil_raw</code>'],
        ['MAX44009', 'Ambient light intensity (lux)', 'Drives the grow lights and mesh cover', '<code>light_lux</code>'],
        ['MQ-135', 'General air quality / gas presence', 'Needs warm-up; a change detector, not a CO₂ meter', '<code>gas_raw</code>'],
        ['HC-SR04P ultrasonic sensor', 'Water-tank level', 'Larger distance means lower water; enforces the low-water pump block', '<code>water_distance_cm</code>'],
    ];
    $actuators = [
        ['Water pump', '<code>water_pump</code>', 'Irrigates the coconut coir cups. Default Time of ON 120 s (2 minutes maximum). Strictly blocked when the tank is low.'],
        ['Three 12 V ventilation fans (2 intake, 1 exhaust)', '<code>ventilation_fans</code>', 'Vent excess heat and poor air. The exhaust fan stays ON during the 45-second offline fail-safe.'],
        ['Misting humidifier (5 V)', '<code>humidifier</code>', 'Restores low humidity and gives evaporative cooling in high heat. Default Time of ON 180 s.'],
        ['Retractable mesh cover (MG90S servo)', '<code>mesh_cover</code>', 'Closes to shade the lettuce in intense sun or heat and opens when conditions are right.'],
        ['Blue and white LED grow lights', '<code>grow_lights</code>', 'Add light on overcast and rainy days, and follow the DS3231 RTC schedule when offline.'],
    ];
?>
<h3>5 sensor modules, 6 parameters</h3>
<div class="table-wrap mt-2">
    <table class="data">
        <thead><tr><th>Sensor</th><th>Measures</th><th>Notes</th><th>Field</th></tr></thead>
        <tbody>
            <?php $__currentLoopData = $sensors; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$name, $what, $note, $field]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr><td><strong><?php echo e($name); ?></strong></td><td><?php echo e($what); ?></td><td><?php echo e($note); ?></td><td><?php echo $field; ?></td></tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody>
    </table>
</div>
<h3 class="mt-3">5 actuator groups</h3>
<div class="table-wrap mt-2">
    <table class="data">
        <thead><tr><th>Actuator</th><th>Key</th><th>Behaviour</th></tr></thead>
        <tbody>
            <?php $__currentLoopData = $actuators; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$name, $key, $what]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr><td><strong><?php echo e($name); ?></strong></td><td><?php echo $key; ?></td><td><?php echo e($what); ?></td></tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody>
    </table>
</div>
<p class="hint mt-1">The controller is an ESP32-S3-WROOM-1 N16R8 with a DS3231 RTC and a 4-channel 5 V relay board.</p>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/partials/showcase/hardware.blade.php ENDPATH**/ ?>