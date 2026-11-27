<?php $__env->startSection('title', 'Articles'); ?>
<?php $__env->startSection('description', 'Articles on food security, SDG 2 and growing lettuce in a smart greenhouse.'); ?>

<?php $__env->startSection('content'); ?>
<div class="container section">
    <div class="page-head">
        <h1>Articles</h1>
        <p class="lede">Plain-language guides on food security, greenhouse farming and the sensors behind Project C.O.R.A.</p>
    </div>

    <form class="cluster mb-2" method="get" action="<?php echo e(route('articles.index')); ?>" role="search">
        <?php if($category): ?><input type="hidden" name="category" value="<?php echo e($category); ?>"><?php endif; ?>
        <label class="visually-hidden" for="q">Search articles</label>
        <input id="q" type="search" name="q" value="<?php echo e($search); ?>" placeholder="Search articles" class="maxw-s">
        <button class="btn btn-primary" type="submit">Search</button>
        <?php if($search !== ''): ?><a href="<?php echo e(route('articles.index', array_filter(['category' => $category]))); ?>">Clear search</a><?php endif; ?>
    </form>

    <nav class="filters" aria-label="Article topics">
        <a href="<?php echo e(route('articles.index', array_filter(['q' => $search]))); ?>" <?php if(! $category): ?> aria-current="true" <?php endif; ?>>All</a>
        <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <a href="<?php echo e(route('articles.index', array_filter(['category' => $c, 'q' => $search]))); ?>" <?php if($category === $c): ?> aria-current="true" <?php endif; ?>><?php echo e($c); ?></a>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </nav>

    <?php if($articles->isEmpty()): ?>
        <p class="empty">No articles match that search. Try a different word, or <a href="<?php echo e(route('articles.index')); ?>">see all articles</a>.</p>
    <?php else: ?>
        <div class="grid grid-3">
            <?php $__currentLoopData = $articles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $article): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php echo $__env->make('public.articles.card', ['article' => $article], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
        <?php echo e($articles->links()); ?>

    <?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/public/articles/index.blade.php ENDPATH**/ ?>