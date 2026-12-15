<?php $__env->startSection('title', 'Follow Up'); ?>

<?php
    $tabs = ['all' => 'Semua', 'overdue' => 'Terlambat', 'today' => 'Hari Ini', 'upcoming' => 'Akan Datang'];
    $channelIcon = ['Phone' => 'bi-telephone', 'WhatsApp' => 'bi-whatsapp', 'Email' => 'bi-envelope', 'Meeting' => 'bi-people'];
    $filterQuery = array_filter(['channel' => $channel, 'from' => $from, 'to' => $to]);
?>

<?php $__env->startSection('content'); ?>
<div class="page-head">
    <div>
        <h2>Follow Up</h2>
        <p>Riwayat aktivitas dan jadwal tindak lanjut ke lead. Untuk menambah catatan, buka halaman lead terkait.</p>
    </div>
    <div class="page-head-actions">
        <a href="<?php echo e(route('leads.index')); ?>" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Catat dari Lead</a>
    </div>
</div>

<div class="tabs-pill">
    <?php $__currentLoopData = $tabs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <a href="<?php echo e(route('follow-ups.index', ['tab' => $key] + $filterQuery)); ?>" class="<?php echo e($tab === $key ? 'active' : ''); ?>">
            <?php echo e($label); ?> <span class="count"><?php echo e($counts[$key]); ?></span>
        </a>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="<?php echo e(route('follow-ups.index')); ?>" class="row g-2 align-items-end">
            <input type="hidden" name="tab" value="<?php echo e($tab); ?>">
            <div class="col-6 col-md-3">
                <label class="form-label small fw-semibold">Kanal</label>
                <select name="channel" class="form-select">
                    <option value="">Semua kanal</option>
                    <?php $__currentLoopData = $channels; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $channelName): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($channelName); ?>" <?php if($channel === $channelName): echo 'selected'; endif; ?>><?php echo e($channelName); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
            <div class="col-6 col-md-3"><label class="form-label small fw-semibold">Aktivitas dari</label><input type="date" name="from" value="<?php echo e($from); ?>" class="form-control"></div>
            <div class="col-6 col-md-3"><label class="form-label small fw-semibold">Aktivitas sampai</label><input type="date" name="to" value="<?php echo e($to); ?>" class="form-control"></div>
            <div class="col-auto"><button class="btn btn-primary">Filter</button></div>
            <?php if($filterQuery): ?><div class="col-auto"><a href="<?php echo e(route('follow-ups.index', ['tab' => $tab])); ?>" class="btn btn-outline-secondary">Reset</a></div><?php endif; ?>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Waktu</th><th>Lead</th><th>Kanal</th><th>Ringkasan</th><th>Berikutnya</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $followUps; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $followUp): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <?php
                    $next = $followUp->next_followup_at;
                    $late = $next && $next->lt(now()->startOfDay()) && ! $followUp->lead->isClosed();
                ?>
                <tr>
                    <td class="text-nowrap small"><?php echo e($followUp->activity_datetime->format('d M Y')); ?><div class="text-muted"><?php echo e($followUp->activity_datetime->format('H:i')); ?></div></td>
                    <td>
                        <a href="<?php echo e(route('leads.show', $followUp->lead)); ?>" class="fw-semibold text-decoration-none text-reset"><?php echo e($followUp->lead->lead_title); ?></a>
                        <div class="small text-muted"><?php echo e($followUp->lead->contact->name); ?></div>
                    </td>
                    <td class="text-nowrap"><i class="bi <?php echo e($channelIcon[$followUp->channel?->value] ?? 'bi-chat'); ?> me-1 text-muted"></i><?php echo e($followUp->channel?->value); ?></td>
                    <td class="small cell-summary"><?php echo e(\Illuminate\Support\Str::limit($followUp->activity_summary, 110)); ?></td>
                    <td class="text-nowrap small">
                        <?php if($next): ?>
                            <span class="<?php echo e($late ? 'text-danger fw-semibold' : ''); ?>"><?php echo e($next->format('d M Y, H:i')); ?></span>
                            <?php if($late): ?><div class="text-danger">Terlambat</div><?php endif; ?>
                            <?php if($followUp->next_action): ?><div class="text-muted"><?php echo e($followUp->next_action); ?></div><?php endif; ?>
                        <?php else: ?>
                            <span class="text-muted">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end text-nowrap">
                        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('update', $followUp)): ?><a href="<?php echo e(route('follow-ups.edit', $followUp)); ?>" class="btn btn-sm btn-outline-primary" title="Ubah"><i class="bi bi-pencil"></i></a><?php endif; ?>
                        <form action="<?php echo e(route('follow-ups.destroy', $followUp)); ?>" method="POST" class="d-inline" data-confirm="Hapus catatan ini?">
                            <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
                            <button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="6"><div class="empty-state"><i class="bi bi-calendar2-check"></i>Tidak ada follow-up pada tampilan ini.</div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if($followUps->total() > 0): ?>
        <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <small class="text-muted">Menampilkan <?php echo e($followUps->firstItem()); ?>-<?php echo e($followUps->lastItem()); ?> dari <?php echo e($followUps->total()); ?> catatan</small>
            <?php echo e($followUps->links()); ?>

        </div>
    <?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.crm', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Downloads\mini-crm-login-ui-updated-v2\mini-crm-login-ui-updated\resources\views/follow-ups/index.blade.php ENDPATH**/ ?>