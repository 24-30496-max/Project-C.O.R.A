<?php $__env->startSection('title', 'Verify your email'); ?>

<?php $__env->startSection('content'); ?>
<div class="narrow section">
    <h1>Check your email</h1>
    <p class="lede mt-1">We sent a verification link to <strong><?php echo e(auth()->user()->email); ?></strong>. Open it to unlock comments, likes, testimonials and the dashboard.</p>
    <p class="muted mt-2">In the classroom demo, mail is written to the log file at <code>storage/logs/laravel.log</code> instead of being sent.</p>
    <div class="form-actions">
        <form method="post" action="<?php echo e(route('verification.send')); ?>"><?php echo csrf_field(); ?> <button class="btn btn-primary" type="submit">Send the link again</button></form>
        <form method="post" action="<?php echo e(route('logout')); ?>"><?php echo csrf_field(); ?> <button class="btn" type="submit">Sign out</button></form>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/auth/verify-email.blade.php ENDPATH**/ ?>