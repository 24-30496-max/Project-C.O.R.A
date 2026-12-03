<?php $__env->startSection('title', 'SMS log'); ?>

<?php $__env->startSection('content'); ?>
<div class="page-head">
    <h1>SMS log</h1>
    <p>Every text message the site tried to send. Only masked numbers are kept. Demo simulator alerts never send messages.</p>
</div>

<div class="banner <?php if (! ($enabled)): ?> banner-offline <?php endif; ?>">
    <?php if($enabled): ?>
        <strong>SMS sending is on.</strong> <?php echo e($recipients); ?> <?php echo e(\Illuminate\Support\Str::plural('person', $recipients)); ?> will receive alerts (Owner only).
    <?php else: ?>
        <strong>SMS sending is off.</strong> Set <code>SMS_ALERTS_ENABLED=true</code>, <code>SEMAPHORE_API_KEY</code> and <code>SEMAPHORE_SENDER</code> in the private <code>.env</code> file, then restart the site.
    <?php endif; ?>
</div>

<div class="table-wrap"><table class="data">
    <thead><tr><th>When</th><th>To</th><th>Person</th><th>Reason</th><th>Result</th></tr></thead>
    <tbody>
    <?php $__empty_1 = true; $__currentLoopData = $logs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <tr>
            <td class="nowrap"><?php echo e($l->created_at->format('M j, g:i a')); ?></td>
            <td><?php echo e($l->number_masked); ?></td>
            <td><?php echo e($l->user?->name ?? '–'); ?></td>
            <td><?php echo e($l->kind === 'test' ? 'Test message' : ($l->alert_code ?? 'Alert')); ?></td>
            <td><span class="chip <?php if($l->status === 'failed'): ?> chip-bad <?php elseif($l->status === 'skipped'): ?> chip-mute <?php else: ?> chip-ok <?php endif; ?>"><?php echo e(ucfirst($l->status)); ?></span><?php if($l->error): ?><div class="small muted"><?php echo e($l->error); ?></div><?php endif; ?></td>
        </tr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <tr><td colspan="5">No messages yet.</td></tr>
    <?php endif; ?>
    </tbody>
</table></div>
<?php echo e($logs->links()); ?>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/admin/sms.blade.php ENDPATH**/ ?>