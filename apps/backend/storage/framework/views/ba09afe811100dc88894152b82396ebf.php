<div class="p-6 bg-white rounded-lg shadow-md">
    <form wire:submit.prevent="saveInterfaceSettings" class="space-y-4">
        <div>
            <label for="uiSettings[theme]" class="block text-sm font-medium text-gray-700">Theme</label>
            <input type="text" id="uiSettings[theme]" wire:model="uiSettings.theme" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
            <?php $__errorArgs = ['uiSettings.theme'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="text-red-500 text-sm"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>

        <div>
            <label for="uiSettings[layout]" class="block text-sm font-medium text-gray-700">Layout</label>
            <input type="text" id="uiSettings[layout]" wire:model="uiSettings.layout" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
            <?php $__errorArgs = ['uiSettings.layout'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="text-red-500 text-sm"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>

        <button type="submit" class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">Save Interface Settings</button>
    </form>
</div><?php /**PATH /var/www/resources/views/livewire/channel-management/customize-interface.blade.php ENDPATH**/ ?>