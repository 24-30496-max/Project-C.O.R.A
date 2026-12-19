<?php if(session('status')): ?>
    <div class="flash flash-ok" role="status" data-flash>
        <span><?php echo e(session('status')); ?></span>
        <button type="button" class="flash-close" data-flash-close aria-label="Dismiss notification">&times;</button>
    </div>
<?php endif; ?>
<?php if(session('error')): ?>
    <div class="flash flash-error" role="alert" data-flash>
        <span><?php echo e(session('error')); ?></span>
        <button type="button" class="flash-close" data-flash-close aria-label="Dismiss notification">&times;</button>
    </div>
<?php endif; ?>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/partials/flash.blade.php ENDPATH**/ ?>