<a class="post-card" href="<?php echo e(route('articles.show', $article)); ?>">
    <?php if($article->cover_image_path): ?>
        <img src="<?php echo e(asset('storage/'.$article->cover_image_path)); ?>" alt="<?php echo e($article->cover_image_alt ?: $article->title); ?>" width="720" height="300" loading="lazy">
    <?php elseif($article->image): ?>
        <img src="<?php echo e(asset($article->image)); ?>" alt="" width="720" height="300" loading="lazy">
    <?php else: ?>
        <div class="thumb" aria-hidden="true"><?php echo e($article->category); ?></div>
    <?php endif; ?>
    <div class="body">
        <span class="chip"><?php echo e($article->category); ?></span>
        <h3><?php echo e($article->title); ?></h3>
        <p class="muted"><?php echo e($article->summary); ?></p>
        <p class="meta"><?php echo e($article->reading_minutes); ?> min read · <?php echo e($article->published_at?->format('M j, Y')); ?></p>
    </div>
</a>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/public/articles/card.blade.php ENDPATH**/ ?>