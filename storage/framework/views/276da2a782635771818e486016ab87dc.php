<?php $slides = config('greenhouse.carousel'); ?>
<section class="cx-band" aria-label="Project showcase">
    <div class="container">
        <div class="cx-carousel" data-carousel data-autoplay="6000" role="region" aria-roledescription="carousel" aria-label="Project showcase">
            <div class="cx-track">
                <?php $__currentLoopData = $slides; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $slide): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <article class="cx-slide <?php if($i === 0): ?> is-active <?php endif; ?>" data-slide role="group" aria-roledescription="slide" aria-label="<?php echo e($i + 1); ?> of <?php echo e(count($slides)); ?>">
                        <div class="cx-slide-media">
                            <?php if($slide['image']): ?>
                                <?php echo $__env->make('partials.home.slot', ['file' => config('greenhouse.showcase.'.$slide['image'].'.file'), 'alt' => config('greenhouse.showcase.'.$slide['image'].'.alt'), 'label' => $slide['title']], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                            <?php else: ?>
                                <div class="cx-mission">
                                    <p class="cx-mission-tag"><?php echo e(config('greenhouse.tagline')); ?></p>
                                    <p class="cx-mission-sdg">SDG 2: Zero Hunger</p>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="cx-slide-copy">
                            <p class="cx-kicker"><?php echo e($slide['kicker']); ?></p>
                            <h2><?php echo e($slide['title']); ?></h2>
                            <p><?php echo e($slide['text']); ?></p>
                        </div>
                    </article>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
            <div class="cx-controls">
                <button class="cx-arrow" type="button" data-prev aria-label="Previous slide"><svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true" focusable="false"><path d="M12.5 4.5 7 10l5.5 5.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
                <span class="cx-counter" data-counter aria-live="polite">1 / <?php echo e(count($slides)); ?></span>
                <div class="cx-dots">
                    <?php $__currentLoopData = $slides; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $slide): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <button class="cx-dot <?php if($i === 0): ?> is-active <?php endif; ?>" type="button" data-dot aria-label="Go to slide <?php echo e($i + 1); ?>: <?php echo e($slide['title']); ?>"></button>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
                <button class="cx-arrow" type="button" data-next aria-label="Next slide"><svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true" focusable="false"><path d="M7.5 4.5 13 10l-5.5 5.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
            </div>
        </div>
    </div>
</section>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/partials/home/showcase-carousel.blade.php ENDPATH**/ ?>