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
        <p class="muted mt-1">No account is needed to share feedback. An Owner/Admin reviews every submission before it appears on the site.</p>
        <?php if(session('status')): ?>
            <p class="flash mt-2" role="status"><?php echo e(session('status')); ?></p>
        <?php endif; ?>
        <form class="form-card mt-2" method="post" action="<?php echo e(route('testimonials.store')); ?>" novalidate>
            <?php echo csrf_field(); ?>
            <?php echo $__env->make('partials.field', ['name' => 'author_name', 'label' => 'Name', 'value' => old('author_name', auth()->user()?->name), 'required' => true, 'max' => 100], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php echo $__env->make('partials.field', ['name' => 'author_email', 'label' => 'Email', 'type' => 'email', 'value' => old('author_email', auth()->user()?->email), 'required' => true, 'max' => 150, 'hint' => 'Used only for Owner review; never shown publicly.'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php echo $__env->make('partials.field', ['name' => 'author_role', 'label' => 'Role / Title (optional)', 'hint' => 'For example: Visitor, farm staff, student, grower.', 'max' => 60], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <div class="field">
                <label for="quote">Experience</label>
                <textarea id="quote" name="quote" rows="4" minlength="10" maxlength="500" required <?php $__errorArgs = ['quote'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> aria-invalid="true" <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>><?php echo e(old('quote')); ?></textarea>
                <?php $__errorArgs = ['quote'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="error"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
            <div class="form-actions"><button class="btn btn-primary" type="submit">Send for review</button></div>
        </form>
    </section>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/public/testimonials.blade.php ENDPATH**/ ?>