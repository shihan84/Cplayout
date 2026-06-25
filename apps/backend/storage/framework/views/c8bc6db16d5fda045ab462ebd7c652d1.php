<div>
    <h2 class="text-2xl font-bold mb-4">Live Monitoring Dashboard</h2>

    <?php if($activeStreams->isEmpty()): ?>
        <p class="text-gray-500">No active streams at the moment.</p>
    <?php else: ?>
        <div class="mb-4">
            <label for="streamSelect" class="block text-sm font-medium text-gray-700">Select Stream</label>
            <select id="streamSelect" wire:model="selectedStreamId" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">
                <?php $__currentLoopData = $activeStreams; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $stream): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($stream->id); ?>"><?php echo e($stream->title); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>

        <?php if($selectedStreamId): ?>
            <div class="grid grid-cols-2 gap-4">
                <div class="bg-white shadow rounded-lg p-4">
                    <h3 class="text-lg font-semibold mb-2">Bitrate</h3>
                    <p class="text-3xl font-bold"><?php echo e($streamMetrics['bitrate']); ?> kbps</p>
                </div>
                <div class="bg-white shadow rounded-lg p-4">
                    <h3 class="text-lg font-semibold mb-2">Frame Rate</h3>
                    <p class="text-3xl font-bold"><?php echo e($streamMetrics['framerate']); ?> fps</p>
                </div>
                <div class="bg-white shadow rounded-lg p-4">
                    <h3 class="text-lg font-semibold mb-2">Latency</h3>
                    <p class="text-3xl font-bold"><?php echo e($streamMetrics['latency']); ?> s</p>
                </div>
                <div class="bg-white shadow rounded-lg p-4">
                    <h3 class="text-lg font-semibold mb-2">Errors</h3>
                    <p class="text-3xl font-bold"><?php echo e($streamMetrics['errors']); ?></p>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div><?php /**PATH /var/www/resources/views/livewire/live-streaming/live-monitoring-dashboard.blade.php ENDPATH**/ ?>