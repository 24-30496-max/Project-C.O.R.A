
<div class="showcase-slot-card">
    <?php if(file_exists(public_path('images/showcase/system-integration.jpg'))): ?>
        <figure class="showcase-figure">
            <img src="<?php echo e(asset('images/showcase/system-integration.jpg')); ?>"
                 alt="13-Path Web-to-IoT System Integration & Data Flow Diagram"
                 loading="lazy">
            <figcaption>Figure 5: Web-to-IoT System Integration &amp; Data Flow Diagram (13 Paths)</figcaption>
        </figure>
    <?php else: ?>
        <div class="showcase-placeholder">
            <p class="showcase-placeholder-title">System integration slot</p>
            <span class="showcase-placeholder-pill">system-integration.jpg</span>
            <p class="showcase-placeholder-path">public/images/showcase/system-integration.jpg</p>
        </div>
    <?php endif; ?>
</div><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/partials/showcase/integration-flow.blade.php ENDPATH**/ ?>