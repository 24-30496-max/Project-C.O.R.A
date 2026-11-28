<?php $__env->startSection('title', 'Not allowed'); ?>
<?php $__env->startSection('heading', 'You don’t have access to this page'); ?>
<?php $__env->startSection('message', 'Your account is signed in, but it is not approved for this area. Dashboard access is approved by the Owner/Admin. Ask them, or use the contact form.'); ?>
<?php $__env->startSection('extra'); ?><a class="btn" href="/contact">Contact the team</a><?php $__env->stopSection(); ?>

<?php echo $__env->make('errors.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views\errors/403.blade.php ENDPATH**/ ?>