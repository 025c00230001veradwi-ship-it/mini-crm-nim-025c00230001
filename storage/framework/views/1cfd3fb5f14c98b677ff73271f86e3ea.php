<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="only light">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title><?php echo $__env->yieldContent('title', 'Mini CRM'); ?> · Mini CRM</title>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/crm.css']); ?>
</head>
<body>

<div class="crm-shell">
    <aside class="crm-sidebar" id="crmSidebar" aria-label="Navigasi utama">
        <a class="crm-brand" href="<?php echo e(route('dashboard')); ?>">
            <span class="crm-brand-mark">C</span>
            <span>Mini CRM</span>
        </a>
        <nav class="crm-nav">
            <?php $__currentLoopData = $menu; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$routeName, $label, $icon, $active]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <a href="<?php echo e(route($routeName)); ?>" class="crm-nav-link <?php echo e($active ? 'active' : ''); ?>" <?php if($active): ?> aria-current="page" <?php endif; ?>>
                    <i class="bi <?php echo e($icon); ?>"></i><span><?php echo e($label); ?></span>
                </a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </nav>
        <div class="crm-sidebar-foot">
            <div class="small text-white-50">Masuk sebagai</div>
            <div class="fw-semibold text-white"><?php echo e($authUser->name); ?></div>
            <span class="badge crm-role"><?php echo e(ucfirst($authUser->role)); ?></span>
        </div>
    </aside>
    <div class="crm-backdrop" id="crmBackdrop"></div>

    <div class="crm-main">
        <header class="crm-topbar">
            <button class="btn btn-light border-0 d-lg-none" id="crmMenuBtn" type="button" aria-label="Buka menu" aria-controls="crmSidebar" aria-expanded="false">
                <i class="bi bi-list fs-5"></i>
            </button>
            <h1 class="crm-page-title"><?php echo $__env->yieldContent('title', 'Mini CRM'); ?></h1>

            <div class="ms-auto d-flex align-items-center gap-2 flex-shrink-0">
                <div class="dropdown">
                    <button class="btn btn-light border-0 position-relative" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-label="Pengingat follow-up">
                        <i class="bi bi-bell fs-5"></i>
                        <?php if($reminderCount > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"><?php echo e($reminderCount > 9 ? '9+' : $reminderCount); ?></span>
                        <?php endif; ?>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end crm-reminder p-0">
                        <div class="px-3 py-2 border-bottom fw-semibold">Reminder Follow Up</div>
                        <?php $__empty_1 = true; $__currentLoopData = $reminders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $reminder): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <a href="<?php echo e(route('leads.show', $reminder->lead_id)); ?>" class="dropdown-item py-2 text-wrap">
                                <div class="small fw-semibold"><?php echo e($reminder->lead->contact->name); ?></div>
                                <div class="small text-muted"><?php echo e($reminder->next_action ?? 'Tindak lanjut'); ?></div>
                                <div class="small <?php echo e($reminder->isOverdue() ? 'text-danger' : 'text-primary'); ?>">
                                    <i class="bi <?php echo e($reminder->isOverdue() ? 'bi-exclamation-circle' : 'bi-clock'); ?>"></i>
                                    <?php echo e($reminder->next_followup_at->format('d M Y H:i')); ?><?php echo e($reminder->isOverdue() ? ' · terlambat' : ''); ?><?php if($reminder->isReminderActive() && ! $reminder->isOverdue()): ?> · <strong>segera</strong><?php endif; ?>
                                </div>
                            </a>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <div class="px-3 py-4 text-center text-muted small">Tidak ada reminder baru</div>
                        <?php endif; ?>
                        <a href="<?php echo e(route('follow-ups.index', ['tab' => 'today'])); ?>" class="dropdown-item text-center small text-primary border-top py-2">Lihat semua</a>
                    </div>
                </div>

                <div class="dropdown">
                    <button class="btn btn-light border-0 d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-label="Menu akun">
                        <span class="crm-avatar"><?php echo e($initial); ?></span>
                        <span class="text-start d-none d-sm-block lh-sm">
                            <span class="d-block fw-semibold small"><?php echo e($authUser->name); ?></span>
                            <span class="d-block text-muted small-role"><?php echo e(ucfirst($authUser->role)); ?></span>
                        </span>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end">
                        <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#changePasswordModal">
                            <i class="bi bi-key me-2"></i>Ubah Password
                        </button>
                        <div class="dropdown-divider"></div>
                        <form method="POST" action="<?php echo e(route('logout')); ?>">
                            <?php echo csrf_field(); ?>
                            <button class="dropdown-item"><i class="bi bi-box-arrow-right me-2"></i>Keluar</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="crm-content">
            <?php if(session('success')): ?>
                <div class="alert alert-success d-flex align-items-center gap-2 border-0 shadow-sm" role="alert">
                    <i class="bi bi-check-circle-fill"></i><div><?php echo e(session('success')); ?></div>
                </div>
            <?php endif; ?>
            <?php if(session('error')): ?>
                <div class="alert alert-danger d-flex align-items-center gap-2 border-0 shadow-sm" role="alert">
                    <i class="bi bi-exclamation-triangle-fill"></i><div><?php echo e(session('error')); ?></div>
                </div>
            <?php endif; ?>

            <?php echo $__env->yieldContent('content'); ?>
        </main>
    </div>
</div>

<?php echo $__env->yieldPushContent('scripts'); ?>
<div class="modal fade" id="changePasswordModal" tabindex="-1" aria-labelledby="changePasswordModalLabel" aria-hidden="true" <?php if($errors->updatePassword->any()): ?> data-auto-open-modal <?php endif; ?>>
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="<?php echo e(route('password.update')); ?>" class="modal-content">
            <?php echo csrf_field(); ?>
            <?php echo method_field('PUT'); ?>
            <div class="modal-header">
                <h5 class="modal-title" id="changePasswordModalLabel">Ubah Password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="current_password" class="form-label">Password Saat Ini</label>
                    <input id="current_password" name="current_password" type="password" class="form-control <?php $__errorArgs = ['current_password', 'updatePassword'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" required autocomplete="current-password">
                    <?php $__errorArgs = ['current_password', 'updatePassword'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="invalid-feedback"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                <div class="mb-3">
                    <label for="new_password" class="form-label">Password Baru</label>
                    <input id="new_password" name="password" type="password" class="form-control <?php $__errorArgs = ['password', 'updatePassword'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" minlength="8" required autocomplete="new-password">
                    <?php $__errorArgs = ['password', 'updatePassword'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="invalid-feedback"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                <div class="mb-0">
                    <label for="new_password_confirmation" class="form-label">Konfirmasi Password Baru</label>
                    <input id="new_password_confirmation" name="password_confirmation" type="password" class="form-control" minlength="8" required autocomplete="new-password">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Password</button>
            </div>
        </form>
    </div>
</div>
<?php echo app('Illuminate\Foundation\Vite')(['resources/js/crm.js']); ?>
</body>
</html>
<?php /**PATH D:\Downloads\mini-crm-login-ui-updated-v2\mini-crm-login-ui-updated\resources\views/layouts/crm.blade.php ENDPATH**/ ?>