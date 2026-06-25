<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['align' => 'right', 'width' => '48', 'contentClasses' => '', 'dropdownClasses' => '']));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter((['align' => 'right', 'width' => '48', 'contentClasses' => '', 'dropdownClasses' => '']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars); ?>

<?php
$alignmentClasses = match ($align) {
    'left' => 'dropdown-align-left',
    'top' => 'dropdown-align-top',
    'none', 'false' => '',
    default => 'dropdown-align-right',
};

$width = match ($width) {
    '48' => 'dropdown-width-48',
    '60' => 'dropdown-width-60',
    default => 'dropdown-width-48',
};
?>

<div class="dropdown-container" x-data="{ open: false }" @click.away="open = false" @close.stop="open = false">
    <div @click="open = ! open">
        <?php echo e($trigger); ?>

    </div>

    <div x-show="open"
            x-transition:enter="dropdown-transition-enter"
            x-transition:enter-start="dropdown-transition-enter-start"
            x-transition:enter-end="dropdown-transition-enter-end"
            x-transition:leave="dropdown-transition-leave"
            x-transition:leave-start="dropdown-transition-leave-start"
            x-transition:leave-end="dropdown-transition-leave-end"
            class="dropdown-menu <?php echo e($width); ?> <?php echo e($alignmentClasses); ?> <?php echo e($dropdownClasses); ?>"
            style="display: none;"
            @click="open = false">
        <div class="dropdown-content <?php echo e($contentClasses); ?>">
            <?php echo e($content); ?>

        </div>
    </div>
</div>
<?php /**PATH /var/www/resources/views/components/dropdown.blade.php ENDPATH**/ ?>