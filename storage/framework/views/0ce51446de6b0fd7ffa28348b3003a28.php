<?php
    $objectives = [
        [
            'index' => '01',
            'badge' => 'Every 20s',
            'title' => 'Real-Time Environmental Sensing',
            'copy' => 'Built on an ESP32-S3 controller with five sensor modules measuring six greenhouse parameters—air temperature, humidity, soil moisture, light, water tank level, and air quality—reporting every 20 seconds.',
        ],
        [
            'index' => '02',
            'badge' => 'Fail-Safe Rules',
            'title' => 'Autonomous Offline Resilience',
            'copy' => 'Executes local threshold rules that automatically correct out-of-range conditions and keep greenhouse equipment running even when the server is unreachable.',
        ],
        [
            'index' => '03',
            'badge' => '15s Sync',
            'title' => 'Role-Based Web Console',
            'copy' => 'Provides a secure Owner and Farm Staff dashboard with live telemetry, historical trends, customizable target ranges, and remote equipment overrides within 15 seconds.',
        ],
        [
            'index' => '04',
            'badge' => '< 1 Min · 5× Cap',
            'title' => 'Rapid SMS Escalation',
            'copy' => 'Dispatches automated SMS alerts to the Farm Owner within one minute for out-of-range readings or a silent controller, capped at five repeats per issue by default with Admin-adjustable limits.',
        ],
    ];
?>

<section id="objectives" class="section cx-section objectives-section" aria-labelledby="objectives-h">
    <div class="container">
        <div class="objectives-head">
            <p class="objectives-eyebrow">PROJECT OBJECTIVES</p>
            <h2 id="objectives-h">Engineered for autonomous lettuce cultivation</h2>
        </div>

        <div class="objectives-banner">
            <span class="objectives-sdg-pill">UN SDG 2 · Zero Hunger</span>
            <p class="objectives-general">Design and deploy an IoT-based smart greenhouse monitoring and control system for lettuce farming that automates climate and irrigation management, enables real-time remote web oversight, and supports SDG 2.</p>
        </div>

        <div class="objectives-grid">
            <?php $__currentLoopData = $objectives; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $obj): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <article class="objectives-card">
                    <div class="objectives-card-top">
                        <span class="objectives-index"><?php echo e($obj['index']); ?></span>
                        <span class="objectives-metric"><?php echo e($obj['badge']); ?></span>
                    </div>
                    <h3><?php echo e($obj['title']); ?></h3>
                    <p><?php echo e($obj['copy']); ?></p>
                </article>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>
</section>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/partials/home/objectives.blade.php ENDPATH**/ ?>