<?php $__env->startSection('title', 'Sign in'); ?>

<?php $__env->startSection('content'); ?>
<div class="narrow section">
    <h1>Sign in</h1>
    <form class="form-card mt-3" method="post" action="<?php echo e(route('login')); ?>" novalidate>
        <?php echo csrf_field(); ?>
        <?php echo $__env->make('partials.field', ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'auto' => 'username', 'required' => true], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php echo $__env->make('partials.field', ['name' => 'password', 'label' => 'Password', 'type' => 'password', 'auto' => 'current-password', 'required' => true], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <div class="check mt-2"><input id="remember" type="checkbox" name="remember" value="1"><label for="remember">Keep me signed in on this device</label></div>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Sign in</button>
            <a href="<?php echo e(route('password.request')); ?>">Forgot your password?</a>
        </div>
    </form>
    <p class="mt-2">New here? <a href="<?php echo e(route('register')); ?>">Create an account</a>.</p>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/auth/login.blade.php ENDPATH**/ ?>