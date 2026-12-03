<?php $__env->startSection('title', 'Error log'); ?>

<?php $__env->startSection('content'); ?>
<div class="page-head"><h1>Error log</h1><p>Unexpected server errors. Visitors see a friendly message; the details are kept here for the team.</p></div>

<div class="table-wrap"><table class="data">
    <thead><tr><th>When</th><th>Error</th><th>Where</th><th>Page</th></tr></thead>
    <tbody>
    <?php $__empty_1 = true; $__currentLoopData = $errorLogs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <tr>
            <td class="nowrap"><?php echo e($e->created_at->format('M j, g:i a')); ?></td>
            <td><strong><?php echo e(class_basename($e->exception)); ?></strong><div class="small muted"><?php echo e(\Illuminate\Support\Str::limit($e->message, 160)); ?></div></td>
            <td class="small"><?php echo e($e->file); ?>:<?php echo e($e->line); ?></td>
            <td class="small"><?php echo e($e->method); ?> /<?php echo e(ltrim((string) $e->url, '/')); ?></td>
        </tr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <tr><td colspan="4">No errors recorded. That is the goal.</td></tr>
    <?php endif; ?>
    </tbody>
</table></div>
<?php echo e($errorLogs->links()); ?>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/admin/errors.blade.php ENDPATH**/ ?>