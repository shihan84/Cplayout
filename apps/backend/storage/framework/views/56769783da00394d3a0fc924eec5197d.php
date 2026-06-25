<div class="bg-white shadow-md rounded-lg p-6">
    <h2 class="text-2xl font-semibold mb-4">Platform Connector</h2>

    <?php if(session()->has('message')): ?>
        <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-4" role="alert">
            <?php echo e(session('message')); ?>

        </div>
    <?php endif; ?>

    <form wire:submit.prevent="<?php echo e($editingPlatform ? 'updatePlatform' : 'savePlatform'); ?>">
        <div class="mb-4">
            <label for="name" class="block text-gray-700 font-bold mb-2">Platform Name</label>
            <input type="text" id="name" wire:model="newPlatform.name" class="w-full px-3 py-2 border rounded-lg">
            <?php $__errorArgs = ['newPlatform.name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="text-red-500"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>

        <div class="mb-4">
            <label for="type" class="block text-gray-700 font-bold mb-2">Platform Type</label>
            <input type="text" id="type" wire:model="newPlatform.type" class="w-full px-3 py-2 border rounded-lg">
            <?php $__errorArgs = ['newPlatform.type'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="text-red-500"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>

        <div class="mb-4">
            <label for="api_endpoint" class="block text-gray-700 font-bold mb-2">API Endpoint</label>
            <input type="text" id="api_endpoint" wire:model="newPlatform.api_endpoint" class="w-full px-3 py-2 border rounded-lg">
            <?php $__errorArgs = ['newPlatform.api_endpoint'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="text-red-500"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>

        <div class="mb-4">
            <label for="credentials" class="block text-gray-700 font-bold mb-2">API Credentials</label>
            <textarea id="credentials" wire:model="newPlatform.credentials" class="w-full px-3 py-2 border rounded-lg" rows="3"></textarea>
            <?php $__errorArgs = ['newPlatform.credentials'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="text-red-500"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>

        <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
            <?php echo e($editingPlatform ? 'Update Platform' : 'Add Platform'); ?>

        </button>
    </form>

    <div class="mt-8">
        <h3 class="text-xl font-semibold mb-4">Connected Platforms</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <?php $__currentLoopData = $platforms; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $platform): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="border rounded-lg p-4">
                    <h4 class="font-bold"><?php echo e($platform->name); ?></h4>
                    <p class="text-gray-600">Type: <?php echo e($platform->type); ?></p>
                    <p class="text-gray-600">Endpoint: <?php echo e($platform->api_endpoint); ?></p>
                    <div class="mt-4">
                        <button wire:click="editPlatform(<?php echo e($platform->id); ?>)" class="bg-yellow-500 hover:bg-yellow-700 text-white font-bold py-1 px-2 rounded mr-2">
                            Edit
                        </button>
                        <button wire:click="deletePlatform(<?php echo e($platform->id); ?>)" class="bg-red-500 hover:bg-red-700 text-white font-bold py-1 px-2 rounded">
                            Delete
                        </button>
                    </div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>
</div><?php /**PATH /var/www/resources/views/livewire/distribution-management/platform-connector.blade.php ENDPATH**/ ?>