<?php $__env->startSection('title', 'Analytics'); ?>

<?php
    $fmtTime = fn ($s) => $s >= 60 ? intdiv((int) $s, 60).'m '.((int) $s % 60).'s' : (int) $s.'s';
    $max = max(1, collect($series)->max('views'));
    $step = $max <= 10 ? 2 : (int) (10 ** floor(log10($max)));
    $top = (int) (ceil($max / $step) * $step);
    $W = 720; $H = 240; $L = 40; $B = 32; $T = 10;
    $slot = ($W - $L - 8) / count($series);
    $bw = $slot * 0.34;
    $Y = fn ($v) => $T + (1 - $v / $top) * ($H - $T - $B);
?>

<?php $__env->startSection('content'); ?>
<div class="page-head">
    <h1>Site analytics</h1>
    <p>How people use the public site and the dashboard. Visitors are counted by a scrambled session code, never by name or address.</p>
</div>

<div class="stat-grid">
    <div class="stat"><div class="n"><?php echo e(number_format($summary['views_today'])); ?></div><div class="l">Page views today</div></div>
    <div class="stat"><div class="n"><?php echo e(number_format($summary['views_7d'])); ?></div><div class="l">Page views, 7 days</div></div>
    <div class="stat"><div class="n"><?php echo e(number_format($summary['visitors_7d'])); ?></div><div class="l">Visitors, 7 days</div></div>
    <div class="stat"><div class="n"><?php echo e($summary['avg_seconds'] ? $fmtTime($summary['avg_seconds']) : '–'); ?></div><div class="l">Average time on page</div></div>
    <div class="stat"><div class="n"><?php echo e(number_format($summary['members'])); ?></div><div class="l">Accounts</div></div>
    <div class="stat"><div class="n"><?php echo e($summary['pending_users']); ?></div><div class="l"><a href="<?php echo e(route('admin.users')); ?>">Awaiting approval</a></div></div>
    <div class="stat"><div class="n"><?php echo e($summary['new_messages']); ?></div><div class="l"><a href="<?php echo e(route('admin.messages')); ?>">New messages</a></div></div>
    <div class="stat"><div class="n"><?php echo e($summary['errors_7d']); ?></div><div class="l"><a href="<?php echo e(route('admin.errors')); ?>">Errors, 7 days</a></div></div>
</div>

<section class="chart-card mt-3" aria-labelledby="trend-h">
    <h2 id="trend-h">Last 14 days</h2>
    <div class="chart-wide mt-1">
        <svg viewBox="0 0 <?php echo e($W); ?> <?php echo e($H); ?>" role="img" aria-label="Bar chart of page views and visitors for each of the last 14 days. A table follows.">
            <?php for($i = 0; $i <= 4; $i++): ?>
                <?php ($v = $top * $i / 4); ?>
                <line class="ch-axis" x1="<?php echo e($L); ?>" x2="<?php echo e($W - 8); ?>" y1="<?php echo e($Y($v)); ?>" y2="<?php echo e($Y($v)); ?>"/>
                <text class="ch-text" x="<?php echo e($L - 6); ?>" y="<?php echo e($Y($v) + 4); ?>" text-anchor="end"><?php echo e(round($v)); ?></text>
            <?php endfor; ?>
            <?php $__currentLoopData = $series; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php ($x = $L + $i * $slot + $slot * 0.12); ?>
                <rect class="ch-bar" x="<?php echo e(round($x, 1)); ?>" y="<?php echo e(round($Y($d['views']), 1)); ?>" width="<?php echo e(round($bw, 1)); ?>" height="<?php echo e(round(($H - $B) - $Y($d['views']), 1)); ?>"><title><?php echo e($d['label']); ?>: <?php echo e($d['views']); ?> views</title></rect>
                <rect class="ch-bar2" x="<?php echo e(round($x + $bw + 2, 1)); ?>" y="<?php echo e(round($Y($d['visitors']), 1)); ?>" width="<?php echo e(round($bw, 1)); ?>" height="<?php echo e(round(($H - $B) - $Y($d['visitors']), 1)); ?>"><title><?php echo e($d['label']); ?>: <?php echo e($d['visitors']); ?> visitors</title></rect>
                <?php if($i % 2 === 0): ?><text class="ch-text" x="<?php echo e(round($x + $bw, 1)); ?>" y="<?php echo e($H - 10); ?>" text-anchor="middle"><?php echo e($d['label']); ?></text><?php endif; ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </svg>
    </div>
    <p class="legend"><span><i class="ch-bar-key"></i>Page views</span><span><i class="ch-bar2-key"></i>Visitors</span></p>
    <details class="mt-2">
        <summary>View as a table</summary>
        <div class="table-wrap mt-1"><table class="data">
            <thead><tr><th>Day</th><th class="num">Page views</th><th class="num">Visitors</th></tr></thead>
            <tbody><?php $__currentLoopData = $series; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><tr><td><?php echo e($d['label']); ?></td><td class="num"><?php echo e($d['views']); ?></td><td class="num"><?php echo e($d['visitors']); ?></td></tr><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></tbody>
        </table></div>
    </details>
</section>

<div class="grid grid-2 mt-3">
    <section aria-labelledby="pages-h">
        <h2 id="pages-h" class="mb-2">Most visited pages (30 days)</h2>
        <?php if($topPages->isEmpty()): ?>
            <p class="empty">No page views recorded yet. Browse the public site and they will appear here.</p>
        <?php else: ?>
        <div class="table-wrap"><table class="data">
            <thead><tr><th>Page</th><th class="num">Views</th><th class="num">Avg. time</th></tr></thead>
            <tbody>
            <?php $__currentLoopData = $topPages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr><td><?php echo e($p->path); ?></td><td class="num"><?php echo e($p->views); ?></td><td class="num"><?php echo e($p->avg_seconds ? $fmtTime(round($p->avg_seconds)) : '–'); ?></td></tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table></div>
        <?php endif; ?>
    </section>
    <section aria-labelledby="art-h">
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

        <h2 class="mb-2 mt-3">Devices (30 days)</h2>
        <div class="table-wrap"><table class="data">
            <thead><tr><th>Device</th><th class="num">Views</th></tr></thead>
            <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $devices; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr><td><?php echo e(ucfirst($d->device_type)); ?></td><td class="num"><?php echo e($d->views); ?></td></tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="2">No data yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table></div>
    </section>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/admin/analytics.blade.php ENDPATH**/ ?>