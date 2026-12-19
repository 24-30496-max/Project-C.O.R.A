<?php $keys = config('greenhouse.blueprints'); ?>
<div class="cx-blueprints" data-carousel>
    <div class="cx-tabs" role="tablist" aria-label="Diagrams">
        <?php $__currentLoopData = $keys; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $key): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <button class="cx-tab <?php if($i === 0): ?> is-active <?php endif; ?>" type="button" role="tab" data-dot aria-selected="<?php echo e($i === 0 ? 'true' : 'false'); ?>"><?php echo e(['ipo-framework' => 'IPO', 'system-architecture' => '4-Tier', 'system-integration' => '12-Path', 'dfd-level1' => 'DFD', 'database-erd' => 'ERD'][$key] ?? $key); ?></button>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
    <div class="cx-track">
        <?php $__currentLoopData = $keys; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $key): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php $d = config('greenhouse.showcase.'.$key); ?>
            <figure class="cx-slide cx-bp <?php if($i === 0): ?> is-active <?php endif; ?>" data-slide role="tabpanel">
                <button class="cx-zoom" type="button" data-zoom aria-label="Zoom in: <?php echo e($d['caption']); ?>">
                    <?php echo $__env->make('partials.home.slot', ['file' => $d['file'], 'alt' => $d['alt'], 'label' => 'Diagram slot'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                    <span class="cx-zoom-hint" aria-hidden="true">Click to zoom</span>
                </button>
                <figcaption data-caption><?php echo e($d['caption']); ?></figcaption>
            </figure>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
    <div class="cx-controls">
        <button class="cx-arrow" type="button" data-prev aria-label="Previous diagram"><svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true" focusable="false"><path d="M12.5 4.5 7 10l5.5 5.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
        <span class="cx-counter" data-counter aria-live="polite">1 / <?php echo e(count($keys)); ?></span>
        <button class="cx-arrow" type="button" data-next aria-label="Next diagram"><svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true" focusable="false"><path d="M7.5 4.5 13 10l-5.5 5.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
    </div>
</div>
<dialog class="cx-lightbox" data-lightbox aria-label="Diagram viewer">
    <div class="cx-lb-bar">
        <p class="cx-lb-caption" data-lb-caption></p>
        <button class="btn btn-sm" type="button" data-lb-close>Close</button>
    </div>
    <div class="cx-lb-body" data-lb-body></div>
    <p class="cx-lb-hint">Click the image to toggle full size. Press Esc to close.</p>
</dialog>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/partials/home/blueprints.blade.php ENDPATH**/ ?>