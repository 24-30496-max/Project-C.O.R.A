
<div class="showcase-slot-card">
    <?php if(file_exists(public_path('images/showcase/system-architecture.jpg'))): ?>
        <figure class="showcase-figure">
            <img src="<?php echo e(asset('images/showcase/system-architecture.jpg')); ?>"
                 alt="4-Tier System Architecture Diagram (Presentation, Application, Data, and Field Tiers)"
                 loading="lazy">
            <figcaption>4-Tier System Architecture Diagram (Presentation, Application, Data &amp; Field Tiers)</figcaption>
        </figure>
    <?php else: ?>
        <div class="showcase-placeholder">
            <p class="showcase-placeholder-title">System architecture slot</p>
            <span class="showcase-placeholder-pill">system-architecture.jpg</span>
            <p class="showcase-placeholder-path">public/images/showcase/system-architecture.jpg</p>
        </div>
    <?php endif; ?>
</div><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/partials/showcase/four-tier.blade.php ENDPATH**/ ?>