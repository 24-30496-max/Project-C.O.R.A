<?php $__env->startSection('title', 'Your profile'); ?>

<?php $__env->startSection('content'); ?>
<div class="<?php if(! auth()->user()->canUseDashboard()): ?> container section <?php endif; ?>">
    <div class="page-head">
        <h1>Your profile</h1>
        <p>Signed in as <strong><?php echo e($user->email); ?></strong> · <span class="chip"><?php echo e($user->roleLabel()); ?></span>
            <?php if($user->canUseDashboard()): ?> <span class="chip">Dashboard access approved</span>
            <?php else: ?> <span class="chip chip-warn">Dashboard access pending owner approval</span> <?php endif; ?>
            <?php if (! ($user->hasVerifiedEmail())): ?> <span class="chip chip-warn">Email not verified</span> <?php endif; ?>
        </p>
    </div>

    <div class="grid grid-2">
        <form class="form-card" method="post" action="<?php echo e(route('profile.update')); ?>" novalidate>
            <?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?>
            <h2>Details</h2>
            <div class="mt-2">
                <?php echo $__env->make('partials.field', ['name' => 'name', 'label' => 'Full name', 'value' => old('name', $user->name), 'required' => true, 'max' => 120], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <?php echo $__env->make('partials.field', ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'value' => old('email', $user->email), 'required' => true, 'max' => 255, 'hint' => 'Changing it means you must verify the new address.'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            </div>
            <div class="form-actions"><button class="btn btn-primary" type="submit">Save details</button></div>
        </form>

        <form class="form-card" method="post" action="<?php echo e(route('profile.password')); ?>" novalidate>
            <?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?>
            <h2>Change password</h2>
            <div class="mt-2">
                <?php echo $__env->make('partials.field', ['name' => 'current_password', 'label' => 'Current password', 'type' => 'password', 'auto' => 'current-password', 'required' => true], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <?php echo $__env->make('partials.field', ['name' => 'password', 'label' => 'New password', 'type' => 'password', 'auto' => 'new-password', 'required' => true, 'hint' => 'At least 8 characters, with letters and numbers.'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <?php echo $__env->make('partials.field', ['name' => 'password_confirmation', 'label' => 'Repeat new password', 'type' => 'password', 'auto' => 'new-password', 'required' => true], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            </div>
            <div class="form-actions"><button class="btn btn-primary" type="submit">Change password</button></div>
        </form>

        <form class="form-card" method="post" action="<?php echo e(route('profile.sms')); ?>" novalidate>
            <?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?>
            <h2>SMS alerts</h2>
            <p class="muted mt-1">SMS alerts go to the Farm Owner only. Farm Staff see alerts on the dashboard. The Owner gets a text when the greenhouse opens a new alert, such as high temperature or a low water tank, repeated up to the limit set on the Target ranges page (default 5). The number is used only for this.</p>
            <div class="mt-2">
                <?php echo $__env->make('partials.field', ['name' => 'phone', 'label' => 'Mobile number', 'type' => 'text', 'value' => old('phone', $user->phone ? '+'.$user->phone : ''), 'auto' => 'tel', 'max' => 20, 'hint' => 'Philippine number, for example 0917 123 4567.'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            </div>
            <input type="hidden" name="sms_alerts" value="0">
            <div class="check mt-2"><input id="sms_alerts" type="checkbox" name="sms_alerts" value="1" <?php if(old('sms_alerts', $user->sms_alerts)): echo 'checked'; endif; ?>><label for="sms_alerts">Send me SMS alerts</label></div>
            <?php if (! ($user->canUseDashboard())): ?><p class="hint mt-1">Alerts are sent only to people whose dashboard access has been approved.</p><?php endif; ?>
            <div class="form-actions"><button class="btn btn-primary" type="submit">Save SMS settings</button></div>
        </form>
        <?php if($user->phone): ?>
        <form class="form-card" method="post" action="<?php echo e(route('profile.sms.test')); ?>">
            <?php echo csrf_field(); ?>
            <h2>Test your number</h2>
            <p class="muted mt-1">Sends one message to the number you saved (<?php echo e(\App\Services\SmsService::mask($user->phone)); ?>). It needs a verified email address.</p>
            <div class="form-actions"><button class="btn" type="submit">Send a test message</button></div>
        </form>
        <?php endif; ?>

        <form class="form-card" method="post" action="<?php echo e(route('profile.preferences')); ?>" novalidate>
            <?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?>
            <h2>Preferences</h2>
            <div class="field mt-2">
                <label for="chart_range">Default chart period</label>
                <select id="chart_range" name="chart_range">
                    <?php $__currentLoopData = ['6h' => 'Last 6 hours', '24h' => 'Last 24 hours', '7d' => 'Last 7 days']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $v => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($v); ?>" <?php if(old('chart_range', $user->pref('chart_range', '24h')) === $v): echo 'selected'; endif; ?>><?php echo e($l); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
            <div class="field">
                <label for="temp_unit">Temperature unit</label>
                <select id="temp_unit" name="temp_unit">
                    <option value="c" <?php if(old('temp_unit', $user->pref('temp_unit', 'c')) === 'c'): echo 'selected'; endif; ?>>Celsius (°C)</option>
                    <option value="f" <?php if(old('temp_unit', $user->pref('temp_unit', 'c')) === 'f'): echo 'selected'; endif; ?>>Fahrenheit (°F)</option>
                </select>
            </div>
            <div class="form-actions"><button class="btn btn-primary" type="submit">Save preferences</button></div>
        </form>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make(auth()->user()->canUseDashboard() ? 'layouts.app' : 'layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/auth/profile.blade.php ENDPATH**/ ?>