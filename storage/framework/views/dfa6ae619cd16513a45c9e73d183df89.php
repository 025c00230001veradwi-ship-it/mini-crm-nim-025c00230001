
<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['label', 'value', 'sub' => null, 'icon' => 'bi-circle', 'tone' => 'tone-slate', 'href' => null, 'active' => false]));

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

foreach (array_filter((['label', 'value', 'sub' => null, 'icon' => 'bi-circle', 'tone' => 'tone-slate', 'href' => null, 'active' => false]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<?php $tag = $href ? 'a' : 'div'; ?>
<<?php echo e($tag); ?> <?php if($href): ?> href="<?php echo e($href); ?>" <?php endif; ?> <?php echo e($attributes->class(['stat-card', 'is-active' => $active])); ?>>
    <span class="stat-label"><?php echo e($label); ?></span>
    <span class="stat-icon <?php echo e($tone); ?>" aria-hidden="true"><i class="bi <?php echo e($icon); ?>"></i></span>
    <span class="stat-value"><?php echo e($value); ?></span>
    <?php if($sub !== null): ?><span class="stat-sub"><?php echo e($sub); ?></span><?php endif; ?>
</<?php echo e($tag); ?>>
<?php /**PATH D:\Downloads\mini-crm-login-ui-updated-v2\mini-crm-login-ui-updated\resources\views/components/stat-card.blade.php ENDPATH**/ ?>