<!DOCTYPE html>
<html lang="<?php echo e(str_replace('_', '-', app()->getLocale())); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?php echo $__env->yieldContent('title'); ?> | Project C.O.R.A.</title>
    <meta name="theme-color" content="#0a271e">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <meta name="reverb-key" content="<?php echo e(config('broadcasting.connections.reverb.key')); ?>">
    <meta name="reverb-host" content="<?php echo e(config('broadcasting.connections.reverb.options.host')); ?>">
    <meta name="reverb-port" content="<?php echo e(config('broadcasting.connections.reverb.options.port')); ?>">
    <meta name="reverb-scheme" content="<?php echo e(config('broadcasting.connections.reverb.options.scheme')); ?>">
    <?php if(request()->attributes->get('view_token')): ?><meta name="view-token" content="<?php echo e(request()->attributes->get('view_token')); ?>"><?php endif; ?>
    <link rel="icon" href="<?php echo e(asset('img/logo.svg')); ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500..800&family=Instrument+Sans:wght@400..700&family=JetBrains+Mono:wght@500;600&display=swap">
    <link rel="stylesheet" href="<?php echo e(asset('css/app.css')); ?>?v=<?php echo e(filemtime(public_path('css/app.css'))); ?>">
    <script src="<?php echo e(asset('js/vendor/pusher.min.js')); ?>" defer></script>
    <script src="<?php echo e(asset('js/vendor/echo.iife.js')); ?>" defer></script>
    <script src="<?php echo e(asset('js/vendor/echo-init.js')); ?>" defer></script>
    <script src="<?php echo e(asset('js/app.js')); ?>" defer></script>
    <?php echo $__env->yieldPushContent('head'); ?>
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<?php
    $openAlerts = \App\Models\Alert::open()->count();
    $unreadMessages = auth()->user()->isOwner() ? \App\Models\ContactMessage::where('status', 'new')->count() : 0;
    $pendingUsers = auth()->user()->isOwner() ? \App\Models\User::where('is_approved', false)->count() : 0;
    $pendingTestimonials = auth()->user()->isOwner() ? \App\Models\Testimonial::where('status', 'pending')->count() : 0;
    $myTasksCount = !auth()->user()->isOwner() ? \App\Models\Task::where('assigned_to', auth()->id())->where('status', '!=', 'done')->count() : 0;
?>
<div class="app">
    <aside class="sidebar">
        <div class="sidebar-head">
            <a class="brand" href="<?php echo e(route('home')); ?>" aria-label="Project C.O.R.A. home">
                <?php echo $__env->make('partials.logo', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <span class="brand-text">C.O.R.A.<span class="brand-sub">Greenhouse console</span></span>
            </a>
            <button class="btn btn-sm nav-toggle" type="button" data-nav-toggle aria-expanded="false" aria-controls="site-nav">
                <svg class="nav-toggle-icon" viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M3 6h14M3 10h14M3 14h14"/></svg>
                Menu
            </button>
        </div>
        <nav class="sidebar-nav" id="site-nav" aria-label="Dashboard">
            <div class="side-group">
                <h2>Greenhouse Operations</h2>
                <ul class="side-nav">
                    <li><a href="<?php echo e(route('dashboard')); ?>" <?php if(request()->routeIs('dashboard')): ?> aria-current="page" <?php endif; ?>>Live readings</a></li>
                    <li><a href="<?php echo e(route('dashboard.history')); ?>" <?php if(request()->routeIs('dashboard.history')): ?> aria-current="page" <?php endif; ?>>History</a></li>
                    <li><a href="<?php echo e(route('dashboard.alerts')); ?>" <?php if(request()->routeIs('dashboard.alerts')): ?> aria-current="page" <?php endif; ?>>Alerts <span class="badge" id="alert-count" <?php if(! $openAlerts): ?> hidden <?php endif; ?>><?php echo e($openAlerts); ?></span></a></li>
                    <li><a href="<?php echo e(route('dashboard.equipment')); ?>" <?php if(request()->routeIs('dashboard.equipment')): ?> aria-current="page" <?php endif; ?>>Equipment</a></li>
                    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->denies('administer')): ?>
                        <li><a href="<?php echo e(route('dashboard.tasks.index')); ?>" <?php if(request()->routeIs('dashboard.tasks.*')): ?> aria-current="page" <?php endif; ?>>My tasks <?php if($myTasksCount): ?><span class="badge"><?php echo e($myTasksCount); ?></span><?php endif; ?></a></li>
                    <?php endif; ?>
                    <li><a href="<?php echo e(route('dashboard.targets')); ?>" <?php if(request()->routeIs('dashboard.targets')): ?> aria-current="page" <?php endif; ?>>Target ranges <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->denies('administer')): ?><span class="badge badge-view">View Only</span><?php endif; ?></a></li>
                </ul>
            </div>
            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('administer')): ?>
                <div class="side-group">
                    <h2>Owner/Admin</h2>
                    <ul class="side-nav">
                        <li><a href="<?php echo e(route('admin.analytics')); ?>" <?php if(request()->routeIs('admin.analytics')): ?> aria-current="page" <?php endif; ?>>Analytics</a></li>
                        <li><a href="<?php echo e(route('admin.users')); ?>" <?php if(request()->routeIs('admin.users*')): ?> aria-current="page" <?php endif; ?>>Users <?php if($pendingUsers): ?><span class="badge"><?php echo e($pendingUsers); ?></span><?php endif; ?></a></li>
                        <li><a href="<?php echo e(route('admin.tasks.index')); ?>" <?php if(request()->routeIs('admin.tasks.*')): ?> aria-current="page" <?php endif; ?>>Tasks <?php if($openTasks = \App\Models\Task::where('status', '!=', 'done')->count()): ?><span class="badge"><?php echo e($openTasks); ?></span><?php endif; ?></a></li>
                        <li>
                            <details <?php if(request()->routeIs('admin.articles.*', 'admin.faqs', 'admin.testimonials', 'admin.messages*', 'admin.audit', 'admin.sms', 'admin.errors')): ?> open <?php endif; ?>>
                                <summary class="side-nav-toggle">More...</summary>
                                <ul>
                                    <li><a href="<?php echo e(route('admin.articles.index')); ?>" <?php if(request()->routeIs('admin.articles.*')): ?> aria-current="page" <?php endif; ?>>Articles</a></li>
                                    <li><a href="<?php echo e(route('admin.faqs')); ?>" <?php if(request()->routeIs('admin.faqs')): ?> aria-current="page" <?php endif; ?>>FAQ</a></li>
                                    <li><a href="<?php echo e(route('admin.testimonials')); ?>" <?php if(request()->routeIs('admin.testimonials')): ?> aria-current="page" <?php endif; ?>>Testimonials <?php if($pendingTestimonials): ?><span class="badge"><?php echo e($pendingTestimonials); ?></span><?php endif; ?></a></li>
                                    <li><a href="<?php echo e(route('admin.messages')); ?>" <?php if(request()->routeIs('admin.messages*')): ?> aria-current="page" <?php endif; ?>>Messages <?php if($unreadMessages): ?><span class="badge"><?php echo e($unreadMessages); ?></span><?php endif; ?></a></li>
                                    <li><a href="<?php echo e(route('admin.audit')); ?>" <?php if(request()->routeIs('admin.audit')): ?> aria-current="page" <?php endif; ?>>Audit trail</a></li>
                                    <li><a href="<?php echo e(route('admin.sms')); ?>" <?php if(request()->routeIs('admin.sms')): ?> aria-current="page" <?php endif; ?>>SMS log</a></li>
                                    <li><a href="<?php echo e(route('admin.errors')); ?>" <?php if(request()->routeIs('admin.errors')): ?> aria-current="page" <?php endif; ?>>Error log</a></li>
                                </ul>
                            </details>
                        </li>
                    </ul>
                </div>
            <?php endif; ?>
        </nav>
        <span class="sidebar-role"><?php echo e(auth()->user()->isOwner() ? 'Owner / Admin' : 'Farm Staff'); ?></span>
    </aside>
    <div class="app-main" id="main">
        <div class="topbar">
            <a href="<?php echo e(route('home')); ?>">Back to public site</a>
            <div class="who">
                <span><strong><?php echo e(auth()->user()->name); ?></strong> <span class="chip"><?php echo e(auth()->user()->roleLabel()); ?></span></span>
                <a href="<?php echo e(route('profile')); ?>">Profile</a>
                <form method="post" action="<?php echo e(route('logout')); ?>"><?php echo csrf_field(); ?> <button class="btn btn-sm" type="submit">Sign out</button></form>
            </div>
        </div>
        <?php echo $__env->make('partials.flash', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php echo $__env->yieldContent('content'); ?>
    </div>
</div>
</body>
</html>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/layouts/app.blade.php ENDPATH**/ ?>