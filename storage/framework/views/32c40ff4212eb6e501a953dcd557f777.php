
<?php ($dev = $snapshot['device']); ?>
<div id="conn" class="banner <?php if(! $dev['exists'] || ! $dev['online']): ?> banner-offline <?php endif; ?>" role="status">
    <?php if(! $dev['exists']): ?>
        No controller has connected yet.
    <?php elseif(! $dev['online']): ?>
        Controller offline. Values below are the last known ones.
    <?php else: ?>
        Controller online.
    <?php endif; ?>
</div>
<div id="sim" class="banner banner-sim" <?php if(! ($dev['exists'] && $dev['is_simulator'])): ?> hidden <?php endif; ?>>
    <strong>Demo data.</strong> These readings come from the simulator, not the real greenhouse.
</div>
<div id="locked" class="banner banner-locked" role="alert" <?php if(! $dev['emergency_locked']): ?> hidden <?php endif; ?>>
    <strong>Emergency stop is engaged.</strong> All equipment is off and the mesh cover is closed. An Owner/Admin can unlock it on the Equipment page.
</div>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/dashboard/_status.blade.php ENDPATH**/ ?>