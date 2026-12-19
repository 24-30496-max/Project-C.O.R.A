<?php $__env->startSection('title', 'Articles'); ?>
<?php $__env->startSection('description', 'Growing guides, greenhouse research, and a closer look at the technology behind C.O.R.A.'); ?>

<?php $__env->startSection('content'); ?>
<section class="journal-hero">
    <div class="container">
        <p class="profile-eyebrow">The C.O.R.A. Journal</p>
        <h1>Field notes for smarter growing.</h1>
        <p class="lede">Growing guides, greenhouse research, and a closer look at the technology behind C.O.R.A.</p>
    </div>
</section>

<div class="container section">
    <div class="journal-toolbar">
        <nav class="journal-filters" aria-label="Article topics">
            <a class="journal-filter-pill <?php if(! $category): ?> is-active <?php endif; ?>" href="<?php echo e(route('articles.index', array_filter(['q' => $search]))); ?>" <?php if(! $category): ?> aria-current="true" <?php endif; ?>>All</a>
            <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <a class="journal-filter-pill <?php if($category === $c): ?> is-active <?php endif; ?>" href="<?php echo e(route('articles.index', array_filter(['category' => $c, 'q' => $search]))); ?>" <?php if($category === $c): ?> aria-current="true" <?php endif; ?>><?php echo e($c); ?></a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </nav>

        <form class="journal-search articles-search-form" method="get" action="<?php echo e(route('articles.index')); ?>" role="search">
            <?php if($category): ?><input type="hidden" name="category" value="<?php echo e($category); ?>"><?php endif; ?>
            <label class="visually-hidden" for="q">Search articles</label>
            <input id="q" type="search" name="q" value="<?php echo e($search); ?>" placeholder="Search articles">
            <button class="btn btn-sm btn-primary" type="submit">Search</button>
            <?php if($search !== ''): ?>
                <a class="btn btn-sm" href="<?php echo e(route('articles.index', array_filter(['category' => $category]))); ?>">Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if($articles->isEmpty()): ?>
        <p class="empty mt-3">No articles match that search. Try a different word, or <a href="<?php echo e(route('articles.index')); ?>">see all articles</a>.</p>
    <?php else: ?>
        <div class="journal-grid mt-3">
            <?php $__currentLoopData = $articles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $article): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php echo $__env->make('public.articles.card', ['article' => $article], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
        <div class="mt-3">
            <?php echo e($articles->links()); ?>

        </div>
    <?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/public/articles/index.blade.php ENDPATH**/ ?>