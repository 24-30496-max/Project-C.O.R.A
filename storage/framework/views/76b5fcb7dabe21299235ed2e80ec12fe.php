<?php $__env->startSection('title', 'Frequently asked questions'); ?>
<?php $__env->startSection('description', 'Answers about power cuts, automatic watering, the emergency stop, sensors, accounts and privacy.'); ?>

<?php $__env->startSection('content'); ?>
<div class="container section">
    <div class="page-head">
        <h1>Frequently asked questions</h1>
        <p class="lede">Can't find your answer? <a href="<?php echo e(route('contact')); ?>">Send the team a message</a>.</p>
    </div>
    <div class="faq maxw-m">
        <?php $__empty_1 = true; $__currentLoopData = $faqs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $faq): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <details <?php if($loop->first): ?> open <?php endif; ?>>
                <summary><?php echo e($faq->question); ?></summary>
                <p class="answer"><?php echo e($faq->answer); ?></p>
            </details>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <p class="empty">No questions have been published yet.</p>
        <?php endif; ?>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/public/faq.blade.php ENDPATH**/ ?>