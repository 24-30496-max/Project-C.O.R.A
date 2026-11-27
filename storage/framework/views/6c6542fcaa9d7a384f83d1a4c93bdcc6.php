<?php $__env->startSection('title', 'Testimonials'); ?>
<?php $__env->startSection('description', 'What people who use the smart greenhouse say about it.'); ?>

<?php $__env->startSection('content'); ?>
<div class="container section">
    <div class="page-head">
        <h1>Testimonials</h1>
        <p class="lede">Words from people who have used the greenhouse. Every quote is published with the speaker's permission. Cards marked "Sample" are placeholders, not real people.</p>
    </div>

    <div class="grid grid-2">
        <?php $__empty_1 = true; $__currentLoopData = $testimonials; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <?php echo $__env->make('public.testimonial-card', ['t' => $t], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <p class="empty">No testimonials have been published yet.</p>
        <?php endif; ?>
    </div>

    <section class="mt-4 maxw-m" aria-labelledby="share-h">
        <h2 id="share-h">Share your experience</h2>
        <?php if(auth()->guard()->check()): ?>
            <?php if(auth()->user()->hasVerifiedEmail()): ?>
                <form class="form-card mt-2" method="post" action="<?php echo e(route('testimonials.store')); ?>" novalidate>
                    <?php echo csrf_field(); ?>
                    <?php echo $__env->make('partials.field', ['name' => 'name', 'label' => 'Name to show', 'value' => old('name', auth()->user()->name), 'required' => true, 'max' => 120], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                    <?php echo $__env->make('partials.field', ['name' => 'role_title', 'label' => 'Your role (optional)', 'hint' => 'For example: farm staff, student, grower.', 'max' => 120], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                    <div class="field">
                        <label for="body">Your words</label>
                        <textarea id="body" name="body" rows="4" minlength="20" maxlength="600" required <?php $__errorArgs = ['body'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> aria-invalid="true" <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>><?php echo e(old('body')); ?></textarea>
                        <?php $__errorArgs = ['body'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="error"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>
                    <div class="check mt-2">
                        <input id="consent" type="checkbox" name="consent_given" value="1" <?php if(old('consent_given')): echo 'checked'; endif; ?>>
                        <label for="consent">I agree to have these words and the name above shown on this website.</label>
                    </div>
                    <?php $__errorArgs = ['consent_given'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="error"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    <div class="form-actions"><button class="btn btn-primary" type="submit">Send for review</button></div>
                </form>
            <?php else: ?>
                <p class="flash mt-2"><a href="<?php echo e(route('verification.notice')); ?>">Verify your email address</a> to send a testimonial.</p>
            <?php endif; ?>
        <?php else: ?>
            <p class="flash mt-2"><a href="<?php echo e(route('login')); ?>">Sign in</a> or <a href="<?php echo e(route('register')); ?>">create an account</a> to send a testimonial. An Owner/Admin reviews each one before it appears.</p>
        <?php endif; ?>
    </section>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/public/testimonials.blade.php ENDPATH**/ ?>