<?php $__env->startSection('title', 'Target ranges'); ?>

<?php $__env->startSection('content'); ?>
<div class="cmd">
<div class="page-head">
    <h1>Target ranges</h1>
    <p>The limits that open alerts and draw the green bands. Tick "Calibrated" once a limit has been checked against your own greenhouse. Leave a box empty for no limit. "Time of ON" is how long the linked equipment runs per cycle (0 = runs while the reading is out of range). "Max SMS alerts" caps the repeat texts sent to the Owner for one ongoing problem (default 5).</p>
</div>

<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('administer')): ?>
<form class="form-card" method="post" action="<?php echo e(route('dashboard.targets.update')); ?>" novalidate>
    <?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?>
    <?php $__currentLoopData = $ranges; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="range-row">
            <div class="name"><?php echo e($r->label); ?> <?php if($r->unit): ?><span class="muted">(<?php echo e($r->unit); ?>)</span><?php endif; ?></div>
            <div class="field">
                <label for="min-<?php echo e($r->metric); ?>">Minimum</label>
                <input id="min-<?php echo e($r->metric); ?>" type="number" step="any" name="ranges[<?php echo e($r->metric); ?>][min]" value="<?php echo e(old("ranges.{$r->metric}.min", $r->min_value)); ?>">
            </div>
            <div class="field">
                <label for="max-<?php echo e($r->metric); ?>">Maximum</label>
                <input id="max-<?php echo e($r->metric); ?>" type="number" step="any" name="ranges[<?php echo e($r->metric); ?>][max]" value="<?php echo e(old("ranges.{$r->metric}.max", $r->max_value)); ?>" <?php if($errors->has("ranges.{$r->metric}.max")): ?> aria-invalid="true" <?php endif; ?>>
                <?php if($errors->has("ranges.{$r->metric}.max")): ?><p class="error"><?php echo e($errors->first("ranges.{$r->metric}.max")); ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="ton-<?php echo e($r->metric); ?>">Time of ON (seconds)</label>
                <input id="ton-<?php echo e($r->metric); ?>" type="number" step="1" min="0" max="3600" name="ranges[<?php echo e($r->metric); ?>][time_on_seconds]" value="<?php echo e(old("ranges.{$r->metric}.time_on_seconds", $r->time_on_seconds)); ?>" <?php if($errors->has("ranges.{$r->metric}.time_on_seconds")): ?> aria-invalid="true" <?php endif; ?>>
                <?php if($errors->has("ranges.{$r->metric}.time_on_seconds")): ?><p class="error"><?php echo e($errors->first("ranges.{$r->metric}.time_on_seconds")); ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="rep-<?php echo e($r->metric); ?>">Max SMS alerts (default 5)</label>
                <input id="rep-<?php echo e($r->metric); ?>" type="number" step="1" min="0" max="20" name="ranges[<?php echo e($r->metric); ?>][max_alert_repeats]" value="<?php echo e(old("ranges.{$r->metric}.max_alert_repeats", $r->max_alert_repeats ?? 5)); ?>" <?php if($errors->has("ranges.{$r->metric}.max_alert_repeats")): ?> aria-invalid="true" <?php endif; ?>>
                <?php if($errors->has("ranges.{$r->metric}.max_alert_repeats")): ?><p class="error"><?php echo e($errors->first("ranges.{$r->metric}.max_alert_repeats")); ?></p><?php endif; ?>
            </div>
            <div class="check">
                <input type="hidden" name="ranges[<?php echo e($r->metric); ?>][calibrated]" value="0">
                <input id="cal-<?php echo e($r->metric); ?>" type="checkbox" name="ranges[<?php echo e($r->metric); ?>][calibrated]" value="1" <?php if(old("ranges.{$r->metric}.calibrated", $r->is_calibrated)): echo 'checked'; endif; ?>>
                <label for="cal-<?php echo e($r->metric); ?>">Calibrated</label>
            </div>
            <?php if($r->note): ?><p class="note"><?php echo e($r->note); ?></p><?php endif; ?>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Save target ranges</button></div>
</form>
<p class="muted mt-2 maxw-m">These values control the website's alerts and bands. The greenhouse's own rules run on the controller and use the values programmed into its firmware, so change both when you recalibrate.</p>
<?php else: ?>
<div class="table-wrap"><table class="data">
    <thead><tr><th>Measurement</th><th class="num">Minimum</th><th class="num">Maximum</th><th class="num">Time of ON</th><th class="num">Max SMS alerts</th><th>Status</th></tr></thead>
    <tbody>
    <?php $__currentLoopData = $ranges; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <tr>
            <td><?php echo e($r->label); ?></td>
            <td class="num"><?php echo e($r->min_value !== null ? rtrim(rtrim(number_format($r->min_value, 2), '0'), '.') : '–'); ?> <?php echo e($r->unit); ?></td>
            <td class="num"><?php echo e($r->max_value !== null ? rtrim(rtrim(number_format($r->max_value, 2), '0'), '.') : '–'); ?> <?php echo e($r->unit); ?></td>
            <td class="num"><?php echo e((int) $r->time_on_seconds); ?> s</td>
            <td class="num"><?php echo e($r->max_alert_repeats ?? 5); ?></td>
            <td><span class="chip <?php if (! ($r->is_calibrated)): ?> chip-warn <?php endif; ?>"><?php echo e($r->is_calibrated ? 'Calibrated' : 'Starting value'); ?></span></td>
        </tr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </tbody>
</table></div>
<p class="muted mt-2">Only an Owner/Admin can change these.</p>
<?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/dashboard/targets.blade.php ENDPATH**/ ?>