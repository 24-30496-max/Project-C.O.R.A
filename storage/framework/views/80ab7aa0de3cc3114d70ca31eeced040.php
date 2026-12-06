<?php $__env->startSection('title', 'Screenshots'); ?>
<?php $__env->startSection('description', 'Screenshots of the Project C.O.R.A. dashboard and public site.'); ?>

<?php $__env->startSection('content'); ?>
<div class="container section">
    <div class="page-head">
        <h1>Screenshots</h1>
        <p class="lede">The dashboard and site as they look in use.</p>
    </div>

    <?php if(count($shots)): ?>
        <div class="grid grid-2">
            <?php $__currentLoopData = $shots; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $shot): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <figure class="article-figure">
                    <img src="<?php echo e($shot['src']); ?>" alt="<?php echo e($shot['alt']); ?>" loading="lazy">
                    <figcaption class="mt-1 muted"><?php echo e($shot['caption']); ?></figcaption>
                </figure>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    <?php else: ?>
        <div class="empty maxw-m">
            <h2>No screenshots added yet</h2>
            <p class="mt-1">Take screenshots of the running site, then save them in <code>public/img/screenshots</code> and describe each one in a <code>manifest.json</code> file in the same folder:</p>
            <pre class="pre mt-2">[
  { "file": "dashboard.png",
    "caption": "Live readings with target ranges",
    "alt": "Dashboard showing six sensor cards and the equipment list" }
]</pre>
            <p class="mt-1">They appear here automatically.</p>
        </div>
    <?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/public/docs/screenshots.blade.php ENDPATH**/ ?>