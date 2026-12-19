
<?php
    $m = $snapshot['metrics'] ?? [];
    $soilVal = $m['soil_moisture'] ?? null;
    $tiles = [
        ['temperature_c', 'Air temperature', '°C', isset($m['temperature_c']) ? number_format((float) $m['temperature_c'], 1) : '–'],
        ['humidity_pct', 'Relative humidity', '%', isset($m['humidity_pct']) ? number_format((float) $m['humidity_pct'], 0) : '–'],
        ['soil_moisture', 'Soil moisture', '%', $soilVal !== null ? number_format((float) $soilVal, 0) : '–'],
        ['light_lux', 'Light', 'lux', isset($m['light_lux']) ? number_format((float) $m['light_lux'], 0) : '–'],
        ['water_distance_cm', 'Water level (distance)', 'cm', isset($m['water_distance_cm']) ? number_format((float) $m['water_distance_cm'], 1) : '–'],
        ['gas_raw', 'Air quality (raw)', '', isset($m['gas_raw']) ? number_format((float) $m['gas_raw'], 0) : '–'],
    ];
?>
<div class="card cx-snapshot" data-snapshot data-url="<?php echo e(route('home.snapshot')); ?>" data-interval="20000">
    <div class="cx-snap-head">
        <h3>Live greenhouse snapshot</h3>
        <p class="cx-pill <?php echo e($snapshot['online'] ? 'is-online' : 'is-offline'); ?>" data-snap-pill role="status">
            <span class="cx-pill-dot" aria-hidden="true"></span>
            <span data-snap-pill-text><?php echo e($snapshot['online'] ? 'Controller Online' : 'Controller Offline (45s Fail-Safe)'); ?></span>
        </p>
    </div>
    <div class="stat-grid mt-2">
        <?php $__currentLoopData = $tiles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$key, $label, $unit, $value]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="stat"><div class="n"><span data-snap="<?php echo e($key); ?>"><?php echo e($value); ?></span><?php if($unit): ?> <small><?php echo e($unit); ?></small><?php endif; ?></div><div class="l"><?php echo e($label); ?></div></div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
    <p class="hint mt-2" data-snap-note>
        <?php if($snapshot['demo']): ?>
            Sample values shown — controller is offline.
        <?php elseif($snapshot['simulated']): ?>
            Simulated values shown — test mode active.
        <?php else: ?>
            Live readings from the greenhouse controller.
        <?php endif; ?>
        View-only (staff sign-in required for controls).
    </p>
</div>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/partials/home/snapshot.blade.php ENDPATH**/ ?>