<?php $__env->startSection('title', 'Ubah Follow-up'); ?>

<?php $__env->startSection('content'); ?>
<h4 class="mb-3">Ubah Follow-up: <?php echo e($followUp->lead->lead_title); ?></h4>
<div class="card card-body shadow-sm">
    <?php echo $__env->make('follow-ups._form', [
        'followUp' => $followUp,
        'action' => route('follow-ups.update', $followUp),
    ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</div>
<a href="<?php echo e(route('leads.show', $followUp->lead)); ?>" class="btn btn-link mt-3">Kembali ke lead</a>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.crm', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Downloads\mini-crm-login-ui-updated-v2\mini-crm-login-ui-updated\resources\views/follow-ups/edit.blade.php ENDPATH**/ ?>