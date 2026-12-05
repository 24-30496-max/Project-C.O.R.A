<section class="section cx-section" id="client-profile">
    <div class="container">
        <div class="section-head"><h2>Client profile and beneficiary spotlight</h2></div>
        <div class="cx-spot">
            <div class="cx-spot-feature">
                <div class="cx-portrait-wrap" data-tilt>
                    <div class="cx-portrait">
                        <?php echo $__env->make('partials.home.slot', [
                            'file' => config('greenhouse.showcase.client-nora.file'),
                            'alt'  => config('greenhouse.showcase.client-nora.alt'),
                            'slot' => 'Portrait slot'
                        ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                    </div>
                    <?php if(file_exists(public_path('images/showcase/client-nora-transparent.png'))): ?>
                        <img class="cx-portrait-popout"
                             src="<?php echo e(asset('images/showcase/client-nora-transparent.png')); ?>"
                             alt=""
                             aria-hidden="true">
                    <?php endif; ?>
                </div>
                <p class="cx-badge">
                    <svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true">
                        <circle cx="10" cy="10" r="9" fill="#2e7b4e"/>
                        <path d="M6 10.5l2.5 2.5L14 7.5" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    Project Beneficiary &amp; Farm Owner
                </p>
                <h3><?php echo e(config('greenhouse.client')); ?></h3>
                <p class="muted"><?php echo e(config('greenhouse.farm')); ?></p>
            </div>
            <div class="card cx-spot-details">
                <h3>Client and farm details</h3>
                <dl class="kv mt-2">
                    <dt>Client / Farm Owners</dt><dd><?php echo e(config('greenhouse.client_full')); ?></dd>
                    <dt>Organization</dt><dd><?php echo e(config('greenhouse.farm')); ?>, a small, family-operated single-greenhouse farm</dd>
                    <dt>Location</dt><dd><?php echo e(config('greenhouse.farm_location')); ?></dd>
                    <dt>Crops and setup</dt><dd>Lettuce (<em>Lactuca sativa</em>) and basil grown in individual cups filled with coconut coir/peat, powered by a grid-connected electrical supply, with a timer-based water tank, pump and hose loop and an overhead retractable shade mesh.</dd>
                    <dt>Goal</dt><dd>Produce healthy, consistent lettuce and basil for household consumption and local community supply, while replacing exhausting manual checks with automated monitoring and Owner-only SMS alerts.</dd>
                </dl>
            </div>
        </div>
    </div>
</section><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/partials/home/client-spotlight.blade.php ENDPATH**/ ?>