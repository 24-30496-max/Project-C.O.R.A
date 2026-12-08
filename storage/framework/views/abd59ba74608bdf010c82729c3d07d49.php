<?php $__env->startSection('title', 'Alerts'); ?>

<?php $__env->startSection('content'); ?>
<div class="cmd">
<div class="page-head">
    <div>
        <h1>Alerts</h1>
        <p>Sensor readings outside target thresholds appear below. Resolved alerts remain available for 30 days before automatic archiving.</p>
    </div>
</div>

<div class="tabs" role="tablist" aria-label="Alert status">
    <a class="btn btn-sm" href="#active" role="tab">Active (<?php echo e($open->count()); ?>)</a>
    <a class="btn btn-sm" href="#resolved" role="tab">Resolved (<?php echo e($history->count()); ?>)</a>
    <a class="btn btn-sm" href="#archived" role="tab">Archived (<?php echo e($archived->count()); ?>)</a>
    <a class="btn btn-sm" href="#sms-logs" role="tab">SMS Logs (<?php echo e($smsLogs->count()); ?>)</a>
</div>

<section id="active" aria-labelledby="open-h" class="cmd-block">
    <div class="section-head"><h2 id="open-h">Active now</h2></div>
    <?php $__empty_1 = true; $__currentLoopData = $open; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <div class="alert-row <?php echo e($a->severity); ?>">
            <div>
                <span class="title"><?php echo e($a->message); ?></span>
                <div class="small"><?php echo e($a->detail); ?> · opened <?php echo e($a->opened_at->diffForHumans()); ?>

                    <?php if($a->acknowledged_at): ?> · acknowledged by <?php echo e($a->acknowledger?->name ?? 'staff'); ?> <?php endif; ?>
                </div>
            </div>
            <?php if (! ($a->acknowledged_at)): ?>
                <form method="post" action="<?php echo e(route('dashboard.alerts.acknowledge', $a)); ?>"><?php echo csrf_field(); ?> <button class="btn btn-sm" type="submit">Acknowledge</button></form>
            <?php endif; ?>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <p class="empty">No active alerts. Everything is within its target range.</p>
    <?php endif; ?>
</section>

<section id="resolved" aria-labelledby="past-h" class="cmd-block">
    <div class="section-head"><h2 id="past-h">Resolved in the last 30 days</h2></div>
    <?php if($history->isEmpty()): ?>
        <p class="empty">Resolved alerts from the last 30 days will be listed here.</p>
    <?php else: ?>
        <div class="table-wrap"><table class="data">
            <thead><tr><th>Alert</th><th>Details</th><th>Opened</th><th>Resolved</th></tr></thead>
            <tbody>
            <?php $__currentLoopData = $history; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td><span class="chip <?php if($a->severity === 'critical'): ?> chip-bad <?php else: ?> chip-warn <?php endif; ?>"><?php echo e($a->message); ?></span></td>
                    <td><?php echo e($a->detail); ?></td>
                    <td class="nowrap"><?php echo e($a->opened_at->format('M j, g:i a')); ?></td>
                    <td class="nowrap"><?php echo e($a->resolved_at?->format('M j, g:i a') ?? '–'); ?></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table></div>
        <?php echo e($history->links()); ?>

    <?php endif; ?>
</section>

<section id="archived" aria-labelledby="archived-h" class="cmd-block">
    <div class="section-head"><h2 id="archived-h">Archived alerts</h2></div>
    <?php if($archived->isEmpty()): ?>
        <p class="empty">Alerts older than 30 days will appear here after the archive schedule runs.</p>
    <?php else: ?>
        <div class="table-wrap"><table class="data">
            <thead><tr><th>Alert</th><th>Details</th><th>Resolved</th><th>Archived</th></tr></thead>
            <tbody>
            <?php $__currentLoopData = $archived; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td><span class="chip chip-mute"><?php echo e($a->message); ?></span></td>
                    <td><?php echo e($a->detail); ?></td>
                    <td class="nowrap"><?php echo e($a->resolved_at?->format('M j, Y, g:i a') ?? '–'); ?></td>
                    <td class="nowrap"><?php echo e($a->archived_at?->format('M j, Y, g:i a') ?? '–'); ?></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table></div>
        <?php echo e($archived->links()); ?>

    <?php endif; ?>
</section>

<section id="sms-logs" aria-labelledby="sms-logs-h" class="cmd-block">
    <div class="section-head"><h2 id="sms-logs-h">Outgoing SMS Alert Logs (TextBee)</h2></div>
    <?php if($smsLogs->isEmpty()): ?>
        <p class="empty">No outgoing SMS alert logs yet.</p>
    <?php else: ?>
        <div class="table-wrap"><table class="data">
            <thead>
                <tr>
                    <th>Recipient</th>
                    <th>Alert Trigger</th>
                    <th>Message Preview</th>
                    <th>Timestamp</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php $__currentLoopData = $smsLogs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $log): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td>
                        <?php echo e($log->number_masked); ?>

                        <?php if($log->user): ?>
                            <div class="small muted"><?php echo e($log->user->name); ?></div>
                        <?php endif; ?>
                    </td>
                    <td><?php echo e($log->kind === 'test' ? 'Test message' : ($log->alert_code ?? 'Alert')); ?></td>
                    <td>
                        <?php echo e($log->message ? \Illuminate\Support\Str::limit($log->message, 80) : ($log->error ?? '–')); ?>

                        <?php if($log->error && $log->message): ?>
                            <div class="small muted"><?php echo e($log->error); ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="nowrap"><?php echo e($log->created_at?->format('M j, Y, g:i a') ?? '–'); ?></td>
                    <td>
                        <span class="chip <?php if($log->status === 'sent'): ?> chip-ok <?php elseif($log->status === 'failed'): ?> chip-bad <?php elseif($log->status === 'queued'): ?> chip-warn <?php else: ?> chip-mute <?php endif; ?>">
                            <?php echo e(ucfirst($log->status)); ?>

                        </span>
                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table></div>
        <?php echo e($smsLogs->links()); ?>

    <?php endif; ?>
</section>
</div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/dashboard/alerts.blade.php ENDPATH**/ ?>