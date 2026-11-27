<?php if($paginator->hasPages()): ?>
    <nav class="pagination" aria-label="Pagination">
        <?php if($paginator->onFirstPage()): ?>
            <span class="btn btn-sm is-disabled" aria-disabled="true">&larr; Newer</span>
        <?php else: ?>
            <a class="btn btn-sm" href="<?php echo e($paginator->previousPageUrl()); ?>" rel="prev">&larr; Newer</a>
        <?php endif; ?>
        <span class="small muted" aria-current="page">Page <?php echo e($paginator->currentPage()); ?></span>
        <?php if($paginator->hasMorePages()): ?>
            <a class="btn btn-sm" href="<?php echo e($paginator->nextPageUrl()); ?>" rel="next">Older &rarr;</a>
        <?php else: ?>
            <span class="btn btn-sm is-disabled" aria-disabled="true">Older &rarr;</span>
        <?php endif; ?>
    </nav>
<?php endif; ?>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/pagination/leaf.blade.php ENDPATH**/ ?>