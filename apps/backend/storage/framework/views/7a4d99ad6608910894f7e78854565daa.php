<div class="p-4 bg-white shadow rounded-lg">
    <h3 class="text-lg font-semibold mb-4">Channel Analytics</h3>
    <ul class="list-disc pl-5 space-y-2">
        <?php $__currentLoopData = $analyticsData; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <li class="text-gray-700"><span class="font-medium"><?php echo e(ucfirst($key)); ?>:</span> <?php echo e($value); ?></li>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </ul>
</div><?php /**PATH /var/www/resources/views/livewire/channel-management/analytics-integration.blade.php ENDPATH**/ ?>