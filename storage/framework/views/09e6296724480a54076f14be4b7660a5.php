<!DOCTYPE html>
<html lang="<?php echo e(str_replace('_', '-', app()->getLocale())); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $__env->yieldContent('title', 'Project C.O.R.A.'); ?> | Project C.O.R.A.</title>
    <meta name="description" content="<?php echo $__env->yieldContent('description', 'Project C.O.R.A. (Crop Observation & Responsive Automation) watches a lettuce greenhouse around the clock and reacts when conditions drift, supporting SDG 2 Zero Hunger.'); ?>">
    <meta name="theme-color" content="#f6f5f1">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <?php if(request()->attributes->get('view_token')): ?><meta name="view-token" content="<?php echo e(request()->attributes->get('view_token')); ?>"><?php endif; ?>
    <link rel="icon" href="<?php echo e(asset('img/logo.svg')); ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500..800&family=Instrument+Sans:wght@400..700&family=JetBrains+Mono:wght@500;600&display=swap">
    <link rel="stylesheet" href="<?php echo e(asset('css/app.css')); ?>?v=<?php echo e(filemtime(public_path('css/app.css'))); ?>">
    <script src="<?php echo e(asset('js/app.js')); ?>" defer></script>
    <?php echo $__env->yieldPushContent('head'); ?>
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<header class="site-header">
    <div class="container">
        <a class="brand" href="<?php echo e(route('home')); ?>" aria-label="Project C.O.R.A. home">
            <?php echo $__env->make('partials.logo', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <span class="brand-text">Project C.O.R.A.<span class="brand-sub">Crop Observation &amp; Responsive Automation</span></span>
        </a>
        <button class="btn btn-sm nav-toggle" type="button" data-nav-toggle aria-expanded="false" aria-controls="site-nav">
            <svg class="nav-toggle-icon" viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M3 6h14M3 10h14M3 14h14"/></svg>
            Menu
        </button>
        <nav class="site-nav" id="site-nav" aria-label="Main">
            <a href="<?php echo e(route('home')); ?>" <?php if(request()->routeIs('home')): ?> aria-current="page" <?php endif; ?>>Home</a>
            <a href="<?php echo e(route('articles.index')); ?>" <?php if(request()->routeIs('articles.*')): ?> aria-current="page" <?php endif; ?>>Articles</a>
            <a href="<?php echo e(route('how')); ?>" <?php if(request()->routeIs('how', 'about', 'features', 'versions', 'screenshots')): ?> aria-current="page" <?php endif; ?>>How it works</a>
            <a href="<?php echo e(route('faq')); ?>" <?php if(request()->routeIs('faq')): ?> aria-current="page" <?php endif; ?>>FAQ</a>
            <a href="<?php echo e(route('testimonials')); ?>" <?php if(request()->routeIs('testimonials')): ?> aria-current="page" <?php endif; ?>>Testimonials</a>
            <a href="<?php echo e(route('contact')); ?>" <?php if(request()->routeIs('contact')): ?> aria-current="page" <?php endif; ?>>Contact</a>
            <span class="nav-sep" aria-hidden="true"></span>
            <?php if(auth()->guard()->check()): ?>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('use-dashboard')): ?>
                    <a href="<?php echo e(route('dashboard')); ?>">Dashboard</a>
                <?php endif; ?>
                <a href="<?php echo e(route('profile')); ?>" <?php if(request()->routeIs('profile')): ?> aria-current="page" <?php endif; ?>><?php echo e(\Illuminate\Support\Str::limit(auth()->user()->name, 16)); ?></a>
                <form method="post" action="<?php echo e(route('logout')); ?>"><?php echo csrf_field(); ?> <button class="link" type="submit">Sign out</button></form>
            <?php else: ?>
                <a href="<?php echo e(route('login')); ?>" <?php if(request()->routeIs('login')): ?> aria-current="page" <?php endif; ?>>Sign in</a>
                <a class="btn btn-primary btn-sm" href="<?php echo e(route('register')); ?>">Create account</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main id="main">
    <?php if (! empty(trim($__env->yieldContent('bare')))): ?>
        <?php echo $__env->yieldContent('bare'); ?>
    <?php else: ?>
        <div class="container"><?php echo $__env->make('partials.flash', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
        <?php echo $__env->yieldContent('content'); ?>
    <?php endif; ?>
</main>

<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <p class="brand brand-light"><?php echo $__env->make('partials.logo', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?> Project C.O.R.A.</p>
                <p class="mt-2 maxw-s">Crop Observation &amp; Responsive Automation: <?php echo e(config('greenhouse.system_title')); ?>.</p>
                <p class="mt-1 maxw-s"><?php echo e(config('greenhouse.tagline')); ?> Built for SDG 2, Zero Hunger.</p>
                <p class="mt-1 maxw-s">Client: <?php echo e(config('greenhouse.client')); ?>, <?php echo e(config('greenhouse.farm')); ?>, <?php echo e(config('greenhouse.farm_location')); ?>.</p>
            </div>
            <div>
                <h2>Learn</h2>
                <ul>
                    <li><a href="<?php echo e(route('articles.index')); ?>">Articles</a></li>
                    <li><a href="<?php echo e(route('faq')); ?>">FAQ</a></li>
                    <li><a href="<?php echo e(route('testimonials')); ?>">Testimonials</a></li>
                </ul>
            </div>
            <div>
                <h2>The system</h2>
                <ul>
                    <li><a href="<?php echo e(route('about')); ?>">About</a></li>
                    <li><a href="<?php echo e(route('how')); ?>">How it works</a></li>
                    <li><a href="<?php echo e(route('features')); ?>">Features</a></li>
                    <li><a href="<?php echo e(route('versions')); ?>">Version notes</a></li>
                    <li><a href="<?php echo e(route('screenshots')); ?>">Screenshots</a></li>
                </ul>
            </div>
            <div>
                <h2>Get in touch</h2>
                <ul>
                    <li><a href="<?php echo e(route('contact')); ?>">Contact form</a></li>
                    <li><a href="<?php echo e(route('register')); ?>">Create account</a></li>
                    <li><a href="<?php echo e(route('login')); ?>">Sign in</a></li>
                </ul>
            </div>
        </div>
        <p class="footer-note"><?php echo e(collect(config('greenhouse.courses'))->pluck('code')->implode(' · ')); ?> · <?php echo e(config('greenhouse.institution')); ?> · <?php echo e(config('greenhouse.section')); ?> · Group <?php echo e(config('greenhouse.group_number')); ?></p>
    </div>
</footer>
</body>
</html>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/layouts/site.blade.php ENDPATH**/ ?>