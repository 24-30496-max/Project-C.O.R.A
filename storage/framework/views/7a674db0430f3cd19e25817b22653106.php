<div class="grid grid-2">
    <?php $__currentLoopData = config('greenhouse.courses'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $course): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <article class="card">
            <p><span class="chip"><?php echo e($course['code']); ?></span></p>
            <h3 class="mt-1"><?php echo e($course['title']); ?></h3>
            <p class="muted small">Instructor: <?php echo e($course['instructor']); ?></p>
            <p class="mt-1"><?php echo e($course['focus']); ?></p>
        </article>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/partials/showcase/course-cards.blade.php ENDPATH**/ ?>