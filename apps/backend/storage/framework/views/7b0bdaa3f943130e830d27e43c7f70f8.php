<div class="container mx-auto px-4 py-8">
    <h2 class="text-2xl font-bold mb-4">Playlist Management</h2>

    <div class="mb-4">
        <h3 class="text-lg font-semibold mb-2">Create New Playlist</h3>
        <form wire:submit.prevent="createPlaylist" class="space-y-2">
            <input wire:model="newPlaylistName" type="text" class="form-input w-full" placeholder="Playlist name">
            <?php $__errorArgs = ['newPlaylistName'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <span class="text-red-500"><?php echo e($message); ?></span> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            <textarea wire:model="newPlaylistDescription" class="form-textarea w-full" placeholder="Playlist description"></textarea>
            <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                Create Playlist
            </button>
        </form>
    </div>

    <div class="mb-4">
        <h3 class="text-lg font-semibold mb-2">Your Playlists</h3>
        <ul class="space-y-2">
            <?php $__currentLoopData = $playlists; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $playlist): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <li class="flex items-center justify-between">
                    <span class="cursor-pointer" wire:click="selectPlaylist('<?php echo e($playlist->id); ?>')">
                        <?php echo e($playlist->name); ?>

                    </span>
                    <button wire:click="deletePlaylist('<?php echo e($playlist->id); ?>')" class="bg-red-500 hover:bg-red-700 text-white font-bold py-1 px-2 rounded text-sm">
                        Delete
                    </button>
                </li>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </ul>
    </div>

    <?php if($currentPlaylist): ?>
        <div class="mb-4">
            <h3 class="text-lg font-semibold mb-2"><?php echo e($currentPlaylist->name); ?> - Media</h3>
            <ul wire:sortable="updateMediaOrder" class="space-y-2">
                <?php $__currentLoopData = $currentPlaylist->media; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $media): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li wire:sortable.item="<?php echo e($media->id); ?>" wire:key="media-<?php echo e($media->id); ?>" class="flex items-center justify-between bg-gray-100 p-2">
                        <span wire:sortable.handle class="cursor-move"><?php echo e($media->file_name); ?></span>
                        <button wire:click="removeMediaFromPlaylist('<?php echo e($media->id); ?>')" class="bg-red-500 hover:bg-red-700 text-white font-bold py-1 px-2 rounded text-sm">
                            Remove
                        </button>
                    </li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
        </div>

        <div class="mb-4">
            <h3 class="text-lg font-semibold mb-2">Available Media</h3>
            <ul class="space-y-2">
                <?php $__currentLoopData = $availableMedia; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $media): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php if(!$currentPlaylist->media->contains($media->id)): ?>
                        <li class="flex items-center justify-between bg-gray-100 p-2">
                            <span><?php echo e($media->file_name); ?></span>
                            <button wire:click="addMediaToPlaylist('<?php echo e($media->id); ?>')" class="bg-green-500 hover:bg-green-700 text-white font-bold py-1 px-2 rounded text-sm">
                                Add to Playlist
                            </button>
                        </li>
                    <?php endif; ?>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
        </div>
    <?php endif; ?>
</div><?php /**PATH /var/www/resources/views/livewire/content-management/playlist-management-component.blade.php ENDPATH**/ ?>