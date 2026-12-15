<?php $__env->startSection('title', 'Jejak Audit'); ?>

<?php $__env->startSection('content'); ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h4 mb-0">Jejak Audit</h1>
    <form method="GET" class="d-flex flex-wrap gap-2">
        <select name="type" class="form-select form-select-sm" aria-label="Entitas">
            <option value="">Semua entitas</option>
            <?php $__currentLoopData = $types; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($t); ?>" <?php if($type === $t): echo 'selected'; endif; ?>><?php echo e($t); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
        <select name="action" class="form-select form-select-sm" aria-label="Aksi">
            <option value="">Semua aksi</option>
            <?php $__currentLoopData = ['created' => 'Dibuat', 'updated' => 'Diubah', 'deleted' => 'Dihapus']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($value); ?>" <?php if($action === $value): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
        <button class="btn btn-sm btn-primary">Terapkan</button>
    </form>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Entitas</th><th>Deskripsi</th><th>IP</th></tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $logs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $log): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td class="text-nowrap small"><?php echo e($log->created_at?->format('d M Y H:i:s')); ?></td>
                        <td><?php echo e($log->user?->name ?? 'Sistem'); ?></td>
                        <td><span class="badge text-bg-secondary"><?php echo e($log->action); ?></span></td>
                        <td><?php echo e($log->model_type); ?> <span class="text-muted">#<?php echo e($log->model_id); ?></span></td>
                        <td class="small"><?php echo e($log->description); ?></td>
                        <td class="small text-muted"><?php echo e($log->ip_address); ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada catatan audit.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3"><?php echo e($logs->links()); ?></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.crm', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Downloads\mini-crm-login-ui-updated-v2\mini-crm-login-ui-updated\resources\views/admin/audit-logs/index.blade.php ENDPATH**/ ?>