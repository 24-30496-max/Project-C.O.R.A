<nav class="cx-subnav" aria-label="Quick jump" data-subnav>
    <div class="container">
        <ul>
            <?php $__currentLoopData = [
                'overview' => 'Overview',
                'client-profile' => 'Client Profile',
                'problem-solution' => 'Problem & Solution',
                'objectives' => 'Objectives',
                'integration' => 'Web-to-IoT Integration',
                'hardware' => 'Hardware',
                'researchers' => 'Researchers',
                'faqs' => 'FAQs',
            ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $id => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <li><a href="#<?php echo e($id); ?>" data-subnav-link><?php echo e($label); ?></a></li>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </ul>
    </div>
</nav>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/partials/home/subnav.blade.php ENDPATH**/ ?>