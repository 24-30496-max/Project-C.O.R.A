<?php $__env->startSection('title', 'Manage FAQ'); ?>

<?php $__env->startSection('content'); ?>
<div class="page-head"><h1>FAQ</h1><p>Questions are shown in the order of their number, lowest first.</p></div>

<div class="faq maxw-m">
<?php $__currentLoopData = $faqs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $faq): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <details>
        <summary><?php echo e($faq->question); ?> <?php if (! ($faq->is_published)): ?><span class="chip chip-mute">Hidden</span><?php endif; ?></summary>
        <form class="answer" method="post" action="<?php echo e(route('admin.faqs.update', $faq)); ?>">
            <?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?>
            <?php echo $__env->make('admin._faq-fields', ['faq' => $faq, 'suffix' => $faq->id], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <div class="form-actions"><button class="btn btn-primary btn-sm" type="submit">Save</button></div>
        </form>
        <form class="answer" method="post" action="<?php echo e(route('admin.faqs.destroy', $faq)); ?>" data-confirm="Delete this question?">
            <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?><button class="btn btn-sm btn-danger" type="submit">Delete question</button>
        </form>
    </details>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>

<form class="form-card maxw-m mt-4" method="post" action="<?php echo e(route('admin.faqs.store')); ?>">
    <?php echo csrf_field(); ?>
    <h2>Add a question</h2>
    <?php echo $__env->make('admin._faq-fields', ['faq' => new \App\Models\Faq(['sort_order' => ($faqs->max('sort_order') ?? 0) + 1, 'is_published' => true]), 'suffix' => 'new'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Add question</button></div>
</form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/admin/faqs.blade.php ENDPATH**/ ?>