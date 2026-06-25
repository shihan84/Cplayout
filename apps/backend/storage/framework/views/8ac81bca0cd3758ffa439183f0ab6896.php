<div class="p-6 bg-gray-100 min-h-screen">
    <h1 class="text-3xl font-semibold text-gray-800 mb-6">Content Assignment</h1>
    <div class="schedules space-y-6">
        <?php $__currentLoopData = $schedules; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $schedule): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="schedule bg-white shadow-md rounded-lg p-4" wire:key="schedule-<?php echo e($schedule->id); ?>">
                <h2 class="text-2xl font-medium text-gray-700 mb-4"><?php echo e($schedule->name); ?></h2>
                <div class="contents space-y-2">
                    <?php $__currentLoopData = $contents; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $content): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="content bg-gray-50 border border-gray-200 rounded-lg p-2 cursor-move" draggable="true" wire:dragstart="assignContent(<?php echo e($schedule->id); ?>, <?php echo e($content->id); ?>)">
                            <?php echo e($content->title); ?>

                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>

    <?php if(session()->has('message')): ?>
        <div class="mt-6 p-4 bg-green-100 text-green-800 rounded-lg">
            <?php echo e(session('message')); ?>

        </div>
    <?php endif; ?>
</div><?php /**PATH /var/www/resources/views/livewire/scheduling-automation/content-assignment-component.blade.php ENDPATH**/ ?>