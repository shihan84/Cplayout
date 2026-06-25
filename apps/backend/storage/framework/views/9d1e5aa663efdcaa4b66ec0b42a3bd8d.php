<div class="bg-white shadow-md rounded-lg p-6">
    <h2 class="text-2xl font-semibold mb-4">Content Distribution</h2>

    <?php if(session()->has('message')): ?>
        <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-4" role="alert">
            <?php echo e(session('message')); ?>

        </div>
    <?php endif; ?>

    <form wire:submit.prevent="scheduleDistribution">
        <div class="mb-4">
            <label for="content" class="block text-gray-700 font-bold mb-2">Select Content</label>
            <select id="content" wire:model="selectedContent" class="w-full px-3 py-2 border rounded-lg">
                <option value="">Choose content...</option>
                <?php $__currentLoopData = $contents; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $content): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($content->id); ?>"><?php echo e($content->title); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <?php $__errorArgs = ['selectedContent'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="text-red-500"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>

        <div class="mb-4">
            <label class="block text-gray-700 font-bold mb-2">Select Platforms</label>
            <?php $__currentLoopData = $platforms; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $platform): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <label class="inline-flex items-center mt-3">
                    <input type="checkbox" wire:model="selectedPlatforms" value="<?php echo e($platform->id); ?>" class="form-checkbox h-5 w-5 text-blue-600">
                    <span class="ml-2 text-gray-700"><?php echo e($platform->name); ?></span>
                </label>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <?php $__errorArgs = ['selectedPlatforms'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="text-red-500"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>

        <div class="mb-4">
            <label for="scheduledTime" class="block text-gray-700 font-bold mb-2">Schedule Time</label>
            <input type="datetime-local" id="scheduledTime" wire:model="scheduledTime" class="w-full px-3 py-2 border rounded-lg">
            <?php $__errorArgs = ['scheduledTime'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="text-red-500"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>

        <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
            Schedule Distribution
        </button>
    </form>

    <div class="mt-8">
        <h3 class="text-xl font-semibold mb-4">Recent Distributions</h3>
        <table class="min-w-full bg-white">
            <thead>
                <tr>
                    <th class="py-2 px-4 border-b">Content</th>
                    <th class="py-2 px-4 border-b">Platform</th>
                    <th class="py-2 px-4 border-b">Scheduled Time</th>
                    <th class="py-2 px-4 border-b">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php $__currentLoopData = $recentDistributions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $distribution): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td class="py-2 px-4 border-b"><?php echo e($distribution->content->title); ?></td>
                        <td class="py-2 px-4 border-b"><?php echo e($distribution->platform->name); ?></td>
                        <td class="py-2 px-4 border-b"><?php echo e($distribution->scheduled_time); ?></td>
                        <td class="py-2 px-4 border-b">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                <?php echo e($distribution->status === 'completed' ? 'bg-green-100 text-green-800' : 
                                   ($distribution->status === 'failed' ? 'bg-red-100 text-red-800' : 
                                   'bg-yellow-100 text-yellow-800')); ?>">
                                <?php echo e(ucfirst($distribution->status)); ?>

                            </span>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>
    </div>
</div><?php /**PATH /var/www/resources/views/livewire/distribution-management/content-distribution.blade.php ENDPATH**/ ?>