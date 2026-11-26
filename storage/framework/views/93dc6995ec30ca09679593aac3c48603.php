
<?php ($id = 'f-'.str_replace(['.', '[', ']'], '-', $name)); ?>
<div class="field">
    <label for="<?php echo e($id); ?>"><?php echo e($label); ?></label>
    <input id="<?php echo e($id); ?>" name="<?php echo e($name); ?>" type="<?php echo e($type ?? 'text'); ?>" value="<?php echo e(($type ?? 'text') === 'password' ? '' : ($value ?? old($name))); ?>"
           <?php if(!empty($auto)): ?> autocomplete="<?php echo e($auto); ?>" <?php endif; ?>
           <?php if(!empty($required)): ?> required <?php endif; ?>
           <?php if(!empty($max)): ?> maxlength="<?php echo e($max); ?>" <?php endif; ?>
           <?php if($errors->has($name)): ?> aria-invalid="true" aria-describedby="<?php echo e($id); ?>-err" <?php elseif(!empty($hint)): ?> aria-describedby="<?php echo e($id); ?>-hint" <?php endif; ?>>
    <?php if(!empty($hint) && !$errors->has($name)): ?><p class="hint" id="<?php echo e($id); ?>-hint"><?php echo e($hint); ?></p><?php endif; ?>
    <?php $__errorArgs = [$name];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="error" id="<?php echo e($id); ?>-err"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
</div>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/partials/field.blade.php ENDPATH**/ ?>