
<?php
    $slot = config('greenhouse.showcase.'.$key);
    $relative = trim(config('greenhouse.showcase_dir', 'images/showcase'), '/').'/'.$slot['file'];
    $present = file_exists(public_path($relative));
?>
<figure class="article-figure">
    <?php if($present): ?>
        <img src="<?php echo e(asset($relative)); ?>" alt="<?php echo e($slot['alt']); ?>" loading="lazy">
    <?php else: ?>
        <div class="empty" role="img" aria-label="Image placeholder for <?php echo e($slot['file']); ?>">
            <p><strong>Image slot</strong> <span class="chip chip-mute">Not added yet</span></p>
            <p class="mt-1"><code>public/<?php echo e($relative); ?></code></p>
            <p class="hint mt-1">Drop the file with this exact name into <code>public/<?php echo e(trim(config('greenhouse.showcase_dir', 'images/showcase'), '/')); ?>/</code> and it appears here.</p>
        </div>
    <?php endif; ?>
    <figcaption class="muted small mt-1"><?php echo e($slot['caption']); ?></figcaption>
</figure>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/partials/showcase/figure.blade.php ENDPATH**/ ?>