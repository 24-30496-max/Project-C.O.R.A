<?php $__env->startSection('title', 'Create an account'); ?>

<?php $__env->startSection('content'); ?>
<div class="narrow section">
    <h1>Create an account</h1>
    <p class="lede mt-1">Comment on articles, send a testimonial and personalise your reading. Greenhouse dashboard access is approved separately by the owner.</p>
    <form class="form-card mt-3" method="post" action="<?php echo e(route('register')); ?>" novalidate>
        <?php echo csrf_field(); ?>
        <?php echo $__env->make('partials.field', ['name' => 'name', 'label' => 'Full name', 'auto' => 'name', 'required' => true, 'max' => 120], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php echo $__env->make('partials.field', ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'auto' => 'email', 'required' => true, 'max' => 255, 'hint' => 'We send a verification link here.'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php echo $__env->make('partials.field', ['name' => 'password', 'label' => 'Password', 'type' => 'password', 'auto' => 'new-password', 'required' => true, 'hint' => 'At least 8 characters, with letters and numbers.'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php echo $__env->make('partials.field', ['name' => 'password_confirmation', 'label' => 'Repeat password', 'type' => 'password', 'auto' => 'new-password', 'required' => true], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <div class="check mt-2">
            <input id="terms" type="checkbox" name="terms" value="1" <?php if(old('terms')): echo 'checked'; endif; ?>>
            <label for="terms">I understand that my name, email and activity on this site are stored to run the service. Passwords are stored only as one-way hashes.</label>
        </div>
        <?php $__errorArgs = ['terms'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="error"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        <div class="form-actions"><button class="btn btn-primary" type="submit">Create account</button></div>
    </form>
    <p class="mt-2">Already have an account? <a href="<?php echo e(route('login')); ?>">Sign in</a>.</p>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/auth/register.blade.php ENDPATH**/ ?>