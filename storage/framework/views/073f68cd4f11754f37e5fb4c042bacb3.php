<?php $__env->startSection('title', 'Testimonials'); ?>

<?php $__env->startSection('content'); ?>
<div class="page-head">
    <h1>Testimonials</h1>
    <p>Only publish real words from real people who agreed to share them. Cards marked "Sample" are placeholders and are labelled as such on the public site.</p>
</div>

<div class="stack maxw-m">
<?php $__empty_1 = true; $__currentLoopData = $testimonials; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
    <article class="card">
        <p class="cluster">
            <strong><?php echo e($t->user_id === null ? ($t->author_name ?: $t->name) : $t->name); ?></strong>
            <?php if($t->user_id === null && $t->author_email): ?><span class="muted small">(<?php echo e($t->author_email); ?>)</span><?php endif; ?>
            <?php if($t->author_role ?: $t->role_title): ?><span class="muted"><?php echo e($t->author_role ?: $t->role_title); ?></span><?php endif; ?>
            <span class="chip <?php if($t->status === 'pending'): ?> chip-warn <?php elseif($t->status === 'rejected'): ?> chip-bad <?php else: ?> chip-ok <?php endif; ?>"><?php echo e(ucfirst($t->status)); ?></span>
            <?php if($t->is_sample): ?><span class="chip chip-sample">Sample</span><?php endif; ?>
            <?php if(! $t->is_sample): ?><span class="chip <?php if($t->consent_given): ?> chip-ok <?php else: ?> chip-bad <?php endif; ?>"><?php echo e($t->consent_given ? 'Permission given' : 'No permission recorded'); ?></span><?php endif; ?>
        </p>
        <p class="mt-1"><?php echo e($t->body); ?></p>
        <div class="cluster mt-2">
            <?php if($t->status !== 'approved'): ?>
                <form method="post" action="<?php echo e(route('admin.testimonials.update', $t)); ?>"><?php echo csrf_field(); ?> <?php echo method_field('PATCH'); ?><input type="hidden" name="status" value="approved"><button class="btn btn-sm btn-primary" type="submit">Approve</button></form>
            <?php endif; ?>
            <?php if($t->status !== 'rejected'): ?>
                <form method="post" action="<?php echo e(route('admin.testimonials.update', $t)); ?>"><?php echo csrf_field(); ?> <?php echo method_field('PATCH'); ?><input type="hidden" name="status" value="rejected"><button class="btn btn-sm" type="submit">Reject</button></form>
            <?php endif; ?>
            <form method="post" action="<?php echo e(route('admin.testimonials.destroy', $t)); ?>" data-confirm="Delete this testimonial?"><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?><button class="btn btn-sm btn-danger" type="submit">Delete</button></form>
        </div>
    </article>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
    <p class="empty">No testimonials yet.</p>
<?php endif; ?>
</div>

<form class="form-card maxw-m mt-4" method="post" action="<?php echo e(route('admin.testimonials.store')); ?>" novalidate>
    <?php echo csrf_field(); ?>
    <h2>Add a real testimonial</h2>
    <p class="muted mt-1">For example, a quote you collected in person. Do not write quotes on someone's behalf.</p>
    <div class="mt-2">
        <?php echo $__env->make('partials.field', ['name' => 'name', 'label' => 'Name', 'required' => true, 'max' => 120], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php echo $__env->make('partials.field', ['name' => 'role_title', 'label' => 'Role (optional)', 'max' => 120], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <div class="field">
            <label for="t-body">Their words</label>
            <textarea id="t-body" name="body" rows="4" required minlength="20" maxlength="600" <?php $__errorArgs = ['body'];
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
        <div class="check mt-2"><input id="t-consent" type="checkbox" name="consent_given" value="1"><label for="t-consent">This person gave permission to publish their words and name.</label></div>
        <?php $__errorArgs = ['consent_given'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="error"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Publish testimonial</button></div>
</form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/admin/testimonials.blade.php ENDPATH**/ ?>