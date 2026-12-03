<?php $__env->startSection('title', 'About'); ?>
<?php $__env->startSection('description', 'About Project C.O.R.A. – Crop Observation & Responsive Automation, the IoT-based smart greenhouse for lettuce farming at Nora\'s Farm, and the student team that built it.'); ?>

<?php $__env->startSection('content'); ?>
<div class="container section">
    <div class="page-head">
        <h1>About <?php echo e(config('greenhouse.name')); ?></h1>
        <p class="lede"><?php echo e(config('greenhouse.full_name')); ?>. <?php echo e(config('greenhouse.system_title')); ?>. <em><?php echo e(config('greenhouse.tagline')); ?></em></p>
    </div>

    <div class="grid grid-2">
        <div class="stack prose">
            <h2>What it is</h2>
            <p>Project C.O.R.A. (Crop Observation &amp; Responsive Automation) is a small greenhouse monitoring and control system for lettuce that watches itself. An ESP32-S3 controller reads sensors for air temperature, humidity, soil moisture in coconut coir/peat cups, light, water-tank level and air quality. It switches a water pump, three ventilation fans (2 intake, 1 exhaust), a misting humidifier, grow lights and a retractable mesh cover by simple rules, and it reports everything to this website.</p>
            <h2>Who it is for</h2>
            <p><?php echo e(config('greenhouse.client')); ?> runs <?php echo e(config('greenhouse.farm')); ?>, a small family-operated greenhouse farm in <?php echo e(config('greenhouse.farm_location')); ?>. It grows lettuce and basil in individual cups of coconut coir/peat, on grid power, with a timer-based irrigation setup. Long rainy spells and heat stress have cost the farm whole production cycles, and a fixed timer cannot react to them. C.O.R.A. adds responsive automation on top of that setup.</p>
            <h2>Why it exists</h2>
            <p>The project supports <strong>SDG 2: Zero Hunger</strong>. Small growers lose crops to problems that are easy to prevent when you can see them early: dry soil, heat, an empty tank. A system that measures and responds helps a small farm produce food more reliably with less water and less guesswork.</p>
            <p>Read the goal in the United Nations' own words at <a href="https://sdgs.un.org/goals/goal2" rel="noopener">sdgs.un.org/goals/goal2</a>.</p>
            <h2>What it is not</h2>
            <p>This is a student prototype, not a commercial product. Sensor thresholds are starting points that must be calibrated for your site, the air-quality sensor is not a CO₂ meter, and the emergency stop is a software stop, not a hardware power cut-off.</p>
        </div>
        <div class="stack">
            <div class="card">
                <h2>At a glance</h2>
                <dl class="kv mt-2">
                    <dt>School</dt><dd><?php echo e(config('greenhouse.institution')); ?></dd>
                    <dt>College</dt><dd><?php echo e(config('greenhouse.college')); ?></dd>
                    <dt>Section</dt><dd><?php echo e(config('greenhouse.section')); ?></dd>
                    <dt>Group</dt><dd><?php echo e(config('greenhouse.group_number')); ?></dd>
                    <dt>Subjects</dt><dd><?php echo e(collect(config('greenhouse.courses'))->pluck('code')->implode(', ')); ?></dd>
                </dl>
            </div>
            <?php echo $__env->make('partials.showcase.figure', ['key' => 'noras-farm'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </div>
    </div>

    <section class="mt-4" id="client">
        <h2>Client organizational profile</h2>
        <div class="mt-2"><?php echo $__env->make('partials.showcase.farm-profile', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
    </section>

    <section class="mt-4" id="collaboration">
        <h2>4-subject collaboration matrix</h2>
        <p class="maxw-m mt-1">One system, delivered across four subjects. Each course owns a different part of the same project.</p>
        <div class="mt-2"><?php echo $__env->make('partials.showcase.courses', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
        <div class="grid grid-2 mt-3">
            <?php echo $__env->make('partials.showcase.figure', ['key' => 'ipo-framework'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php echo $__env->make('partials.showcase.figure', ['key' => 'iot-prototype'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </div>
    </section>

    <section class="mt-4" id="team">
        <h2>Group <?php echo e(config('greenhouse.group_number')); ?> researchers and developers</h2>
        <div class="table-wrap mt-2">
            <table class="data">
                <thead><tr><th>#</th><th>Name</th><th>Role</th></tr></thead>
                <tbody>
                    <?php $__currentLoopData = config('greenhouse.team'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $member): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr><td><?php echo e($i + 1); ?></td><td><strong><?php echo e($member['name']); ?></strong></td><td><?php echo e($member['role']); ?></td></tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
        </div>
        <div class="mt-3"><?php echo $__env->make('partials.showcase.figure', ['key' => 'team-group7'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
    </section>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/public/docs/about.blade.php ENDPATH**/ ?>