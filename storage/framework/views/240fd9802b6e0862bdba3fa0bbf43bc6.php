
<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['show', 'edit', 'destroy', 'confirm' => 'Hapus data ini?', 'model' => null]));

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

foreach (array_filter((['show', 'edit', 'destroy', 'confirm' => 'Hapus data ini?', 'model' => null]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<td <?php echo e($attributes->merge(['class' => 'text-end text-nowrap'])); ?>>
    <a href="<?php echo e($show); ?>" class="btn btn-sm btn-outline-secondary" title="Lihat"><i class="bi bi-eye"></i></a>
    <?php if(! $model || auth()->user()->can('update', $model)): ?>
        <a href="<?php echo e($edit); ?>" class="btn btn-sm btn-outline-primary" title="Ubah"><i class="bi bi-pencil"></i></a>
    <?php endif; ?>
    <?php if(! $model || auth()->user()->can('delete', $model)): ?>
        <form action="<?php echo e($destroy); ?>" method="POST" class="d-inline" data-confirm="<?php echo e($confirm); ?>">
            <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
            <button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
        </form>
    <?php endif; ?>
</td>
<?php /**PATH D:\Downloads\mini-crm-login-ui-updated-v2\mini-crm-login-ui-updated\resources\views/components/row-actions.blade.php ENDPATH**/ ?>