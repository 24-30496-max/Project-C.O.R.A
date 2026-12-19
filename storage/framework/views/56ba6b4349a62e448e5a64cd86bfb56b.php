<a class="journal-card" href="<?php echo e(route('articles.show', $article)); ?>">
    <div class="journal-card-media">
        <?php if($article->cover_image_path): ?>
            <img src="<?php echo e(asset('storage/'.$article->cover_image_path)); ?>" alt="<?php echo e($article->cover_image_alt ?: $article->title); ?>" loading="lazy">
        <?php elseif($article->image): ?>
            <img src="<?php echo e(asset($article->image)); ?>" alt="<?php echo e($article->image_alt ?: $article->title); ?>" loading="lazy">
        <?php else: ?>
            <div class="journal-card-placeholder" aria-hidden="true">
                <svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M10 30 32 14l22 16v22H10V30Z"/>
                    <path d="M22 52V36h20v16"/>
                    <path d="M32 14v38"/>
                    <path d="M10 30h44"/>
                </svg>
            </div>
        <?php endif; ?>
    </div>
    <div class="journal-card-body">
        <div class="journal-card-meta">
            <span class="chip"><?php echo e($article->category); ?></span>
            <span class="small muted nowrap"><?php echo e($article->published_at?->format('d M Y') ?? '–'); ?></span>
        </div>
        <h3><?php echo e($article->title); ?></h3>
        <p class="journal-card-summary"><?php echo e($article->summary); ?></p>
        <div class="journal-card-foot">
            <span><?php echo e($article->reading_minutes ?? 5); ?> min</span>
            <span><?php echo e($article->likes_count ?? 0); ?> <?php echo e(\Illuminate\Support\Str::plural('like', $article->likes_count ?? 0)); ?> · <?php echo e($article->comments_count ?? 0); ?> <?php echo e(\Illuminate\Support\Str::plural('comment', $article->comments_count ?? 0)); ?></span>
        </div>
    </div>
</a>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/public/articles/card.blade.php ENDPATH**/ ?>