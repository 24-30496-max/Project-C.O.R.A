<?php if($paginator->hasPages()): ?>
    <nav class="pagination" aria-label="Pagination">
        <?php if($paginator->onFirstPage()): ?>
            <span class="btn btn-sm is-disabled" aria-disabled="true">Newer</span>
        <?php else: ?>
            <a class="btn btn-sm" href="<?php echo e($paginator->previousPageUrl()); ?>" rel="prev">Newer</a>
        <?php endif; ?>
        <?php if($paginator->hasMorePages()): ?>
            <a class="btn btn-sm" href="<?php echo e($paginator->nextPageUrl()); ?>" rel="next">Older</a>
        <?php else: ?>
            <span class="btn btn-sm is-disabled" aria-disabled="true">Older</span>
        <?php endif; ?>
    </nav>
<?php endif; ?>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/pagination/leaf.blade.php ENDPATH**/ ?>