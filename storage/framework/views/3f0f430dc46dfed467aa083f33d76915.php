<?php
    $acts = [
        ['Water pump', 'AUTO · Time of ON 120 s', 'OFF', 'off',
            'Without server rules and the tank sensor feedback, the pump could over-water or run dry, so it is stopped.'],
        ['Misting humidifier', 'AUTO · Time of ON 180 s', 'OFF', 'off',
            'Mist without humidity feedback could push humidity up and invite fungus, so it is stopped.'],
        ['Exhaust fan', 'AUTO', 'ON', 'on',
            'With no remote control, the exhaust fan runs to move hot air out and prevent heat build-up in the greenhouse.'],
        ['LED grow lights', 'AUTO · light level', 'DS3231 RTC schedule', 'sched',
            'The battery-backed DS3231 clock keeps a fixed light schedule going with no Wi-Fi or NTP.'],
        ['Mesh cover', 'AUTO · sun and heat', 'Hold safe position', 'hold',
            'The servo stays where it is instead of moving on stale data. Confirm the exact safe position with the firmware (NTT 402).'],
    ];
?>
<div class="card cx-failsafe" data-failsafe>
    <div class="cx-snap-head">
        <h3>45-second fail-safe simulator</h3>
        <p class="cx-pill is-online" data-fs-pill role="status"><span class="cx-pill-dot" aria-hidden="true"></span><span data-fs-pill-text>Normal · Online Auto Mode</span></p>
    </div>
    <p class="mt-1 maxw-m">See what the controller does by itself when Wi-Fi or the server has been unreachable for 45 seconds. This is a demonstration only; it does not touch any equipment.</p>
    <p class="mt-2"><button class="btn btn-primary" type="button" data-fs-toggle aria-pressed="false">Simulate Wi-Fi / Server Drop (45s)</button></p>
    <ul class="cx-acts mt-2">
        <?php $__currentLoopData = $acts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$name, $normal, $fail, $tone, $why]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <li class="cx-act">
                <div>
                    <strong><?php echo e($name); ?></strong>
                    <p class="muted small" data-act-why data-normal-why="Runs automatically from the Rules Engine and the Owner's settings." data-fail-why="<?php echo e($why); ?>">Runs automatically from the Rules Engine and the Owner's settings.</p>
                </div>
                <span class="cx-state is-auto" data-act-state data-normal="<?php echo e($normal); ?>" data-fail="<?php echo e($fail); ?>" data-fail-tone="<?php echo e($tone); ?>"><?php echo e($normal); ?></span>
            </li>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </ul>
</div>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/partials/home/failsafe.blade.php ENDPATH**/ ?>