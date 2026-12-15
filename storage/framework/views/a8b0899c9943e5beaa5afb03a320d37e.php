
<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['headers' => [], 'empty' => false, 'emptyText' => 'Belum ada data.', 'icon' => 'bi-inbox']));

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

foreach (array_filter((['headers' => [], 'empty' => false, 'emptyText' => 'Belum ada data.', 'icon' => 'bi-inbox']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<div class="table-responsive">
    <table <?php echo e($attributes->merge(['class' => 'table table-hover align-middle mb-0'])); ?>>
        <thead>
            <tr>
                <?php $__currentLoopData = $headers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $header): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php
                        $end = str_starts_with($header, '>');
                        $label = ltrim($header, '>');
                        $secondary = str_starts_with($label, '~');
                        $label = ltrim($label, '~');
                    ?>
                    <th class="<?php echo \Illuminate\Support\Arr::toCssClasses(['text-end' => $end, 'd-none d-md-table-cell' => $secondary]); ?>"><?php echo e($label); ?></th>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tr>
        </thead>
        <tbody>
            <?php if($empty): ?>
                <tr><td colspan="<?php echo e(count($headers)); ?>"><div class="empty-state"><i class="bi <?php echo e($icon); ?>"></i><?php echo e($emptyText); ?></div></td></tr>
            <?php else: ?>
                <?php echo e($slot); ?>

            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php /**PATH D:\Downloads\mini-crm-login-ui-updated-v2\mini-crm-login-ui-updated\resources\views/components/table.blade.php ENDPATH**/ ?>