<?php $__env->startSection('title', 'Target ranges'); ?>

<?php $__env->startSection('content'); ?>
<div class="cmd">
<div class="page-head">
    <div>
        <h1>Target ranges</h1>
        <p>Configure the sensor limits that trigger alerts and highlight green zones on your charts. Leave fields blank for no limit, use 0 seconds for continuous actuator runs, and mark each sensor Calibrated once field-tested.</p>
    </div>
</div>

<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('administer')): ?>
<?php
    $totalCount = $ranges->count();
    $calibratedCount = $ranges->filter(fn ($r) => (bool) old("ranges.{$r->metric}.calibrated", $r->is_calibrated))->count();
    $invertedHints = [
        'soil_raw' => 'Higher = Drier',
        'water_distance_cm' => 'Larger = Lower Tank',
    ];
    $reading = $latestReading ?? null;
?>
<form class="targets-form" method="post" action="<?php echo e(route('dashboard.targets.update')); ?>" data-targets-form novalidate>
    <?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?>

    <div class="targets-summary">
        <span class="chip <?php echo e($calibratedCount === $totalCount ? 'chip-ok' : 'chip-warn'); ?>" data-cal-summary>
            <span data-cal-count><?php echo e($calibratedCount); ?> of <?php echo e($totalCount); ?> calibrated</span>
        </span>
        <?php if($reading?->recorded_at): ?>
            <span class="targets-reading-time muted">Live reference from <?php echo e($reading->recorded_at->diffForHumans()); ?></span>
        <?php endif; ?>
    </div>

    <div class="targets-list">
        <?php $__currentLoopData = $ranges; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php
                $isCalibrated = (bool) old("ranges.{$r->metric}.calibrated", $r->is_calibrated);
                $isDhtFault = $reading && ! $reading->dht_ok && in_array($r->metric, ['temperature_c', 'humidity_pct'], true);
                $liveVal = ($reading && ! $isDhtFault) ? $reading->{$r->metric} : null;
                $formattedLive = $liveVal !== null ? rtrim(rtrim(number_format((float) $liveVal, 2), '0'), '.') : null;
            ?>
            <section class="range-row <?php echo e($isCalibrated ? 'is-calibrated' : 'is-uncalibrated'); ?>" data-range-card aria-labelledby="range-title-<?php echo e($r->metric); ?>">
                <div class="range-meta">
                    <span class="range-index" aria-hidden="true"><?php echo e(str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT)); ?></span>
                    <span class="range-status-bar" aria-hidden="true"></span>
                    <div class="range-title-group">
                        <h2 id="range-title-<?php echo e($r->metric); ?>" class="name">
                            <?php echo e($r->label); ?>

                            <?php if($r->unit): ?><span class="range-unit">(<?php echo e($r->unit); ?>)</span><?php endif; ?>
                        </h2>
                        <div class="range-submeta">
                            <?php if(isset($invertedHints[$r->metric])): ?>
                                <span class="range-hint-pill"><?php echo e($invertedHints[$r->metric]); ?></span>
                            <?php endif; ?>
                            <?php if($isDhtFault): ?>
                                <span class="range-live range-live-fault">Live: Sensor fault</span>
                            <?php elseif($formattedLive !== null): ?>
                                <span class="range-live">Live: <strong><?php echo e($formattedLive); ?><?php if($r->unit): ?> <?php echo e($r->unit); ?><?php endif; ?></strong></span>
                            <?php elseif($reading): ?>
                                <span class="range-live range-live-empty">Live: –</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="range-main">
                    <div class="range-fields">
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
                            <label for="rep-<?php echo e($r->metric); ?>">Max SMS alerts</label>
                            <input id="rep-<?php echo e($r->metric); ?>" type="number" step="1" min="0" max="20" name="ranges[<?php echo e($r->metric); ?>][max_alert_repeats]" value="<?php echo e(old("ranges.{$r->metric}.max_alert_repeats", $r->max_alert_repeats ?? 5)); ?>" <?php if($errors->has("ranges.{$r->metric}.max_alert_repeats")): ?> aria-invalid="true" <?php endif; ?>>
                            <?php if($errors->has("ranges.{$r->metric}.max_alert_repeats")): ?><p class="error"><?php echo e($errors->first("ranges.{$r->metric}.max_alert_repeats")); ?></p><?php endif; ?>
                        </div>
                    </div>

                    <?php if($r->note): ?><p class="note"><?php echo e($r->note); ?></p><?php endif; ?>
                </div>

                <div class="range-cal">
                    <input type="hidden" name="ranges[<?php echo e($r->metric); ?>][calibrated]" value="0">
                    <label class="cal-toggle" for="cal-<?php echo e($r->metric); ?>">
                        <input id="cal-<?php echo e($r->metric); ?>" class="cal-toggle-input" type="checkbox" name="ranges[<?php echo e($r->metric); ?>][calibrated]" value="1" data-cal-toggle <?php if($isCalibrated): echo 'checked'; endif; ?>>
                        <span class="cal-toggle-track" aria-hidden="true"></span>
                        <span class="cal-toggle-text">Calibrated</span>
                    </label>
                </div>
            </section>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>

    <div class="form-actions targets-actions">
        <span class="targets-actions-hint muted">Applies to website alerts and chart green zones.</span>
        <button class="btn btn-primary" type="submit">Save target ranges</button>
    </div>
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