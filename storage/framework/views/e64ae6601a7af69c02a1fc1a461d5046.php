<?php $__env->startSection('title', 'Equipment'); ?>
<?php $__env->startPush('head'); ?><script src="<?php echo e(asset('js/dashboard.js')); ?>" defer></script><?php $__env->stopPush(); ?>

<?php ($dev = $snapshot['device']); ?>
<?php ($canSend = $dev['exists'] && $dev['online'] && ! $dev['emergency_locked']); ?>

<?php $__env->startSection('content'); ?>
<div id="live" class="cmd" data-url="<?php echo e(route('dashboard.api.latest')); ?>" data-temp-unit="c">
    <div class="page-head">
        <h1>Equipment</h1>
        <p>Override the greenhouse's automatic rules. A command reaches the controller on its next report, usually within seconds, and the rules take over again afterwards.</p>
    </div>

    <?php echo $__env->make('dashboard._status', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <?php if (! ($canSend)): ?>
        <p class="flash flash-error">Commands are paused: <?php if(! $dev['exists']): ?> no controller has connected yet. <?php elseif(! $dev['online']): ?> the controller is offline. <?php else: ?> the emergency stop is engaged. <?php endif; ?></p>
    <?php endif; ?>

    <div class="equip-grid cmd-block">
        <?php $__currentLoopData = $snapshot['equipment']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="equip" data-equip="<?php echo e($e['key']); ?>" data-actuator="<?php echo e($e['key']); ?>">
                <h3><?php echo e($e['label']); ?></h3>
                <p class="state"><span class="lamp <?php if($e['is_on']): ?> on <?php endif; ?>" data-lamp></span><span data-state><?php echo e($e['state']); ?></span></p>
                <p class="meta">
                    <?php if($e['changed_at']): ?>
                        Changed <?php echo e(\Carbon\Carbon::parse($e['changed_at'])->diffForHumans()); ?><?php if($e['source']): ?> by <?php echo e($e['source'] === 'device' ? 'the controller' : $e['source']); ?><?php endif; ?>.
                    <?php else: ?>
                        No change recorded yet.
                    <?php endif; ?>
                </p>
                <p class="meta" data-pending <?php if(! $e['pending']): ?> hidden <?php endif; ?>>Waiting for the controller to confirm.</p>
                <form method="post" action="<?php echo e(route('dashboard.equipment.toggle', ['equipment' => $e['key']])); ?>" data-actuator-form>
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="on" value="<?php echo e($e['is_on'] ? 0 : 1); ?>">
                    <button class="btn btn-primary w-full" type="submit" <?php if(! $canSend): echo 'disabled'; endif; ?> data-actuator-button><?php echo e($e['is_on'] ? $e['verb_off'] : $e['verb_on']); ?></button>
                </form>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>

    <section class="danger-zone cmd-block" aria-labelledby="stop-h">
        <h2 id="stop-h">Emergency stop</h2>
        <p class="mt-1 maxw-m">Stops the pump, fans, humidifier and grow lights and closes the mesh cover. This is a software stop. For a real power cut-off, use the physical emergency switch.</p>
        <div class="form-actions">
            <form method="post" action="<?php echo e(route('dashboard.equipment.stop')); ?>" data-confirm="Stop all greenhouse equipment now?">
                <?php echo csrf_field(); ?>
                <button class="btn btn-danger-solid" type="submit" <?php if(! $dev['exists'] || ! $dev['online'] || $dev['emergency_locked']): echo 'disabled'; endif; ?>>Stop Everything</button>
            </form>
            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('administer')): ?>
                <?php if($locked): ?>
                    <form method="post" action="<?php echo e(route('dashboard.equipment.release')); ?>" data-confirm="Only unlock after the cause is fixed. Unlock the emergency stop?">
                        <?php echo csrf_field(); ?>
                        <button class="btn btn-danger" type="submit">Unlock Emergency Stop</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->denies('administer')): ?>
            <?php if($locked): ?><p class="mt-1 muted">Only an Owner/Admin can unlock the emergency stop.</p><?php endif; ?>
        <?php endif; ?>
    </section>

    <div class="grid grid-2 cmd-block">
        <section aria-labelledby="ev-h">
            <div class="section-head"><h2 id="ev-h">Recent changes</h2></div>
            <?php if($events->isEmpty()): ?>
                <p class="empty">No equipment changes recorded yet.</p>
            <?php else: ?>
                <div class="table-wrap"><table class="data">
                    <thead><tr><th>When</th><th>Equipment</th><th>State</th><th>Source</th></tr></thead>
                    <tbody>
                    <?php $__currentLoopData = $events; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ev): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr>
                            <td class="nowrap"><?php echo e($ev->created_at->diffForHumans()); ?></td>
                            <td><?php echo e($ev->equipment->label); ?></td>
                            <td><?php echo e(config('greenhouse.equipment.'.$ev->equipment->key.'.'.($ev->is_on ? 'on' : 'off'))); ?></td>
                            <td><?php echo e($ev->user?->name ?? ($ev->source === 'auto' ? 'Controller (automatic)' : ucfirst($ev->source))); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                </table></div>
            <?php endif; ?>
        </section>
        <section aria-labelledby="cmd-h">
            <div class="section-head"><h2 id="cmd-h">Recent commands</h2></div>
            <?php if($commands->isEmpty()): ?>
                <p class="empty">No commands sent yet.</p>
            <?php else: ?>
                <div class="table-wrap"><table class="data">
                    <thead><tr><th>Sent</th><th>Command</th><th>By</th><th>Result</th></tr></thead>
                    <tbody>
                    <?php $__currentLoopData = $commands; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr>
                            <td class="nowrap"><?php echo e($c->created_at->diffForHumans()); ?></td>
                            <td><?php echo e($c->equipment?->label ?? str_replace('_', ' ', $c->action)); ?> <?php if($c->equipment): ?><span class="muted"><?php echo e($c->action); ?></span><?php endif; ?></td>
                            <td><?php echo e($c->requester?->name ?? '–'); ?></td>
                            <td><span class="chip <?php if(in_array($c->status, ['pending', 'delivered'])): ?> chip-warn <?php elseif(in_array($c->status, ['rejected', 'expired'])): ?> chip-bad <?php endif; ?>"><?php echo e($c->status === 'applied' ? 'Done' : ucfirst($c->status)); ?></span></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                </table></div>
            <?php endif; ?>
        </section>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/dashboard/equipment.blade.php ENDPATH**/ ?>