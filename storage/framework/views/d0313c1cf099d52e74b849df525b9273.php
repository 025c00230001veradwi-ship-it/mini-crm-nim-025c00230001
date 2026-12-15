
<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['title' => null, 'flush' => false]));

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

foreach (array_filter((['title' => null, 'flush' => false]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<div <?php echo e($attributes->merge(['class' => 'card'])); ?>>
    <?php if($title): ?>
        <div class="card-header bg-white fw-semibold"><?php echo e($title); ?></div>
    <?php endif; ?>
    <?php if($flush): ?>
        <?php echo e($slot); ?>

    <?php else: ?>
        <div class="card-body"><?php echo e($slot); ?></div>
    <?php endif; ?>
    <?php if(isset($footer)): ?>
        <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2"><?php echo e($footer); ?></div>
    <?php endif; ?>
</div>
<?php /**PATH D:\Downloads\mini-crm-login-ui-updated-v2\mini-crm-login-ui-updated\resources\views/components/card.blade.php ENDPATH**/ ?>