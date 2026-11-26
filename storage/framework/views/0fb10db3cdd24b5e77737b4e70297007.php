<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?php echo $__env->yieldContent('title'); ?> | Project C.O.R.A.</title>
    <link rel="icon" href="<?php echo e(asset('img/logo.svg')); ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500..800&family=Instrument+Sans:wght@400..700&family=JetBrains+Mono:wght@500;600&display=swap">
    <link rel="stylesheet" href="<?php echo e(asset('css/app.css')); ?>?v=<?php echo e(filemtime(public_path('css/app.css'))); ?>">
</head>
<body>
<header class="site-header">
    <div class="container">
        <a class="brand" href="<?php echo e(url('/')); ?>" aria-label="Project C.O.R.A. home">
            <?php echo $__env->make('partials.logo', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <span class="brand-text">Project C.O.R.A.<span class="brand-sub">Crop Observation &amp; Responsive Automation</span></span>
        </a>
    </div>
</header>
<main class="narrow error-page" id="main">
    <h1><?php echo $__env->yieldContent('heading'); ?></h1>
    <p class="lede mt-2"><?php echo $__env->yieldContent('message'); ?></p>
    <div class="form-actions">
        <a class="btn btn-primary" href="<?php echo e(url('/')); ?>">Go to the home page</a>
        <?php echo $__env->yieldContent('extra'); ?>
    </div>
</main>
</body>
</html>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/errors/layout.blade.php ENDPATH**/ ?>