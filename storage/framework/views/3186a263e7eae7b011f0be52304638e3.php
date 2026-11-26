<div class="cx-grid-2x2">
    <?php $__currentLoopData = config('greenhouse.courses'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <article class="cx-course cx-accent-<?php echo e($i + 1); ?>">
            <p><span class="chip"><?php echo e($c['code']); ?></span></p>
            <h3><?php echo e($c['title']); ?></h3>
            <p class="cx-course-who">Instructor: <?php echo e($c['instructor']); ?></p>
            <p class="mt-1"><?php echo e($c['focus']); ?></p>
        </article>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/partials/home/courses-grid.blade.php ENDPATH**/ ?>