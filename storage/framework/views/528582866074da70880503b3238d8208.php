<?php $__env->startSection('title', config('greenhouse.tagline')); ?>

<?php $__env->startPush('head'); ?>
    <script src="<?php echo e(asset('js/home.js')); ?>" defer></script>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('bare'); ?>
<section class="hero cora-hero">
    <div class="container hero-grid">
        <div class="cora-hero-copy">
            <h1><?php echo e(config('greenhouse.tagline')); ?></h1>
            <p class="lede">An IoT smart greenhouse system engineered for lettuce cultivation and UN SDG 2. Automates irrigation and airflow in real time, stays resilient offline, and puts live data and equipment overrides in one web console.</p>
            <div class="cluster">
                <a class="btn btn-primary" href="<?php echo e(route('how')); ?>">See how it works</a>
                <?php if(auth()->guard()->guest()): ?>
                    <a class="btn" href="<?php echo e(route('register')); ?>">Create an account</a>
                <?php else: ?>
                    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('use-dashboard')): ?>
                        <a class="btn" href="<?php echo e(route('dashboard')); ?>">Open the dashboard</a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            <dl class="cora-cadence">
                <div><dt>Readings</dt><dd>every 20 s</dd></div>
                <div><dt>Commands</dt><dd>every 15 s</dd></div>
                <div><dt>Offline fail-safe</dt><dd>after 45 s</dd></div>
            </dl>
        </div>
        <figure class="cora-hero-art">
            <?php echo $__env->make('partials.greenhouse-art', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </figure>
    </div>
</section>

<?php echo $__env->make('partials.home.subnav', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php echo $__env->make('partials.home.showcase-carousel', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>


<div class="container"><?php echo $__env->make('partials.flash', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>

<?php if($personal && ($personal['recent']->isNotEmpty() || $personal['suggested']->isNotEmpty())): ?>
<section class="section">
    <div class="container">
        <div class="card">
            <h2>Welcome back, <?php echo e(\Illuminate\Support\Str::before(auth()->user()->name, ' ')); ?></h2>
            <div class="grid grid-2 mt-2">
                <?php if($personal['recent']->isNotEmpty()): ?>
                <div>
                    <h3>Pick up where you left off</h3>
                    <ul class="mt-1">
                        <?php $__currentLoopData = $personal['recent']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li><a href="<?php echo e(route('articles.show', $a)); ?>"><?php echo e($a->title); ?></a> <span class="muted small"><?php echo e($a->reading_minutes); ?> min</span></li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                </div>
                <?php endif; ?>
                <?php if($personal['suggested']->isNotEmpty()): ?>
                <div>
                    <h3>More from topics you read</h3>
                    <ul class="mt-1">
                        <?php $__currentLoopData = $personal['suggested']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li><a href="<?php echo e(route('articles.show', $a)); ?>"><?php echo e($a->title); ?></a> <span class="muted small"><?php echo e($a->category); ?></span></li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section cx-section" id="overview">
    <div class="container">
        <div class="section-head"><h2>System overview and SDG 2 mission</h2></div>
        <p class="lede maxw-m"><?php echo e(config('greenhouse.full_name')); ?>. <em><?php echo e(config('greenhouse.tagline')); ?></em></p>
        <p class="maxw-m mt-1"><?php echo e(config('greenhouse.system_title')); ?>. It supports <strong>SDG 2: Zero Hunger</strong> by helping a small family farm protect its harvest, use water carefully and keep producing through heat and long rainy seasons.</p>
        <div class="stat-grid mt-3">
            <div class="stat"><div class="n">6</div><div class="l">Live readings from 5 sensors</div></div>
            <div class="stat"><div class="n">5</div><div class="l">Actuator groups</div></div>
            <div class="stat"><div class="n">20 s</div><div class="l">Sensor update speedy</div></div>
            <div class="stat"><div class="n">15 s</div><div class="l">Equipment response time</div></div>
            <div class="stat"><div class="n">45 s</div><div class="l">Auto-safety shutoff if offline</div></div>
        </div>
    </div>
    <div class="cx-overview-sdg">
    <div class="container grid grid-2 cora-sdg">
        <div class="stack">
            <h2>Why a greenhouse helps end hunger</h2>
            <p class="lede">SDG 2, Zero Hunger, asks for food that is available all year, for farms that produce more from what they have, and for farming that holds up in a changing climate.</p>
            <p class="maxw-m">A small greenhouse can help with all three, but only if the grower knows what is happening inside it. Too hot, too dry, or too little water for a few hours can undo weeks of work. Project C.O.R.A. turns that guesswork into readings, warnings and one-tap controls.</p>
            <p><a href="<?php echo e(route('articles.show', 'what-sdg-2-asks-of-small-farms')); ?>">Read what SDG 2 asks of small farms</a></p>
        </div>
        <div class="layers">
            <div class="layer"><h3>It senses</h3><p>Air temperature and humidity, soil moisture, light, water-tank level and air quality, around the clock.</p></div>
            <div class="layer"><h3>It decides</h3><p>Simple rules on the controller: water when the coconut coir gets dry, lights on in darkness, mesh cover and misting in heat, fans when air quality changes.</p></div>
            <div class="layer"><h3>It acts</h3><p>A water pump, three ventilation fans, a misting humidifier, grow lights and a servo-driven retractable mesh cover switch on and off by themselves.</p></div>
            <div class="layer"><h3>It reports</h3><p>Live readings, history charts and alerts here on the dashboard, with manual override for approved staff.</p></div>
        </div>
    </div>
</div>
</section>

</section>

<section id="prototype-3d" class="cx-section cx-3d-band">
    <div class="container">
        <div class="cx-3d-head">
            <div>
                <p class="cx-kicker cx-kicker-light">Interactive Hardware Twin</p>
                <h2>Explore the greenhouse in 3D</h2>
            </div>
            <p class="cx-3d-sub">
                Drag to orbit, scroll to zoom, and inspect how the sensor array, water reservoir, and relay controller connect on the board.
            </p>
        </div>

        <div class="cx-3d-stage">
            <iframe
                title="Project C.O.R.A. 3D Greenhouse Prototype"
                src="https://sketchfab.com/models/2b23378b131d43138c812706a772f6c0/embed?autostart=0&ui_theme=dark&ui_infos=0&ui_watermark=0&ui_help=0&ui_settings=0&ui_inspector=0"
                allow="autoplay; fullscreen; xr-spatial-tracking"
                xr-spatial-tracking
                execution-while-out-of-viewport
                execution-while-not-rendered
                web-share
                loading="lazy">
            </iframe>
        </div>

        <div class="cx-3d-controls" aria-label="Viewer controls hint">
            <span><strong>Left-click + drag:</strong> Orbit</span>
            <span><strong>Right-click + drag:</strong> Pan</span>
            <span><strong>Scroll / Pinch:</strong> Zoom</span>
        </div>
    </div>
</section>

<?php echo $__env->make('partials.home.client-spotlight', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php echo $__env->make('partials.home.problem-solution', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php echo $__env->make('partials.home.objectives', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

<section class="section cx-section" id="integration">
    <div class="container">
        <div class="section-head"><h2>Web-to-IoT integration</h2><a href="<?php echo e(route('how')); ?>#integration">Full documentation</a></div>
        <p class="maxw-m">The ESP32-S3 sends readings to the Laravel Device API every <strong>20 seconds</strong> and polls for dashboard commands every <strong>15 seconds</strong>. If contact is lost for <strong>45 seconds</strong>, it switches to a safe local routine on its own.</p>

        <div class="mt-3"><?php echo $__env->make('partials.home.snapshot', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>

        <h3 class="mt-4">System architecture</h3>
        <p class="muted maxw-m">Presentation, Application, Data, and Field tiers across the farm local network.</p>
        <div class="mt-2"><?php echo $__env->make('partials.showcase.four-tier', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>

        <h3 class="mt-4">System integration &amp; data flow</h3>
        <p class="muted maxw-m">How the ESP32-S3 controller, PHP/Laravel backend, MySQL database, dashboard, clock, and SMS/Email gateway exchange data.</p>
        <div class="card mt-2"><?php echo $__env->make('partials.showcase.integration-flow', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>

        <h3 class="mt-4">Follow one reading through the system</h3>
        <div class="mt-2"><?php echo $__env->make('partials.home.stepper', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>

        <h3 class="mt-4">Diagram and blueprint viewer</h3>
        <p class="muted maxw-m">Flip through the five design diagrams and click one to zoom in.</p>
        <div class="mt-2"><?php echo $__env->make('partials.home.blueprints', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>

        <h3 class="mt-4">What the greenhouse does when the link drops</h3>
        <div class="mt-2"><?php echo $__env->make('partials.home.failsafe', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
    </div>
</section>

<section class="section cx-section" id="hardware">
    <div class="container">
        <div class="section-head"><h2>Hardware: sensors and actuators</h2><a href="<?php echo e(route('how')); ?>#hardware">Full rules</a></div>
        <?php echo $__env->make('partials.home.hardware-cards', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>
</section>

<section class="section cx-section" id="researchers">
    <div class="container">
        <div class="section-head"><h2>Researchers and academic collaboration</h2><a href="<?php echo e(route('about')); ?>#collaboration">About the project</a></div>
        <p class="maxw-m"><?php echo e(config('greenhouse.institution')); ?>, <?php echo e(config('greenhouse.college')); ?>. Section <?php echo e(config('greenhouse.section')); ?>, Group <?php echo e(config('greenhouse.group_number')); ?>.</p>
        <h3 class="mt-3">4-subject collaboration</h3>
        <div class="mt-2"><?php echo $__env->make('partials.home.courses-grid', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
        <h3 class="mt-4">Group <?php echo e(config('greenhouse.group_number')); ?> researchers and developers</h3>
        <div class="mt-2"><?php echo $__env->make('partials.home.researchers', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
    </div>
</section>

<section class="section cx-section" id="faqs">
    <div class="container">
        <div class="section-head"><h2>Frequently asked questions</h2><a href="<?php echo e(route('faq')); ?>">All questions</a></div>
        <?php echo $__env->make('partials.home.faq-accordion', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <h2>Latest articles</h2>
            <a href="<?php echo e(route('articles.index')); ?>">All articles</a>
        </div>
        <div class="grid grid-3">
            <?php $__currentLoopData = $articles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $article): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php echo $__env->make('public.articles.card', ['article' => $article], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head"><h2>What users say</h2><a href="<?php echo e(route('testimonials')); ?>">More</a></div>
        <div class="grid grid-3">
            <?php $__currentLoopData = $testimonials; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php echo $__env->make('public.testimonial-card', ['t' => $t], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="cta">
            <h2>Running a greenhouse, or learning how?</h2>
            <p class="lede mt-1">Create a free account to comment on articles and share your own experience. Farm staff can ask the owner for dashboard access.</p>
            <div class="cluster mt-2">
                <?php if(auth()->guard()->guest()): ?><a class="btn btn-primary" href="<?php echo e(route('register')); ?>">Create an account</a><?php endif; ?>
                <a class="btn" href="<?php echo e(route('contact')); ?>">Ask the team a question</a>
            </div>
        </div>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/public/home.blade.php ENDPATH**/ ?>