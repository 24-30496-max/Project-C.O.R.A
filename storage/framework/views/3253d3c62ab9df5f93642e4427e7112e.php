<?php
    $sensors = [
        ['DHT22', 'Temperature and humidity', 'Targets 20–25 °C and 50–80 % RH',
            ['Reports air temperature (°C) and relative humidity (%).', 'Target range: 20–25 °C and 50–80 % RH.', 'Fields: temperature_c, humidity_pct. A failed read sets dht_ok to false.']],
        ['Capacitive soil moisture', 'Coconut coir cups', 'Raw value: higher means drier',
            ['Measures moisture of the coconut coir/peat substrate without exposed metal in the soil.', 'Field: soil_raw (12-bit raw value). Calibrate in air, dry coir and water.', 'Triggers watering for the Owner-set Time of ON.']],
        ['MAX44009 light sensor', 'Ambient light in lux', 'Drives grow lights and mesh cover',
            ['Reports ambient light intensity in lux over I²C.', 'Field: light_lux.', 'Low light brings the grow lights on; intense light helps decide when to close the mesh.']],
        ['MQ-135 air quality', 'General gas indicator', 'Needs warm-up; not a CO₂ meter',
            ['Detects change in general air quality or gas presence.', 'Field: gas_raw. Needs a warm-up period to stabilise after power-on.', 'A spike raises a warning and starts the ventilation fans.']],
        ['HC-SR04P + DS3231 RTC', 'Water level and clock', 'Low-tank pump block · fail-safe schedule',
            ['HC-SR04P ultrasonic sensor measures the distance to the water surface: larger means lower water. Field: water_distance_cm.', 'A low tank blocks the water pump (interlock).', 'The DS3231 RTC keeps time offline and runs the grow-light schedule during the 45 s fail-safe.']],
    ];
    $actuators = [
        ['Water pump', 'water_pump', 'Time of ON 120 s · low-tank interlock',
            ['Irrigates the coconut coir cups for the Owner-set Time of ON (120 s default, 2 minutes maximum).', 'Strictly blocked when the tank is low.', 'OFF in the 45 s offline fail-safe.']],
        ['Three 12 V ventilation fans', 'ventilation_fans', '2 intake, 1 exhaust',
            ['Vent excess heat and poor air quality.', 'Two intake fans bring fresh air in; one exhaust fan pushes hot air out.', 'The exhaust fan stays ON during the 45 s offline fail-safe.']],
        ['5 V misting humidifier', 'humidifier', 'Time of ON 180 s · evaporative cooling',
            ['Restores low humidity and gives evaporative cooling in high heat.', 'Default Time of ON is 180 s; 1 °C / 5 % hysteresis and a 60 s minimum hold protect the relay.', 'OFF in the 45 s offline fail-safe.']],
        ['MG90S servo mesh cover', 'mesh_cover', 'Retractable shade',
            ['Closes the overhead retractable mesh to shade lettuce in intense sun or heat.', 'Opens again when conditions are optimal.', 'Driven by a small MG90S servo.']],
        ['Blue and white LED grow lights', 'grow_lights', 'Overcast days and RTC schedule',
            ['Supplements light on overcast and rainy days.', 'Follows the fixed DS3231 RTC schedule when the controller is offline.', 'Switched by one channel of the 4-channel 5 V relay board.']],
    ];
?>
<div class="cx-hw-groups">
    <div>
        <h3>5 sensor modules · 6 parameters</h3>
        <div class="cx-hw-grid mt-2">
            <?php $__currentLoopData = $sensors; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$name, $sub, $tag, $points]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php echo $__env->make('partials.home.hw-card', ['name' => $name, 'sub' => $sub, 'tag' => $tag, 'points' => $points, 'kind' => 'sensor'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>
    <div>
        <h3>5 actuator groups</h3>
        <div class="cx-hw-grid mt-2">
            <?php $__currentLoopData = $actuators; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$name, $key, $tag, $points]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php echo $__env->make('partials.home.hw-card', ['name' => $name, 'sub' => $key, 'tag' => $tag, 'points' => $points, 'kind' => 'actuator'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>
</div>
<p class="hint mt-2">The controller is an ESP32-S3-WROOM-1 N16R8 with a 4-channel 5 V relay board. Click or hover a card for details.</p>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/partials/home/hardware-cards.blade.php ENDPATH**/ ?>