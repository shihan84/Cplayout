<div class="p-6 bg-white rounded-lg shadow-md">
    <form wire:submit.prevent="cloneChannel" class="space-y-4">
        <div>
            <label for="newChannelName" class="block text-sm font-medium text-gray-700">New Channel Name</label>
            <input type="text" id="newChannelName" wire:model="newChannelName" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
            <?php $__errorArgs = ['newChannelName'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="text-red-500 text-sm"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>

        <div class="flex items-center">
            <input type="checkbox" id="cloneBranding" wire:model="cloneBranding" class="h-4 w-4 text-indigo-600 border-gray-300 rounded">
            <label for="cloneBranding" class="ml-2 block text-sm text-gray-900">Clone Branding</label>
        </div>

        <div class="flex items-center">
            <input type="checkbox" id="cloneSchedule" wire:model="cloneSchedule" class="h-4 w-4 text-indigo-600 border-gray-300 rounded">
            <label for="cloneSchedule" class="ml-2 block text-sm text-gray-900">Clone Schedule</label>
        </div>

        <div class="flex items-center">
            <input type="checkbox" id="cloneContent" wire:model="cloneContent" class="h-4 w-4 text-indigo-600 border-gray-300 rounded">
            <label for="cloneContent" class="ml-2 block text-sm text-gray-900">Clone Content</label>
        </div>

        <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">Clone Channel</button>
    </form>
</div><?php /**PATH /var/www/resources/views/livewire/channel-management/selective-clone.blade.php ENDPATH**/ ?>