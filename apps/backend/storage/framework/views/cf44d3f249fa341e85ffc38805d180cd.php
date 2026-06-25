<div class="container mx-auto px-4 py-8">
    <h2 class="text-2xl font-bold mb-4">Folder Management</h2>

    <div class="mb-4">
        <h3 class="text-lg font-semibold mb-2">
            <?php if($currentFolder): ?>
                <?php echo e($currentFolder->name); ?>

            <?php else: ?>
                Root Folder
            <?php endif; ?>
        </h3>
        <?php if($parentFolderId): ?>
            <button wire:click="navigateUp" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                Up to Parent Folder
            </button>
        <?php endif; ?>
    </div>

    <div class="mb-4">
        <h4 class="text-lg font-semibold mb-2">Create New Folder</h4>
        <form wire:submit.prevent="createFolder" class="flex items-center">
            <input wire:model="newFolderName" type="text" class="form-input mr-2" placeholder="New folder name">
            <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                Create Folder
            </button>
        </form>
        <?php $__errorArgs = ['newFolderName'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="text-red-500"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>

    <div class="mb-4">
        <h4 class="text-lg font-semibold mb-2">Folders</h4>
        <ul class="list-disc list-inside">
            <?php $__currentLoopData = $folders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $folder): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <li class="flex items-center justify-between py-2">
                    <span class="cursor-pointer" wire:click="navigateToFolder('<?php echo e($folder->id); ?>')">
                        <?php echo e($folder->name); ?>

                    </span>
                    <button wire:click="deleteFolder('<?php echo e($folder->id); ?>')" class="bg-red-500 hover:bg-red-700 text-white font-bold py-1 px-2 rounded text-sm">
                        Delete
                    </button>
                </li>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </ul>
    </div>
</div><?php /**PATH /var/www/resources/views/livewire/content-management/folder-management-component.blade.php ENDPATH**/ ?>