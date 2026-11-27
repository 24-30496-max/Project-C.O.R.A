<?php $__env->startSection('title', 'Messages'); ?>

<?php $__env->startSection('content'); ?>
<div class="page-head"><h1>Messages</h1><p>Sent through the public contact form. New messages are listed first.</p></div>

<div class="table-wrap"><table class="data">
    <thead><tr><th>From</th><th>Subject</th><th>Type</th><th>Received</th><th>Status</th></tr></thead>
    <tbody>
    <?php $__empty_1 = true; $__currentLoopData = $messages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <tr>
            <td><?php echo e($m->name); ?><div class="muted small"><?php echo e($m->email); ?></div></td>
            <td><a href="<?php echo e(route('admin.messages.show', $m)); ?>"><?php echo e(\Illuminate\Support\Str::limit($m->subject, 60)); ?></a></td>
            <td><?php echo e(\App\Models\ContactMessage::TYPES[$m->type] ?? $m->type); ?></td>
            <td class="nowrap"><?php echo e($m->created_at->diffForHumans()); ?></td>
            <td><span class="chip <?php if($m->status === 'new'): ?> chip-warn <?php elseif($m->status === 'replied'): ?> chip-ok <?php else: ?> chip-mute <?php endif; ?>"><?php echo e(ucfirst($m->status)); ?></span></td>
        </tr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <tr><td colspan="5">No messages yet.</td></tr>
    <?php endif; ?>
    </tbody>
</table></div>
<?php echo e($messages->links()); ?>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/admin/messages/index.blade.php ENDPATH**/ ?>