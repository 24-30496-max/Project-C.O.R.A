<article class="cx-hw cx-hw-<?php echo e($kind); ?>" data-hw>
    <button class="cx-hw-head" type="button" aria-expanded="false">
        <span class="cx-hw-text">
            <strong><?php echo e($name); ?></strong>
            <span class="muted small"><?php echo e($sub); ?></span>
            <span class="chip chip-mute"><?php echo e($tag); ?></span>
        </span>
        <span class="cx-chev" aria-hidden="true"></span>
    </button>
    <div class="cx-hw-more">
        <div class="cx-hw-inner">
            <ul>
                <?php $__currentLoopData = $points; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($p); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
        </div>
    </div>
</article>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/partials/home/hw-card.blade.php ENDPATH**/ ?>