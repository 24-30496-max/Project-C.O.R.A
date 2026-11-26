
<?php
    $m = $snapshot['metrics'];
    $tiles = [
        ['temperature_c', 'Air temperature', '°C', number_format($m['temperature_c'], 1)],
        ['humidity_pct', 'Relative humidity', '%', number_format($m['humidity_pct'], 0)],
        ['soil_raw', 'Soil moisture (raw)', '', number_format($m['soil_raw'], 0)],
        ['light_lux', 'Light', 'lux', number_format($m['light_lux'], 0)],
        ['water_distance_cm', 'Water level (distance)', 'cm', number_format($m['water_distance_cm'], 1)],
        ['gas_raw', 'Air quality (raw)', '', number_format($m['gas_raw'], 0)],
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
            Demo baseline values: no controller has reported yet.
        <?php elseif($snapshot['simulated']): ?>
            Values come from the demo simulator.
        <?php else: ?>
            Latest reading from the greenhouse controller.
        <?php endif; ?>
        Read-only view. Controls are for signed-in staff only.
    </p>
</div>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/partials/home/snapshot.blade.php ENDPATH**/ ?>