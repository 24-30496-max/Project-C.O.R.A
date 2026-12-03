<div class="table-wrap">
    <table class="data">
        <tbody>
            <?php $__currentLoopData = config('greenhouse.farm_profile'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $label => $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr><th scope="row"><?php echo e($label); ?></th><td><?php echo e($value); ?></td></tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody>
    </table>
</div>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/partials/showcase/farm-profile.blade.php ENDPATH**/ ?>