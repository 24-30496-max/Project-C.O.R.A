<div class="field">
    <label for="q-<?php echo e($suffix); ?>">Question</label>
    <input id="q-<?php echo e($suffix); ?>" type="text" name="question" value="<?php echo e(old('question', $faq->question)); ?>" required maxlength="255">
</div>
<div class="field">
    <label for="a-<?php echo e($suffix); ?>">Answer</label>
    <textarea id="a-<?php echo e($suffix); ?>" name="answer" rows="4" required maxlength="3000"><?php echo e(old('answer', $faq->answer)); ?></textarea>
</div>
<div class="field">
    <label for="o-<?php echo e($suffix); ?>">Order number</label>
    <input id="o-<?php echo e($suffix); ?>" type="number" name="sort_order" value="<?php echo e(old('sort_order', $faq->sort_order)); ?>" required min="0" max="999">
</div>
<input type="hidden" name="is_published" value="0">
<div class="check mt-2"><input id="p-<?php echo e($suffix); ?>" type="checkbox" name="is_published" value="1" <?php if(old('is_published', $faq->is_published)): echo 'checked'; endif; ?>><label for="p-<?php echo e($suffix); ?>">Visible on the public site</label></div>
<?php if($errors->any()): ?><p class="error"><?php echo e($errors->first()); ?></p><?php endif; ?>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/admin/_faq-fields.blade.php ENDPATH**/ ?>