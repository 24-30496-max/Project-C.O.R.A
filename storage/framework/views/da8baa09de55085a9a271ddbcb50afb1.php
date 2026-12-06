<?php $__env->startSection('title', $article->exists ? 'Edit article' : 'Write an article'); ?>

<?php $__env->startSection('content'); ?>
<div class="page-head">
    <h1><?php echo e($article->exists ? 'Edit article' : 'Write an article'); ?></h1>
    <p>Use Markdown for the body: <code>## Heading</code>, <code>**bold**</code>, <code>- list item</code>, <code>[link text](https://example.org)</code>. Raw HTML is removed for safety.</p>
</div>
<form class="form-card maxw-m" method="post" action="<?php echo e($article->exists ? route('admin.articles.update', $article) : route('admin.articles.store')); ?>" enctype="multipart/form-data" novalidate>
    <?php echo csrf_field(); ?>
    <?php if($article->exists): ?> <?php echo method_field('PUT'); ?> <?php endif; ?>
    <?php echo $__env->make('partials.field', ['name' => 'title', 'label' => 'Title', 'value' => old('title', $article->title), 'required' => true, 'max' => 200], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php echo $__env->make('partials.field', ['name' => 'category', 'label' => 'Topic', 'value' => old('category', $article->category), 'required' => true, 'max' => 40, 'hint' => 'For example: SDG 2, Greenhouse farming, Irrigation, Sensors.'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <div class="field">
        <label for="summary">Summary</label>
        <textarea id="summary" name="summary" rows="2" maxlength="300" required <?php $__errorArgs = ['summary'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> aria-invalid="true" <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>><?php echo e(old('summary', $article->summary)); ?></textarea>
        <?php $__errorArgs = ['summary'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="error"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>
    <div class="field">
        <label for="body">Body</label>
        <textarea id="body" name="body" rows="16" required <?php $__errorArgs = ['body'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> aria-invalid="true" <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>><?php echo e(old('body', $article->body)); ?></textarea>
        <?php $__errorArgs = ['body'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="error"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>
    <?php echo $__env->make('partials.field', ['name' => 'reading_minutes', 'label' => 'Reading time (minutes)', 'type' => 'number', 'value' => old('reading_minutes', $article->reading_minutes), 'required' => true], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <div class="field mt-2">
        <label for="cover_image">Cover photo</label>
        <input id="cover_image" type="file" name="cover_image" accept="image/jpeg,image/png,image/webp" <?php $__errorArgs = ['cover_image'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> aria-invalid="true" <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>>
        <p class="hint">JPG, PNG, or WebP up to 5 MB. Uploading a new image replaces the current cover.</p>
        <?php $__errorArgs = ['cover_image'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="error"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>
    <div class="field">
        <label for="cover_image_alt">Cover photo description</label>
        <input id="cover_image_alt" type="text" name="cover_image_alt" maxlength="255" value="<?php echo e(old('cover_image_alt', $article->cover_image_alt)); ?>" placeholder="Describe the photo for screen-reader users">
        <?php $__errorArgs = ['cover_image_alt'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="error"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>
    <?php if($article->cover_image_path): ?>
        <img class="article-figure" src="<?php echo e(asset('storage/'.$article->cover_image_path)); ?>" alt="<?php echo e($article->cover_image_alt); ?>" width="720" loading="lazy">
    <?php endif; ?>
    <input type="hidden" name="is_published" value="0">
    <div class="check mt-2"><input id="pub" type="checkbox" name="is_published" value="1" <?php if(old('is_published', $article->is_published)): echo 'checked'; endif; ?>><label for="pub">Published (visible on the public site)</label></div>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Save article</button><a href="<?php echo e(route('admin.articles.index')); ?>">Cancel</a></div>
</form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/admin/articles/form.blade.php ENDPATH**/ ?>