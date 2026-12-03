<?php $__env->startSection('title', 'Manage articles'); ?>

<?php $__env->startSection('content'); ?>
<div class="page-head cluster">
    <div><h1>Articles</h1><p>Write and edit the articles on the public site.</p></div>
    <a class="btn btn-primary" href="<?php echo e(route('admin.articles.create')); ?>">Write an article</a>
</div>

<div class="table-wrap"><table class="data">
    <thead><tr><th>Title</th><th>Topic</th><th>Status</th><th>Published</th><th></th></tr></thead>
    <tbody>
    <?php $__empty_1 = true; $__currentLoopData = $articles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <tr>
            <td><a href="<?php echo e(route('articles.show', $a)); ?>"><?php echo e($a->title); ?></a></td>
            <td><?php echo e($a->category); ?></td>
            <td><span class="chip <?php if($a->is_published): ?> chip-ok <?php else: ?> chip-mute <?php endif; ?>"><?php echo e($a->is_published ? 'Published' : 'Draft'); ?></span></td>
            <td class="nowrap"><?php echo e($a->published_at?->format('M j, Y') ?? '–'); ?></td>
            <td class="nowrap">
                <a class="btn btn-sm" href="<?php echo e(route('admin.articles.edit', $a)); ?>">Edit</a>
                <form class="inline" method="post" action="<?php echo e(route('admin.articles.destroy', $a)); ?>" data-confirm="Delete this article and its comments? This cannot be undone."><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?><button class="btn btn-sm btn-danger" type="submit">Delete</button></form>
            </td>
        </tr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <tr><td colspan="5">No articles yet. Write the first one.</td></tr>
    <?php endif; ?>
    </tbody>
</table></div>
<?php echo e($articles->links()); ?>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/admin/articles/index.blade.php ENDPATH**/ ?>