
<div class="table-wrap">
    <table class="data">
        <thead><tr><th>Course</th><th>Subject</th><th>Instructor</th><th>Project deliverable and focus</th></tr></thead>
        <tbody>
            <?php $__currentLoopData = config('greenhouse.courses'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $course): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td class="nowrap"><strong><?php echo e($course['code']); ?></strong></td>
                    <td><?php echo e($course['title']); ?></td>
                    <td><?php echo e($course['instructor']); ?></td>
                    <td><?php echo e($course['focus']); ?></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody>
    </table>
</div>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/partials/showcase/courses.blade.php ENDPATH**/ ?>