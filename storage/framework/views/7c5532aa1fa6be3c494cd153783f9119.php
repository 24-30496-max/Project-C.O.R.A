<?php $__env->startSection('title', $article->title); ?>
<?php $__env->startSection('description', $article->summary); ?>

<?php $__env->startSection('content'); ?>
<article class="container section">
    <header class="article-head">
        <a href="<?php echo e(route('articles.index', ['category' => $article->category])); ?>" class="chip"><?php echo e($article->category); ?></a>
        <h1><?php echo e($article->title); ?></h1>
        <p class="meta"><?php echo e($article->reading_minutes); ?> min read · <?php echo e($article->published_at?->format('F j, Y')); ?> · <?php echo e(number_format($views)); ?> <?php echo e(\Illuminate\Support\Str::plural('view', $views)); ?></p>
    </header>

    <?php if($article->cover_image_path): ?>
        <figure class="article-figure">
            <img src="<?php echo e(asset('storage/'.$article->cover_image_path)); ?>" alt="<?php echo e($article->cover_image_alt ?: $article->title); ?>" width="720" height="300">
        </figure>
    <?php elseif($article->image): ?>
        <figure class="article-figure">
            <img src="<?php echo e(asset($article->image)); ?>" alt="<?php echo e($article->image_alt); ?>" width="720" height="300">
        </figure>
    <?php endif; ?>

    <div class="prose"><?php echo $article->bodyHtml(); ?></div>

    <section class="reactions" id="reactions" aria-label="Reactions">
        <div class="cluster">
            <?php if(auth()->guard()->check()): ?>
                <?php if(auth()->user()->hasVerifiedEmail() && auth()->user()->canUseDashboard()): ?>
                    <form method="post" action="<?php echo e(route('articles.like', $article)); ?>"><?php echo csrf_field(); ?>
                        <button class="btn btn-sm <?php if($liked): ?> btn-primary <?php endif; ?>" type="submit" aria-pressed="<?php echo e($liked ? 'true' : 'false'); ?>"><?php echo e($liked ? 'Liked' : 'Like'); ?> · <?php echo e($article->likes_count); ?></button>
                    </form>
                <?php elseif(! auth()->user()->hasVerifiedEmail()): ?>
                    <span class="muted"><?php echo e($article->likes_count); ?> <?php echo e(\Illuminate\Support\Str::plural('like', $article->likes_count)); ?>. <a href="<?php echo e(route('verification.notice')); ?>">Verify your email</a> to react.</span>
                <?php else: ?>
                    <span class="muted"><?php echo e($article->likes_count); ?> <?php echo e(\Illuminate\Support\Str::plural('like', $article->likes_count)); ?>. Reactions are restricted to approved Nora's Farm Staff and Owner accounts.</span>
                <?php endif; ?>
            <?php else: ?>
                <span class="muted"><?php echo e($article->likes_count); ?> <?php echo e(\Illuminate\Support\Str::plural('like', $article->likes_count)); ?>. <a href="<?php echo e(route('login')); ?>">Sign in</a> (verified Nora's Farm Staff and Owner accounts only) to react.</span>
            <?php endif; ?>
            <button class="btn btn-sm" type="button" data-share data-url="<?php echo e(route('articles.show', $article)); ?>" data-count-url="<?php echo e(route('articles.share', $article)); ?>">Share · <?php echo e($article->shares_count); ?></button>
            <span id="share-status" class="small muted" role="status"></span>
        </div>
    </section>

    <section id="comments" class="mt-4 maxw-m" aria-labelledby="comments-h">
        <h2 id="comments-h">Comments (<?php echo e($comments->count()); ?>)</h2>

        <?php if(auth()->guard()->check()): ?>
            <?php if(auth()->user()->hasVerifiedEmail() && auth()->user()->canUseDashboard()): ?>
                <form class="mt-2" method="post" action="<?php echo e(route('articles.comment', $article)); ?>"><?php echo csrf_field(); ?>
                    <div class="field">
                        <label for="body">Add a comment</label>
                        <textarea id="body" name="body" rows="3" maxlength="1000" required <?php $__errorArgs = ['body'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> aria-invalid="true" <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>><?php echo e(old('body')); ?></textarea>
                        <?php $__errorArgs = ['body'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="error"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>
                    <div class="form-actions"><button class="btn btn-primary" type="submit">Post comment</button></div>
                </form>
            <?php elseif(! auth()->user()->hasVerifiedEmail()): ?>
                <p class="flash mt-2"><a href="<?php echo e(route('verification.notice')); ?>">Verify your email address</a> to post comments.</p>
            <?php else: ?>
                <p class="flash mt-2">Article discussions are restricted to approved Nora's Farm Staff and Owner accounts.</p>
            <?php endif; ?>
        <?php else: ?>
            <p class="flash mt-2">Article discussions are restricted to verified Nora's Farm Staff and Owner accounts. <a href="<?php echo e(route('login')); ?>">Sign in</a> if you have a staff or owner account.</p>
        <?php endif; ?>

        <?php $__empty_1 = true; $__currentLoopData = $comments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <div class="comment">
                <p class="who"><?php echo e($c->user->name); ?> <span class="muted small"><?php echo e($c->created_at->diffForHumans()); ?></span></p>
                <p class="pre-wrap"><?php echo e($c->body); ?></p>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <p class="empty mt-2">No comments yet. Be the first to share what you have learned.</p>
        <?php endif; ?>
    </section>

    <?php if($related->isNotEmpty()): ?>
        <section class="mt-4" aria-labelledby="related-h">
            <h2 id="related-h">Keep reading</h2>
            <div class="grid grid-3 mt-2">
                <?php $__currentLoopData = $related; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php echo $__env->make('public.articles.card', ['article' => $r], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </section>
    <?php endif; ?>
</article>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/public/articles/show.blade.php ENDPATH**/ ?>