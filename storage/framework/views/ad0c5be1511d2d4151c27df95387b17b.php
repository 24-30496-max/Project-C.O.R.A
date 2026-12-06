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
            <td><strong><?php echo e($u->name); ?></strong><?php if($u->is(auth()->user())): ?> <span class="chip">You</span><?php endif; ?> <?php if (! ($u->is_approved)): ?><span class="chip chip-warn">Pending</span><?php endif; ?></td>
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
                <label for="ap-<?php echo e($u->id); ?>" class="inline-flex min-h-9 items-center gap-2.5 cursor-pointer select-none whitespace-nowrap">
                    <input id="ap-<?php echo e($u->id); ?>" type="checkbox" name="is_approved" value="1" form="<?php echo e($fid); ?>" <?php if($u->is_approved): echo 'checked'; endif; ?> class="peer sr-only">
                    <span aria-hidden="true" class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full bg-gray-300 transition-colors peer-checked:bg-emerald-700 peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-emerald-700 after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow-sm after:transition-transform peer-checked:after:translate-x-5"></span>
                    <span class="hidden peer-checked:inline text-sm font-semibold text-emerald-800">Approved</span>
                    <span class="inline peer-checked:hidden text-sm font-medium text-gray-600">No access</span>
                </label>
            </td>
            <td>
                <form id="<?php echo e($fid); ?>" method="post" action="<?php echo e(route('admin.users.update', $u)); ?>" data-approval-form data-user-name="<?php echo e($u->name); ?>" data-current-approved="<?php echo e($u->is_approved ? '1' : '0'); ?>"><?php echo csrf_field(); ?> <?php echo method_field('PATCH'); ?><button class="btn btn-sm" type="submit">Save</button></form>
            </td>
        </tr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </tbody>
</table></div>
<dialog id="approval-dialog" class="form-card" aria-labelledby="approval-dialog-title">
    <h2 id="approval-dialog-title">Confirm dashboard approval</h2>
    <p id="approval-dialog-message" class="mt-1"></p>
    <div class="form-actions">
        <button class="btn" type="button" data-approval-cancel>Cancel</button>
        <button class="btn btn-primary" type="button" data-approval-confirm>Approve access</button>
    </div>
</dialog>
<?php echo e($users->links()); ?>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/admin/users.blade.php ENDPATH**/ ?>