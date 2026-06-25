<div class="bg-white shadow-md rounded-lg p-6">
    <h2 class="text-2xl font-semibold mb-4">CDN Configuration</h2>

    <?php if(session()->has('message')): ?>
        <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-4" role="alert">
            <?php echo e(session('message')); ?>

        </div>
    <?php endif; ?>

    <form wire:submit.prevent="<?php echo e($editingCDN ? 'updateCDN' : 'saveCDN'); ?>">
        <div class="mb-4">
            <label for="name" class="block text-gray-700 font-bold mb-2">CDN Name</label>
            <input type="text" id="name" wire:model="newCDN.name" class="w-full px-3 py-2 border rounded-lg">
            <?php $__errorArgs = ['newCDN.name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="text-red-500"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>

        <div class="mb-4">
            <label for="provider" class="block text-gray-700 font-bold mb-2">CDN Provider</label>
            <input type="text" id="provider" wire:model="newCDN.provider" class="w-full px-3 py-2 border rounded-lg">
            <?php $__errorArgs = ['newCDN.provider'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="text-red-500"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>

        <div class="mb-4">
            <label for="configuration" class="block text-gray-700 font-bold mb-2">Configuration (JSON)</label>
            <textarea id="configuration" wire:model="newCDN.configuration" class="w-full px-3 py-2 border rounded-lg" rows="4"></textarea>
            <?php $__errorArgs = ['newCDN.configuration'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="text-red-500"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>

        <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
            <?php echo e($editingCDN ? 'Update CDN' : 'Add CDN'); ?>

        </button>
    </form>

    <div class="mt-8">
        <h3 class="text-xl font-semibold mb-4">Configured CDNs</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <?php $__currentLoopData = $cdns; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cdn): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="border rounded-lg p-4">
                    <h4 class="font-bold"><?php echo e($cdn->name); ?></h4>
                    <p class="text-gray-600">Provider: <?php echo e($cdn->provider); ?></p>
                    <div class="mt-4">
                        <button wire:click="editCDN(<?php echo e($cdn->id); ?>)" class="bg-yellow-500 hover:bg-yellow-700 text-white font-bold py-1 px-2 rounded mr-2">
                            Edit
                        </button>
                        <button wire:click="deleteCDN(<?php echo e($cdn->id); ?>)" class="bg-red-500 hover:bg-red-700 text-white font-bold py-1 px-2 rounded">
                            Delete
                        </button>
                    </div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>
</div><?php /**PATH /var/www/resources/views/livewire/distribution-management/cdn-configuration.blade.php ENDPATH**/ ?>