<?php $__env->startSection('title', 'Analytics'); ?>
<?php $__env->startPush('head'); ?>
<script src="<?php echo e(asset('js/vendor/echarts.min.js')); ?>" defer></script>
<script src="<?php echo e(asset('js/admin-analytics.js')); ?>" defer></script>
<?php $__env->stopPush(); ?>

<?php
    $fmtTime = fn ($s) => $s >= 60 ? intdiv((int) $s, 60).'m '.((int) $s % 60).'s' : (int) $s.'s';
    $pagesPayload = $topPages->map(fn ($p) => [
        'path' => $p->path,
        'views' => (int) $p->views,
        'avg_label' => $p->avg_seconds ? $fmtTime(round($p->avg_seconds)) : '–',
    ])->values();
    $devicesPayload = $devices->map(fn ($d) => [
        'name' => ucfirst($d->device_type),
        'value' => (int) $d->views,
    ])->values();
?>

<?php $__env->startSection('content'); ?>
<div class="page-head">
    <div>
        <h1>Site analytics</h1>
        <p>How people use the public site and the dashboard. Visitors are counted by a scrambled session code, never by name or address.</p>
    </div>
</div>

<div class="stat-grid">
    <div class="stat"><div class="n"><?php echo e(number_format($summary['views_today'])); ?></div><div class="l">Page views today</div></div>
    <div class="stat"><div class="n"><?php echo e(number_format($summary['views_7d'])); ?></div><div class="l">Page views, 7 days</div></div>
    <div class="stat"><div class="n"><?php echo e(number_format($summary['visitors_7d'])); ?></div><div class="l">Visitors, 7 days</div></div>
    <div class="stat"><div class="n"><?php echo e($summary['avg_seconds'] ? $fmtTime($summary['avg_seconds']) : '–'); ?></div><div class="l">Average time on page</div></div>
    <div class="stat"><div class="n"><?php echo e(number_format($summary['members'])); ?></div><div class="l">Accounts</div></div>
    <div class="stat <?php echo e($summary['pending_users'] > 0 ? 'stat-warn' : ''); ?>"><div class="n"><?php echo e(number_format($summary['pending_users'])); ?></div><div class="l"><a href="<?php echo e(route('admin.users')); ?>">Awaiting approval</a></div></div>
    <div class="stat <?php echo e($summary['new_messages'] > 0 ? 'stat-warn' : ''); ?>"><div class="n"><?php echo e(number_format($summary['new_messages'])); ?></div><div class="l"><a href="<?php echo e(route('admin.messages')); ?>">New messages</a></div></div>
    <div class="stat <?php echo e($summary['errors_7d'] > 0 ? 'stat-warn' : ''); ?>"><div class="n"><?php echo e(number_format($summary['errors_7d'])); ?></div><div class="l"><a href="<?php echo e(route('admin.errors')); ?>">Errors, 7 days</a></div></div>
</div>

<section class="chart-card mt-3" aria-labelledby="trend-h">
    <h2 id="trend-h">Last 14 days</h2>
    <div class="analytics-chart analytics-chart-trend mt-1" data-analytics-trend="<?php echo e(json_encode($series)); ?>" role="img" aria-label="Dual-axis combo chart of page views and visitors for each of the last 14 days. A table follows."></div>
    <details class="mt-2">
        <summary>View as a table</summary>
        <div class="table-wrap mt-1"><table class="data">
            <thead><tr><th>Day</th><th class="num">Page views</th><th class="num">Visitors</th></tr></thead>
            <tbody><?php $__currentLoopData = $series; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><tr><td><?php echo e($d['label']); ?></td><td class="num"><?php echo e($d['views']); ?></td><td class="num"><?php echo e($d['visitors']); ?></td></tr><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></tbody>
        </table></div>
    </details>
</section>

<div class="grid grid-2 mt-3">
    <section class="chart-card" aria-labelledby="pages-h">
        <h2 id="pages-h" class="mb-2">Most visited pages (30 days)</h2>
        <?php if($topPages->isEmpty()): ?>
            <p class="empty">No page views recorded yet. Browse the public site and they will appear here.</p>
        <?php else: ?>
            <div class="analytics-chart analytics-chart-pages" data-analytics-pages="<?php echo e(json_encode($pagesPayload)); ?>" role="img" aria-label="Horizontal bar chart of most visited pages in the last 30 days."></div>
        <?php endif; ?>
    </section>

    <section class="chart-card" aria-labelledby="devices-h">
        <h2 id="devices-h" class="mb-2">Devices (30 days)</h2>
        <?php if($devices->isEmpty()): ?>
            <p class="empty">No data yet.</p>
        <?php else: ?>
            <div class="analytics-chart analytics-chart-devices" data-analytics-devices="<?php echo e(json_encode($devicesPayload)); ?>" role="img" aria-label="Donut chart of device types in the last 30 days."></div>
            <ul class="analytics-device-pills">
                <?php $__currentLoopData = $devices; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li><span class="chip chip-mute"><?php echo e(ucfirst($d->device_type)); ?>: <strong><?php echo e(number_format($d->views)); ?></strong></span></li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<section class="mt-3" aria-labelledby="art-h">
    <h2 id="art-h" class="mb-2">Articles</h2>
    <div class="table-wrap"><table class="data">
        <thead><tr><th>Article</th><th class="num">Views</th><th class="num">Likes</th><th class="num">Shares</th><th class="num">Comments</th></tr></thead>
        <tbody>
        <?php $__empty_1 = true; $__currentLoopData = $articles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr><td><?php echo e(\Illuminate\Support\Str::limit($a->title, 44)); ?></td><td class="num"><?php echo e($a->page_views_count); ?></td><td class="num"><?php echo e($a->likes_count); ?></td><td class="num"><?php echo e($a->shares_count); ?></td><td class="num"><?php echo e($a->comments_count); ?></td></tr>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr><td colspan="5">No articles yet.</td></tr>
        <?php endif; ?>
        </tbody>
    </table></div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/admin/analytics.blade.php ENDPATH**/ ?>