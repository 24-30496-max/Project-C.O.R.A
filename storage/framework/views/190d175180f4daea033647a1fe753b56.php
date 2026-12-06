<?php $__env->startSection('title', 'Features'); ?>
<?php $__env->startSection('description', 'Everything the Project C.O.R.A. website and smart greenhouse can do today, and what is still planned.'); ?>

<?php
    $groups = [
        'Monitor' => [
            ['Live readings', 'Temperature, humidity, soil moisture, light, water level and air quality, updated every few seconds.', 'ready'],
            ['History charts', 'Six hours, 24 hours or seven days for each sensor, with the target range shaded and a CSV export.', 'ready'],
            ['Alerts', 'The same warnings as the greenhouse LCD, opened and closed automatically, with acknowledge.', 'ready'],
            ['SMS alerts', 'The Farm Owner gets a text message through Semaphore for a new alert, repeated no more than the Owner-set limit (default 5). Staff see alerts on the dashboard only. A message log shows what was sent.', 'ready'],
        ],
        'Control' => [
            ['Equipment override', 'Switch the water pump, ventilation fans, misting humidifier, grow lights and retractable mesh cover from the dashboard. The pump is blocked when the tank is low.', 'ready'],
            ['Emergency stop', 'Any approved staff member can stop everything. Only an Owner/Admin can unlock.', 'ready'],
            ['Target ranges', 'Owners set the ranges that trigger warnings, the Time of ON for pump and misting (pump up to 120 seconds by default) and the SMS repeat limit, and see which ranges are still uncalibrated.', 'ready'],
        ],
        'Community' => [
            ['Articles', 'Guides on SDG 2, greenhouse farming and sensors, with search, topics, comments, likes and sharing.', 'ready'],
            ['Contact form, FAQ, testimonials', 'Ask questions, send feedback and share experiences. Testimonials are reviewed before they appear.', 'ready'],
            ['Personal touches', 'Chart range and temperature unit preferences, and article suggestions from your reading history.', 'ready'],
        ],
        'Accounts and security' => [
            ['Accounts and roles', 'Registration, sign-in, email verification, password reset, profile, and Owner/Admin and Farm Staff roles with approval.', 'ready'],
            ['Protection', 'Hashed passwords, form protection against cross-site request forgery, input validation, rate limits and security headers.', 'ready'],
            ['Multi-factor sign-in', 'An optional second step at sign-in.', 'planned'],
        ],
        'Owner tools' => [
            ['Analytics', 'Page views, visitors, time on page, top pages, devices and article performance.', 'ready'],
            ['Audit trail and error log', 'Who did what, and what went wrong, kept for review.', 'ready'],
            ['Content management', 'Write articles, edit the FAQ, review testimonials and read contact messages.', 'ready'],
        ],
    ];
?>

<?php $__env->startSection('content'); ?>
<div class="container section">
    <div class="page-head">
        <h1>Features</h1>
        <p class="lede">What works today, and what is planned next.</p>
    </div>
    <?php $__currentLoopData = $groups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $name => $items): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <section class="mb-2">
            <h2 class="mt-3"><?php echo e($name); ?></h2>
            <div class="grid grid-3 mt-2">
                <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$title, $text, $state]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="card">
                        <h3><?php echo e($title); ?> <?php if($state === 'planned'): ?><span class="chip chip-warn">Planned</span><?php endif; ?></h3>
                        <p class="muted mt-1"><?php echo e($text); ?></p>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </section>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/public/docs/features.blade.php ENDPATH**/ ?>