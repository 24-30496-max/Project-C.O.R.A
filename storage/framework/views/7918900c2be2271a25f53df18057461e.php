
<div class="cx-researchers">
    <?php $__currentLoopData = config('greenhouse.team'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $member): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <article class="cx-res">
            <div class="cx-res-photo">
                <?php echo $__env->make('partials.home.slot', ['file' => $member['portrait'], 'alt' => 'Portrait of '.$member['name'], 'label' => 'Portrait slot'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            </div>
            <div class="cx-res-body">
                <h3><?php echo e($member['display']); ?></h3>
                <p><span class="chip"><?php echo e($member['badge']); ?></span></p>
                <p class="muted small mt-1"><?php echo e($member['role']); ?></p>
                <dl class="kv mt-2">
                    <dt>Age</dt><dd><?php echo e($member['age']); ?> years old</dd>
                    <dt>Address</dt><dd><?php echo e($member['address']); ?></dd>
                </dl>
                <p class="mt-2"><strong>Focus:</strong> <?php echo e($member['focus']); ?></p>
            </div>
        </article>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/partials/home/researchers.blade.php ENDPATH**/ ?>