<?php $__env->startSection('title', 'Live readings'); ?>
<?php $__env->startPush('head'); ?><script src="<?php echo e(asset('js/dashboard.js')); ?>" defer></script><?php $__env->stopPush(); ?>

<?php
    $f = $unit === 'f';
    $fmt = function (array $m) use ($f) {
        if ($m['value'] === null) { return '–'; }
        $v = (float) $m['value'];
        if ($m['key'] === 'temperature_c' && $f) { $v = $v * 9 / 5 + 32; }
        if ($m['key'] === 'light_lux') { return $v >= 1000 ? number_format($v / 1000, 1).'k' : (string) round($v); }
        if (in_array($m['key'], ['water_distance_cm', 'temperature_c', 'humidity_pct'], true)) { return number_format($v, 1); }
        return (string) round($v);
    };
    $unitOf = fn (array $m) => $m['key'] === 'temperature_c' ? ($f ? '°F' : '°C') : ($m['unit'] ?? '');
    $pos = function (array $m, $v) {
        $lo = $m['scale']['min']; $hi = $m['scale']['max'];
        if ($m['scale']['log']) { $lo = 0; $hi = log10($hi + 1); $v = log10(max($v, 0) + 1); }
        return max(0, min(100, (($v - $lo) / ($hi - $lo)) * 100));
    };
    $dev = $snapshot['device'];
?>

<?php $__env->startSection('content'); ?>
<div id="live" class="cmd" data-url="<?php echo e(route('dashboard.api.latest')); ?>" data-temp-unit="<?php echo e($unit); ?>">
    <div class="page-head">
        <h1>Live readings</h1>
        <p>What the greenhouse sees right now. This page updates by itself every few seconds.</p>
    </div>

    <?php echo $__env->make('dashboard._status', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <section aria-labelledby="alerts-h" class="cmd-block">
        <div class="section-head"><h2 id="alerts-h">Active alerts</h2><a href="<?php echo e(route('dashboard.alerts')); ?>">Alert history</a></div>
        <div id="alert-list">
            <?php $__empty_1 = true; $__currentLoopData = $snapshot['alerts']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <div class="alert-row <?php echo e($a['severity']); ?>">
                    <div><span class="title"><?php echo e($a['message']); ?></span><?php if($a['detail']): ?><div class="small"><?php echo e($a['detail']); ?></div><?php endif; ?></div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <p class="empty">No active alerts. Everything is within its target range.</p>
            <?php endif; ?>
        </div>
    </section>

    <section aria-labelledby="metrics-h" class="cmd-block">
        <div class="section-head"><h2 id="metrics-h">Sensors</h2><p class="cmd-legend" aria-hidden="true"><span class="status status-ok">In range</span><span class="status status-warn">Out of range</span><span class="status status-crit">Critical</span></p></div>
        <div class="metric-grid">
            <?php $__currentLoopData = $snapshot['metrics']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <article class="metric" data-metric="<?php echo e($m['key']); ?>" data-status="<?php echo e($m['status']); ?>">
                    <header>
                        <h3><?php echo e($m['label']); ?></h3>
                        <span data-chip class="chip <?php if($m['status'] === 'ok'): ?> chip-ok <?php elseif(in_array($m['status'], ['low', 'high'])): ?> chip-warn <?php elseif($m['status'] === 'critical'): ?> chip-bad <?php else: ?> chip-mute <?php endif; ?>"><?php echo e($m['status_text']); ?></span>
                    </header>
                    <p class="value"><span data-v><?php echo e($fmt($m)); ?></span><span class="unit" data-u><?php echo e($m['value'] === null ? '' : $unitOf($m)); ?></span></p>
                    <div class="strip" aria-hidden="true">
                        <?php if($m['min'] !== null || $m['max'] !== null): ?>
                            <?php ($a = $m['min'] !== null ? $pos($m, $m['min']) : 0); ?>
                            <?php ($b = $m['max'] !== null ? $pos($m, $m['max']) : 100); ?>
                            <span class="band" data-band="<?php echo e(round($a, 1)); ?>:<?php echo e(round($b - $a, 1)); ?>"></span>
                        <?php endif; ?>
                        <span class="marker" data-marker <?php if($m['value'] === null): ?> hidden <?php endif; ?>></span>
                    </div>
                    <p class="strip-legend">
                        <span><?php if($m['min'] !== null): ?><?php echo e($m['key'] === 'temperature_c' && $f ? round($m['min'] * 9 / 5 + 32, 1) : rtrim(rtrim(number_format($m['min'], 1), '0'), '.')); ?><?php else: ?>&nbsp;<?php endif; ?></span>
                        <span>target range</span>
                        <span><?php if($m['max'] !== null): ?><?php echo e($m['key'] === 'temperature_c' && $f ? round($m['max'] * 9 / 5 + 32, 1) : rtrim(rtrim(number_format($m['max'], 1), '0'), '.')); ?><?php else: ?>&nbsp;<?php endif; ?></span>
                    </p>
                    <?php if (! ($m['calibrated'])): ?><p class="strip-note">Starting value. Calibrate it for your greenhouse.</p><?php endif; ?>
                </article>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </section>

    <section aria-labelledby="equip-h" class="cmd-block">
        <div class="section-head"><h2 id="equip-h">Equipment</h2><a class="btn btn-sm" href="<?php echo e(route('dashboard.equipment')); ?>">Control equipment</a></div>
        <div class="equip-grid">
            <?php $__currentLoopData = $snapshot['equipment']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="equip" data-equip="<?php echo e($e['key']); ?>">
                    <h3><?php echo e($e['label']); ?></h3>
                    <p class="state"><span class="lamp <?php if($e['is_on']): ?> on <?php endif; ?>" data-lamp></span><span data-state><?php echo e($e['state']); ?></span></p>
                    <p class="meta" data-pending <?php if(! $e['pending']): ?> hidden <?php endif; ?>>Waiting for the controller to confirm.</p>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </section>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/dashboard/index.blade.php ENDPATH**/ ?>