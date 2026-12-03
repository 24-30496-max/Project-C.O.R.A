<?php $__env->startSection('title', 'Audit trail'); ?>

<?php $__env->startSection('content'); ?>
<div class="page-head"><h1>Audit trail</h1><p>Who did what, and when. Equipment overrides, sign-ins, setting changes and content edits are recorded here.</p></div>

<nav class="filters" aria-label="Filter by type">
    <a href="<?php echo e(route('admin.audit')); ?>" <?php if($prefix === ''): ?> aria-current="true" <?php endif; ?>>All</a>
    <?php $__currentLoopData = $groups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $g): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <a href="<?php echo e(route('admin.audit', ['action' => $g])); ?>" <?php if($prefix === $g): ?> aria-current="true" <?php endif; ?>><?php echo e(ucfirst($g)); ?></a>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</nav>

<div class="table-wrap"><table class="data">
    <thead><tr><th>When</th><th>Who</th><th>What happened</th><th>Type</th></tr></thead>
    <tbody>
    <?php $__empty_1 = true; $__currentLoopData = $logs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $log): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <tr>
            <td class="nowrap"><?php echo e($log->created_at->format('M j, g:i:s a')); ?></td>
            <td><?php echo e($log->user?->name ?? 'Visitor or system'); ?></td>
            <td><?php echo e($log->description); ?></td>
            <td><span class="chip chip-mute"><?php echo e($log->action); ?></span></td>
        </tr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <tr><td colspan="4">Nothing recorded for this filter yet.</td></tr>
    <?php endif; ?>
    </tbody>
</table></div>
<?php echo e($logs->links()); ?>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/admin/audit.blade.php ENDPATH**/ ?>