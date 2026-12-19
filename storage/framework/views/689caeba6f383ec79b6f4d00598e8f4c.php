
<?php
    $rel = trim(config('greenhouse.showcase_dir', 'images/showcase'), '/').'/'.$file;
    $present = file_exists(public_path($rel));
?>
<?php if($present): ?>
    <img class="cx-img" src="<?php echo e(asset($rel)); ?>" alt="<?php echo e($alt); ?>" loading="lazy">
<?php else: ?>
    <div class="cx-slot" role="img" aria-label="Image placeholder for <?php echo e($file); ?>">
        <span class="cx-slot-label"><?php echo e($label ?? 'Image slot'); ?></span>
        <code class="cx-slot-file"><?php echo e($file); ?></code>
        <span class="cx-slot-path">public/<?php echo e($rel); ?></span>
    </div>
<?php endif; ?>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/partials/home/slot.blade.php ENDPATH**/ ?>