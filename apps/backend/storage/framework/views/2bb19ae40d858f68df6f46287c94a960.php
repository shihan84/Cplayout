<div class="container mx-auto px-4 py-8">
    <h2 class="text-2xl font-bold mb-4">Content Preview</h2>

    <div class="mb-4">
        <h3 class="text-lg font-semibold mb-2"><?php echo e($media->file_name); ?></h3>
        <p class="text-gray-600">Type: <?php echo e($media->file_type); ?></p>
    </div>

    <div class="mb-4">
        <?php switch($this->mediaType):
            case ('video'): ?>
                <video controls class="w-full max-w-2xl mx-auto">
                    <source src="<?php echo e($media->storage_url); ?>" type="<?php echo e($media->file_type); ?>">
                    Your browser does not support the video tag.
                </video>
                <?php break; ?>

            <?php case ('audio'): ?>
                <audio controls class="w-full max-w-2xl mx-auto">
                    <source src="<?php echo e($media->storage_url); ?>" type="<?php echo e($media->file_type); ?>">
                    Your browser does not support the audio tag.
                </audio>
                <?php break; ?>

            <?php case ('image'): ?>
                <img src="<?php echo e($media->storage_url); ?>" alt="<?php echo e($media->file_name); ?>" class="max-w-full h-auto mx-auto">
                <?php break; ?>

            <?php default: ?>
                <p class="text-red-500">Preview not available for this file type.</p>
        <?php endswitch; ?>
    </div>

    <div class="mt-4">
        <a href="<?php echo e($media->storage_url); ?>" target="_blank" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
            Open in New Tab
        </a>
    </div>
</div><?php /**PATH /var/www/resources/views/livewire/content-management/content-preview-component.blade.php ENDPATH**/ ?>