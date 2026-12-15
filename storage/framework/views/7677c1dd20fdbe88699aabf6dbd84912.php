<?php $__env->startSection('title', 'Pengguna'); ?>

<?php $__env->startSection('content'); ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h4 class="mb-0">Pengguna</h4>
    <a href="<?php echo e(route('users.create')); ?>" class="btn btn-primary btn-sm">+ Tambah Akun Sales</a>
</div>

<div class="card shadow-sm"><div class="table-responsive">
<table class="table table-hover align-middle mb-0">
    <thead class="table-light"><tr><th>Nama</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
    <tbody>
    <?php $__currentLoopData = $users; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $user): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <tr>
            <td><?php echo e($user->name); ?></td>
            <td><?php echo e($user->username ?? '-'); ?></td>
            <td><?php echo e($user->email); ?></td>
            <td><?php echo e(ucfirst($user->role)); ?></td>
            <td><span class="badge <?php echo e($user->account_status === 'aktif' ? 'bg-success' : 'bg-secondary'); ?>"><?php echo e($user->account_status); ?></span></td>
            <td class="text-end text-nowrap">
                <a href="<?php echo e(route('users.edit', $user)); ?>" class="btn btn-sm btn-outline-primary">Ubah</a>
                <?php if($user->id !== auth()->id()): ?>
                    <form action="<?php echo e(route('users.destroy', $user)); ?>" method="POST" class="d-inline" data-confirm="Hapus akun ini?">
                        <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
                        <button class="btn btn-sm btn-outline-danger">Hapus</button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </tbody>
</table>
</div></div>
<div class="mt-3"><?php echo e($users->links()); ?></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.crm', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Downloads\mini-crm-login-ui-updated-v2\mini-crm-login-ui-updated\resources\views/users/index.blade.php ENDPATH**/ ?>