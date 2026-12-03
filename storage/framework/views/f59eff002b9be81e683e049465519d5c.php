<?php $__env->startSection('title', 'Version notes'); ?>
<?php $__env->startSection('description', 'What changed in each version of the Project C.O.R.A. website.'); ?>

<?php $__env->startSection('content'); ?>
<div class="container section">
    <div class="page-head">
        <h1>Version notes</h1>
        <p class="lede">A short history of the website, newest first.</p>
    </div>
    <div class="stack maxw-m">
        <article class="card">
            <h2>Planned: version 0.2</h2>
            <ul class="mt-2">
                <li>Optional multi-factor sign-in.</li>
            </ul>
        </article>
        <article class="card">
            <h2>Version 0.1 <span class="muted small">November 2026</span></h2>
            <p class="mt-1">First complete build.</p>
            <ul class="mt-2">
                <li>Public site: articles, FAQ, contact form, testimonials, documentation.</li>
                <li>Accounts with email verification, roles and owner approval.</li>
                <li>Dashboard: live readings, history, alerts, equipment override, emergency stop, target ranges.</li>
                <li>Device API for the ESP32-S3, and a demo simulator.</li>
                <li>SMS alerts for new alerts through Semaphore, sent to the Farm Owner only, capped at an Owner-adjustable number of repeats (default 5) with a gap between repeats, and a message log.</li>
                <li>Admin-adjustable Time of ON for the pump (up to 120 seconds by default) and misting, and an alert repeat limit, on the target ranges page.</li>
                <li>Owner tools: analytics, audit trail, error log, content management.</li>
            </ul>
        </article>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/public/docs/version-notes.blade.php ENDPATH**/ ?>