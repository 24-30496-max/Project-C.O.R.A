<?php $__env->startSection('title', 'Contact'); ?>
<?php $__env->startSection('description', 'Send the Project C.O.R.A. team a question, feedback or a problem report.'); ?>

<?php $__env->startSection('content'); ?>
<div class="container section grid grid-2">
    <div>
        <div class="page-head">
            <h1>Contact the team</h1>
            <p class="lede">Ask a question, share feedback or report a problem. We read every message and reply by email.</p>
        </div>
        <p class="muted maxw-s">This is a student project, so there is no public phone number or street address. The form is the best way to reach us.</p>
        <p class="mt-2 maxw-s">Looking for quick answers? Try the <a href="<?php echo e(route('faq')); ?>">FAQ</a> first.</p>
    </div>
    <form class="form-card" method="post" action="<?php echo e(route('contact.store')); ?>" novalidate>
        <?php echo csrf_field(); ?>
        <?php echo $__env->make('partials.field', ['name' => 'name', 'label' => 'Your name', 'value' => old('name', auth()->user()?->name), 'auto' => 'name', 'required' => true, 'max' => 120], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php echo $__env->make('partials.field', ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'value' => old('email', auth()->user()?->email), 'auto' => 'email', 'required' => true, 'max' => 255, 'hint' => 'Only used to reply to you.'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <div class="field">
            <label for="type">What is this about?</label>
            <select id="type" name="type">
                <?php $__currentLoopData = $types; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($value); ?>" <?php if(old('type', 'question') === $value): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <?php $__errorArgs = ['type'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="error"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
        <?php echo $__env->make('partials.field', ['name' => 'subject', 'label' => 'Subject', 'required' => true, 'max' => 160], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <div class="field">
            <label for="message">Message</label>
            <textarea id="message" name="message" rows="6" maxlength="3000" required <?php $__errorArgs = ['message'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> aria-invalid="true" aria-describedby="message-err" <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>><?php echo e(old('message')); ?></textarea>
            <?php $__errorArgs = ['message'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="error" id="message-err"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
        <div class="hp" aria-hidden="true">
            <label for="website">Leave this field empty</label>
            <input id="website" type="text" name="website" tabindex="-1" autocomplete="off">
        </div>
        <div class="form-actions"><button class="btn btn-primary" type="submit">Send message</button></div>
    </form>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/public/contact.blade.php ENDPATH**/ ?>