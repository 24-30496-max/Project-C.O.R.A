<?php if(session('status')): ?>
    <div class="flash flash-ok" role="status"><?php echo e(session('status')); ?></div>
<?php endif; ?>
<?php if(session('error')): ?>
    <div class="flash flash-error" role="alert"><?php echo e(session('error')); ?></div>
<?php endif; ?>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/partials/flash.blade.php ENDPATH**/ ?>