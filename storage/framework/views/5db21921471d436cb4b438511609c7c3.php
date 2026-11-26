<?php
    $pairs = [
        ['Tropical heat stress and bolting',
            'High daytime temperatures cause bolting, tipburn and loose, puffy heads, and water standing in hot irrigation hoses damages roots.',
            'Readings every 20 seconds. In heat the controller closes the retractable mesh cover, starts the misting humidifier for evaporative cooling and runs the fans, with 1 °C / 5 % hysteresis.'],
        ['Prolonged rainy-season fungal outbreaks',
            'Cloudy, rainy spells lasting nearly two months foster fungus in the coconut coir cups and can cost up to two months of production.',
            'Humidity, soil moisture and light are watched together. Blue and white LED grow lights replace missing sun, fans keep air moving, and misting is held back in already-humid air.'],
        ['Inconsistent manual timers and dry-run risk',
            'Manual watering and fixed timers cannot adapt to real soil moisture or tank level, so plants and the pump are at risk.',
            'A capacitive soil sensor and an ultrasonic tank sensor drive watering for an Owner-set Time of ON (120 s default), and a low-water interlock blocks the pump.'],
        ['Zero off-hours oversight',
            'With one greenhouse and no one watching between visits, a heat spike, dry soil or hardware fault can threaten the whole harvest.',
            'Live dashboard, plus Semaphore SMS to Ms. Nora Babadilla within 1 minute of a critical breach or controller silence, capped at 5 per issue, 5 minutes apart.'],
    ];
?>
<section class="section cx-section" id="problem-solution">
    <div class="container">
        <div class="section-head"><h2>Problem vs. solution</h2><p>Four things that cost Nora's Farm a harvest, and what the system does about each.</p></div>
        <div class="cx-ps-list">
            <?php $__currentLoopData = $pairs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => [$title, $problem, $answer]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <article class="cx-ps">
                    <h3 class="cx-ps-title"><?php echo e($title); ?></h3>
                    <div class="cx-ps-card cx-ps-problem">
                        <p class="cx-ps-label"><svg viewBox="0 0 20 20" width="16" height="16" aria-hidden="true" focusable="false"><path d="M10 3 18 17H2z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M10 8v4M10 14.5v.01" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>On the farm</p>
                        <p><?php echo e($problem); ?></p>
                    </div>
                    <div class="cx-ps-card cx-ps-solution">
                        <p class="cx-ps-label"><svg viewBox="0 0 20 20" width="16" height="16" aria-hidden="true" focusable="false"><circle cx="10" cy="10" r="8" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="m6.5 10.2 2.4 2.4 4.6-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>What C.O.R.A. does</p>
                        <p><?php echo e($answer); ?></p>
                    </div>
                </article>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>
</section>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/partials/home/problem-solution.blade.php ENDPATH**/ ?>