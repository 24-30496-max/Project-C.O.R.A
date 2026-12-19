<figure class="quote <?php if($t->is_sample): ?> sample <?php endif; ?>">
    <blockquote><?php echo e($t->body); ?></blockquote>
    <figcaption>
        <strong><?php echo e($t->name); ?></strong><?php if($t->role_title): ?>, <?php echo e($t->role_title); ?><?php endif; ?>
        <?php if($t->is_sample): ?> <span class="chip chip-sample">Sample</span> <?php endif; ?>
    </figcaption>
</figure>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/public/testimonial-card.blade.php ENDPATH**/ ?>