<div class="container mx-auto px-4 py-8">
    <h2 class="text-2xl font-bold mb-4">Version Control</h2>

    <div class="mb-4">
        <h3 class="text-lg font-semibold mb-2">Current Version: <?php echo e($currentVersion); ?></h3>
    </div>

    <div class="mb-4">
        <h3 class="text-lg font-semibold mb-2">Version History</h3>
        <table class="min-w-full bg-white">
            <thead>
                <tr>
                    <th class="py-2 px-4 border-b">Version</th>
                    <th class="py-2 px-4 border-b">Created At</th>
                    <th class="py-2 px-4 border-b">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php $__currentLoopData = $versions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $version): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td class="py-2 px-4 border-b"><?php echo e($version->version_number); ?></td>
                        <td class="py-2 px-4 border-b"><?php echo e($version->created_at->format('Y-m-d H:i:s')); ?></td>
                        <td class="py-2 px-4 border-b">
                            <?php if($version->version_number !== $currentVersion): ?>
                                <button
                                    wire:click="revertToVersion(<?php echo e($version->id); ?>)"
                                    class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-1 px-2 rounded text-sm mr-2"
                                >
                                    Revert
                                </button>
                                <button
                                    wire:click="deleteVersion(<?php echo e($version->id); ?>)"
                                    class="bg-red-500 hover:bg-red-700 text-white font-bold py-1 px-2 rounded text-sm"
                                >
                                    Delete
                                </button>
                            <?php else: ?>
                                <span class="text-green-500 font-semibold">Current</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>
    </div>

    <?php $__errorArgs = ['deleteVersion'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="text-red-500 text-sm"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
</div><?php /**PATH /var/www/resources/views/livewire/content-management/version-control-component.blade.php ENDPATH**/ ?>