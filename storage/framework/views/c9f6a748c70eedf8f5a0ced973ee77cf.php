
<div class="grid grid-3">
    <?php $__currentLoopData = config('greenhouse.team'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $member): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <article class="card">
            <h3><?php echo e($member['name']); ?></h3>
            <p class="muted mt-1"><?php echo e($member['role']); ?></p>
        </article>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/partials/showcase/team-cards.blade.php ENDPATH**/ ?>