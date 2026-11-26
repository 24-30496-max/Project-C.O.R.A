
<?php
    $problems = [
        ['Unregulated microclimate and extreme tropical heat',
            'High daytime temperatures cause lettuce bolting, tipburn and loose, puffy heads. Water sitting in hot irrigation hoses overheats and damages roots.',
            'Reads temperature and humidity every 20 seconds. In heat the controller closes the retractable mesh cover, starts the misting humidifier for evaporative cooling and runs the ventilation fans, with 1 °C and 5 % hysteresis so relays do not chatter.'],
        ['Prolonged rainy seasons and fungal outbreaks',
            'Cloudy, rainy spells lasting nearly two months foster fungus in the coconut coir cups, forcing a full clean-up and the loss of up to two months of production.',
            'Humidity, soil moisture and light are watched together. Blue and white LED grow lights add light on overcast days, fans keep air moving, and misting is held back when humidity is already high.'],
        ['Inconsistent manual irrigation and fixed timers',
            'Manual watering and basic timers cannot adapt to real soil moisture or tank level, risking under-watering, over-watering or a pump that runs dry.',
            'A capacitive soil sensor and an ultrasonic tank-level sensor drive watering for an Owner-set Time of ON (120 seconds by default). A low-water interlock blocks the pump.'],
        ['No continuous oversight or off-hours alerts',
            'With one greenhouse, a heat spike, dry soil or hardware fault between visits can threaten the whole harvest.',
            'The dashboard shows live conditions. Critical breaches and controller silence trigger a Semaphore SMS to Ms. Nora Babadilla within 1 minute, capped at 5 messages per issue by default, 5 minutes apart.'],
    ];
?>
<div class="table-wrap">
    <table class="data">
        <thead><tr><th>#</th><th>Problem at Nora's Farm</th><th>What happens today</th><th>How Project C.O.R.A. responds</th></tr></thead>
        <tbody>
            <?php $__currentLoopData = $problems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => [$title, $today, $solution]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td><?php echo e($i + 1); ?></td>
                    <td><strong><?php echo e($title); ?></strong></td>
                    <td><?php echo e($today); ?></td>
                    <td><?php echo e($solution); ?></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody>
    </table>
</div>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/partials/showcase/problems.blade.php ENDPATH**/ ?>