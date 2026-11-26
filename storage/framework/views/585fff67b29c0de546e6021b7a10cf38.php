<?php
    $items = [
        ['Why coconut coir instead of hydroponics?',
            "Nora's Farm grows lettuce and basil in individual cups of coconut coir/peat, which holds water and lets air reach the roots without a circulating nutrient system. Because it is not hydroponic, moisture has to be judged cup by cup, so Project C.O.R.A. measures soil moisture directly and waters only for the Owner-set Time of ON."],
        ['Why grid power and not solar?',
            "The farm's greenhouse runs on the electrical grid. That is why the system plans for power and network loss: the farm server PC sits behind a UPS, and the controller has a 45-second offline fail-safe and a battery-backed DS3231 clock."],
        ['What are hysteresis and the 60-second relay hold?',
            'Hysteresis (1 °C for temperature, 5 % for humidity) means a rule only releases once the reading has moved back past its limit by that margin, so equipment does not flick on and off at the boundary. A 60-second minimum hold keeps a relay in its new state for at least a minute, which protects the pump, fans and humidifier from rapid cycling.'],
        ['What is Time of ON?',
            'Time of ON is how long the water pump (120 seconds by default, 2 minutes maximum) or the misting humidifier (180 seconds by default) stays on per cycle. The Farm Owner can adjust it on the Target ranges page. The pump is still blocked whenever the tank is low.'],
        ['What happens after 45 seconds offline?',
            'If Wi-Fi or the server is unreachable for 45 seconds, the ESP32-S3 turns the water pump and misting humidifier OFF, turns the exhaust fan ON to prevent heat build-up, and runs the LED grow lights on the DS3231 RTC schedule. Normal control resumes when contact returns.'],
        ['Who gets SMS alerts, and how are they limited?',
            'Only the Farm Owner, Ms. Nora Babadilla, through Semaphore. The first text arrives within 1 minute of a critical breach or controller silence. While the problem continues it repeats up to 5 times per issue by default, 5 minutes apart. The Owner can change both. Farm Staff do not receive SMS.'],
    ];
?>
<div class="cx-acc" data-accordion>
    <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => [$q, $a]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="cx-acc-item">
            <h3>
                <button class="cx-acc-btn" type="button" aria-expanded="false" aria-controls="acc-<?php echo e($i); ?>" id="acc-btn-<?php echo e($i); ?>">
                    <span><?php echo e($q); ?></span><span class="cx-chev" aria-hidden="true"></span>
                </button>
            </h3>
            <div class="cx-acc-panel" id="acc-<?php echo e($i); ?>" role="region" aria-labelledby="acc-btn-<?php echo e($i); ?>">
                <div class="cx-acc-inner"><p><?php echo e($a); ?></p></div>
            </div>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/partials/home/faq-accordion.blade.php ENDPATH**/ ?>