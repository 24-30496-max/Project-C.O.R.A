<?php $__env->startSection('title', 'Page not found'); ?>
<?php $__env->startSection('heading', 'We can’t find that page'); ?>
<?php $__env->startSection('message', 'The link may be old or mistyped. Try the articles or the FAQ instead.'); ?>
<?php $__env->startSection('extra'); ?><a class="btn" href="/articles">Browse articles</a><?php $__env->stopSection(); ?>

<?php echo $__env->make('errors.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views\errors/404.blade.php ENDPATH**/ ?>