<?php $__env->startSection('title', 'History'); ?>
<?php $__env->startPush('head'); ?><script src="<?php echo e(asset('js/history.js')); ?>" defer></script><?php $__env->stopPush(); ?>

<?php
    $labels = $metrics->mapWithKeys(fn ($m) => [$m->metric => ['label' => $m->label, 'unit' => $m->unit]]);
    $first = $metrics->first()?->metric;
?>

<?php $__env->startSection('content'); ?>
<div id="history" class="cmd" data-url="<?php echo e(route('dashboard.api.history')); ?>" data-telemetry="history" data-first="<?php echo e($first); ?>" data-range="<?php echo e($defaultRange); ?>" data-temp-unit="<?php echo e($unit); ?>" data-labels="<?php echo e(json_encode($labels)); ?>">
    <div class="page-head">
        <h1>History</h1>
        <p>How each reading changed over time. The green band is the target range.</p>
    </div>

    <div class="cluster mb-2">
        <div class="tabs" id="metric-tabs" role="group" aria-label="Sensor">
            <?php $__currentLoopData = $metrics; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <button type="button" data-metric="<?php echo e($m->metric); ?>" aria-pressed="<?php echo e($loop->first ? 'true' : 'false'); ?>"><?php echo e(\Illuminate\Support\Str::before($m->label, ' (')); ?></button>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>
    <div class="cluster mb-2">
        <div class="tabs" id="range-tabs" role="group" aria-label="Period">
            <?php $__currentLoopData = ['1h' => '1 hour', '6h' => '6 hours', '24h' => '24 hours', '7d' => '7 days']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $v => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <button type="button" data-range="<?php echo e($v); ?>" aria-pressed="<?php echo e($defaultRange === $v ? 'true' : 'false'); ?>"><?php echo e($l); ?></button>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>

    <div class="chart-card">
        <h2 id="chart-title">&nbsp;</h2>
        <div id="chart" class="chart-wide mt-1" aria-live="polite"></div>
    </div>
    <div id="stats" class="stat-grid mt-2"></div>

    <section class="cmd-block">
        <div class="section-head"><h2>Download the data</h2></div>
        <p class="muted mt-1">Every reading as a spreadsheet file (CSV). Times are in UTC.</p>
        <div class="cluster mt-1">
            <a class="btn btn-sm" href="<?php echo e(route('dashboard.export', ['days' => 1])); ?>">Last 24 hours</a>
            <a class="btn btn-sm" href="<?php echo e(route('dashboard.export', ['days' => 7])); ?>">Last 7 days</a>
        </div>
    </section>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/dashboard/history.blade.php ENDPATH**/ ?>