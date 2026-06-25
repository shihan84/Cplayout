<div class="container mx-auto px-4 py-8">
    <h2 class="text-2xl font-bold mb-4">Content Tagging</h2>

    <div class="mb-4">
        <h3 class="text-lg font-semibold mb-2">Current Tags</h3>
        <div class="flex flex-wrap gap-2">
            <?php $__currentLoopData = $allTags; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tag): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <button
                    wire:click="toggleTag(<?php echo e($tag->id); ?>)"
                    class="px-3 py-1 rounded-full text-sm font-semibold <?php echo e(in_array($tag->id, $selectedTags) ? 'bg-blue-500 text-white' : 'bg-gray-200 text-gray-700'); ?>"
                >
                    <?php echo e($tag->name); ?>

                </button>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>

    <div class="mb-4">
        <h3 class="text-lg font-semibold mb-2">Create New Tag</h3>
        <form wire:submit.prevent="createTag" class="flex items-center gap-2">
            <input
                type="text"
                wire:model="newTag"
                placeholder="New tag name"
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50"
            >
            <select
                wire:model="parentTag"
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50"
            >
                <option value="">No parent</option>
                <?php $__currentLoopData = $allTags; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tag): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($tag->id); ?>"><?php echo e($tag->name); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <button type="submit" class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
                Create Tag
            </button>
        </form>
        <?php $__errorArgs = ['newTag'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="text-red-500 text-sm"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>

    <div class="mb-4">
        <h3 class="text-lg font-semibold mb-2">Manage Tags</h3>
        <ul class="list-disc list-inside">
            <?php $__currentLoopData = $allTags; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tag): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <li class="flex items-center justify-between py-1">
                    <span><?php echo e($tag->name); ?> <?php echo e($tag->parent ? '(Child of ' . $tag->parent->name . ')' : ''); ?></span>
                    <button
                        wire:click="deleteTag(<?php echo e($tag->id); ?>)"
                        class="bg-red-500 hover:bg-red-700 text-white font-bold py-1 px-2 rounded text-sm"
                    >
                        Delete
                    </button>
                </li>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </ul>
    </div>
</div><?php /**PATH /var/www/resources/views/livewire/content-management/content-tagging-component.blade.php ENDPATH**/ ?>