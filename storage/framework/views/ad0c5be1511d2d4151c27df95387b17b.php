<?php $__env->startSection('title', 'Users'); ?>

<?php $__env->startSection('content'); ?>
<div class="page-head">
    <h1>Users</h1>
    <p>New accounts start as Farm Staff and cannot open the dashboard until you approve them. Owner/Admins can also manage content and see analytics.</p>
</div>

<div class="table-wrap"><table class="data">
    <thead><tr><th>Person</th><th>Email</th><th>Last sign-in</th><th>Role</th><th>Dashboard access</th><th></th></tr></thead>
    <tbody>
    <?php $__currentLoopData = $users; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $u): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php ($fid = 'user-'.$u->id); ?>
        <tr>
            <td><strong><?php echo e($u->name); ?></strong><?php if($u->is(auth()->user())): ?> <span class="chip">You</span><?php endif; ?></td>
            <td><?php echo e($u->email); ?> <?php if (! ($u->hasVerifiedEmail())): ?><span class="chip chip-warn">Unverified</span><?php endif; ?></td>
            <td class="nowrap"><?php echo e($u->last_login_at?->diffForHumans() ?? 'Never'); ?></td>
            <td>
                <label class="visually-hidden" for="role-<?php echo e($u->id); ?>">Role for <?php echo e($u->name); ?></label>
                <select id="role-<?php echo e($u->id); ?>" name="role" form="<?php echo e($fid); ?>">
                    <option value="staff" <?php if($u->role === 'staff'): echo 'selected'; endif; ?>>Farm Staff</option>
                    <option value="owner" <?php if($u->role === 'owner'): echo 'selected'; endif; ?>>Owner/Admin</option>
                </select>
            </td>
            <td>
                <input type="hidden" name="is_approved" value="0" form="<?php echo e($fid); ?>">
                <div class="check"><input id="ap-<?php echo e($u->id); ?>" type="checkbox" name="is_approved" value="1" form="<?php echo e($fid); ?>" <?php if($u->is_approved): echo 'checked'; endif; ?>><label for="ap-<?php echo e($u->id); ?>">Approved</label></div>
            </td>
            <td>
                <form id="<?php echo e($fid); ?>" method="post" action="<?php echo e(route('admin.users.update', $u)); ?>"><?php echo csrf_field(); ?> <?php echo method_field('PATCH'); ?><button class="btn btn-sm" type="submit">Save</button></form>
            </td>
        </tr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </tbody>
</table></div>
<?php echo e($users->links()); ?>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/admin/users.blade.php ENDPATH**/ ?>