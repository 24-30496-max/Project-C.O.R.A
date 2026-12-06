
<div class="showcase-slot-card">
    <?php if(file_exists(public_path('images/showcase/ipo-framework.jpg'))): ?>
        <figure class="showcase-figure">
            <img src="<?php echo e(asset('images/showcase/ipo-framework.jpg')); ?>"
                 alt="Input-Process-Output (IPO) Conceptual Framework"
                 loading="lazy">
            <figcaption>Figure 3: Input-Process-Output (IPO) Conceptual Framework</figcaption>
        </figure>
    <?php else: ?>
        <div class="showcase-placeholder">
            <p class="showcase-placeholder-title">IPO framework slot</p>
            <span class="showcase-placeholder-pill">ipo-framework.jpg</span>
            <p class="showcase-placeholder-path">public/images/showcase/ipo-framework.jpg</p>
        </div>
    <?php endif; ?>
</div><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/partials/showcase/integration-paths.blade.php ENDPATH**/ ?>