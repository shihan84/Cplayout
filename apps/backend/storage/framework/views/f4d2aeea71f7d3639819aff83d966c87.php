<div>
    <h2 class="text-2xl font-bold mb-4">Stream Recorder</h2>

    <?php if($activeStreams->isEmpty()): ?>
        <p class="text-gray-500">No active streams available for recording.</p>
    <?php else: ?>
        <div class="mb-4">
            <label for="streamSelect" class="block text-sm font-medium text-gray-700">Select Stream to Record</label>
            <select id="streamSelect" wire:model="selectedStreamId" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">
                <option value="">Select a stream</option>
                <?php $__currentLoopData = $activeStreams; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $stream): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($stream->id); ?>"><?php echo e($stream->title); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>

        <div class="mb-6">
            <?php if($isRecording): ?>
                <button wire:click="stopRecording" class="inline-flex items-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700 active:bg-red-900 focus:outline-none focus:border-red-900 focus:ring focus:ring-red-300 disabled:opacity-25 transition">
                    Stop Recording
                </button>
            <?php else: ?>
                <button wire:click="startRecording" class="inline-flex items-center px-4 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-700 active:bg-green-900 focus:outline-none focus:border-green-900 focus:ring focus:ring-green-300 disabled:opacity-25 transition" <?php if(!$selectedStreamId): ?> disabled <?php endif; ?>>
                    Start Recording
                </button>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <h3 class="text-xl font-semibold mb-2">Recordings</h3>
    <?php if($recordings->isEmpty()): ?>
        <p class="text-gray-500">No recordings available.</p>
    <?php else: ?>
        <div class="space-y-4">
            <?php $__currentLoopData = $recordings; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $recording): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="bg-white shadow overflow-hidden sm:rounded-lg">
                    <div class="px-4 py-5 sm:px-6 flex justify-between items-center">
                        <div>
                            <h4 class="text-lg leading-6 font-medium text-gray-900"><?php echo e($recording->liveStream->title); ?></h4>
                            <p class="mt-1 max-w-2xl text-sm text-gray-500">
                                Recorded on: <?php echo e($recording->created_at->format('M d, Y H:i')); ?>

                            </p>
                            <p class="mt-1 max-w-2xl text-sm text-gray-500">
                                Status: <?php echo e(ucfirst($recording->status)); ?>

                            </p>
                        </div>
                        <div>
                            <?php if(!$recording->added_to_vod): ?>
                                <button wire:click="addToVOD(<?php echo e($recording->id); ?>)" class="inline-flex items-center px-3 py-1 border border-transparent text-xs leading-4 font-medium rounded-md text-indigo-700 bg-indigo-100 hover:bg-indigo-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                    Add to VOD
                                </button>
                            <?php else: ?>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                    Added to VOD
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    <?php endif; ?>

    <div x-data="{ show: false, message: '' }" x-show="show" x-init="
        window.Livewire.find('<?php echo e($_instance->getId()); ?>').on('recording-started', () => { show = true; message = 'Recording started successfully.'; setTimeout(() => show = false, 3000) })
        window.Livewire.find('<?php echo e($_instance->getId()); ?>').on('recording-stopped', () => { show = true; message = 'Recording stopped successfully.'; setTimeout(() => show = false, 3000) })
        window.Livewire.find('<?php echo e($_instance->getId()); ?>').on('added-to-vod', () => { show = true; message = 'Recording added to VOD library.'; setTimeout(() => show = false, 3000) })
    " class="mt-4">
        <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4" role="alert">
            <p class="font-bold">Success!</p>
            <p x-text="message"></p>
        </div>
    </div>
</div><?php /**PATH /var/www/resources/views/livewire/live-streaming/stream-recorder.blade.php ENDPATH**/ ?>