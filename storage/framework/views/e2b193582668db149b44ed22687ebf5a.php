<?php $__env->startSection('title', 'Tasks'); ?>

<?php $__env->startSection('content'); ?>
<div class="page-head">
    <h1>Tasks</h1>
    <p>Manage and assign tasks to farm staff.</p>
</div>

<div class="form-card mt-2">
    <h2>Assign new task</h2>
    <form method="post" action="<?php echo e(route('admin.tasks.store')); ?>" class="grid grid-3 gap-2 mt-2">
        <?php echo csrf_field(); ?>
        <div class="field"><label for="title">Title</label><input id="title" name="title" required></div>
        <div class="field"><label for="priority">Priority</label><select id="priority" name="priority"><option value="low">Low</option><option value="normal" selected>Normal</option><option value="high">High</option></select></div>
        <div class="field"><label for="assigned_to">Assignee</label><select id="assigned_to" name="assigned_to"><?php $__currentLoopData = $staff; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($s->id); ?>"><?php echo e($s->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
        <div class="field col-span-3"><label for="description">Description</label><textarea id="description" name="description"></textarea></div>
        <button type="submit" class="btn btn-primary col-span-3">Assign task</button>
    </form>
</div>

<div class="table-wrap mt-3"><table class="data">
    <thead><tr><th>Task</th><th>Priority</th><th>Assignee</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php $__currentLoopData = $tasks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <tr>
            <td><strong><?php echo e($t->title); ?></strong><div class="small"><?php echo e($t->description); ?></div></td>
            <td><span class="chip <?php echo e($t->priority === 'high' ? 'chip-bad' : 'chip-mute'); ?>"><?php echo e(ucfirst($t->priority)); ?></span></td>
            <td><?php echo e($t->assignee->name); ?></td>
            <td><span class="chip"><?php echo e(ucfirst($t->status)); ?></span></td>
            <td class="text-right">
                <form method="post" action="<?php echo e(route('admin.tasks.destroy', $t)); ?>"><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?><button class="btn btn-sm btn-warn" type="submit">Delete</button></form>
            </td>
        </tr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </tbody>
</table></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/admin/tasks.blade.php ENDPATH**/ ?>