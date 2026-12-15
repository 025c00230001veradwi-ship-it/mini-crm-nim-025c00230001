<?php $__env->startSection('title', 'Pipeline'); ?>

<?php
    $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
    $stageColor = ['New' => 'var(--st-new)', 'Contacted' => 'var(--st-contacted)', 'Qualified' => 'var(--st-qualified)', 'Won' => 'var(--st-won)', 'Lost' => 'var(--st-lost)'];
?>

<?php $__env->startSection('content'); ?>
<div class="page-head">
    <div>
        <h2>Sales Pipeline</h2>
        <p>Drag &amp; drop kartu antar tahap untuk memindahkan stage, atau buka lead untuk detail &amp; follow-up.</p>
    </div>
    <div class="page-head-actions">
        <a href="<?php echo e(route('leads.index')); ?>" class="btn btn-outline-secondary bg-white"><i class="bi bi-list-ul me-1"></i>Tampilan Daftar</a>
        <a href="<?php echo e(route('leads.create')); ?>" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Tambah Lead</a>
    </div>
</div>

<div class="kanban" data-pipeline-board>
    <?php $__currentLoopData = $stages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $stage): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php $items = $leadsByStage->get($stage, collect()); ?>
        <section class="kan-col" data-stage="<?php echo e($stage); ?>" aria-label="Tahap <?php echo e($stage); ?>">
            <div class="kan-bar" style="background: <?php echo e($stageColor[$stage] ?? 'var(--crm-accent)'); ?>"></div>
            <div class="kan-head">
                <span class="fw-semibold"><?php echo e($stage); ?></span>
                <span class="badge rounded-pill text-bg-light border"><?php echo e($items->count()); ?></span>
            </div>
            <div class="small text-muted mb-2"><?php echo e($rp($items->sum('estimated_value'))); ?></div>

            <?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $lead): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <?php $canDrag = ! $lead->isClosed() || auth()->user()->isAdmin(); ?>
                <div class="kan-card" <?php if($canDrag): ?> draggable="true" data-lead-id="<?php echo e($lead->id); ?>" data-lead-stage="<?php echo e($lead->pipeline_status); ?>" data-status-url="<?php echo e(route('leads.status', $lead)); ?>" <?php endif; ?>>
                    <a href="<?php echo e(route('leads.show', $lead)); ?>"><?php echo e($lead->lead_title); ?></a>
                    <div class="small text-muted mt-1"><i class="bi bi-person me-1"></i><?php echo e($lead->contact->name); ?></div>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mt-2">
                        <span class="small fw-semibold"><?php echo e($rp($lead->estimated_value)); ?></span>
                        <?php if (isset($component)) { $__componentOriginal8c81617a70e11bcf247c4db924ab1b62 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8c81617a70e11bcf247c4db924ab1b62 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.status-badge','data' => ['prefix' => 'prio','value' => $lead->priority]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('status-badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['prefix' => 'prio','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($lead->priority)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal8c81617a70e11bcf247c4db924ab1b62)): ?>
<?php $attributes = $__attributesOriginal8c81617a70e11bcf247c4db924ab1b62; ?>
<?php unset($__attributesOriginal8c81617a70e11bcf247c4db924ab1b62); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal8c81617a70e11bcf247c4db924ab1b62)): ?>
<?php $component = $__componentOriginal8c81617a70e11bcf247c4db924ab1b62; ?>
<?php unset($__componentOriginal8c81617a70e11bcf247c4db924ab1b62); ?>
<?php endif; ?>
                    </div>
                    <?php if($lead->expected_close_date): ?>
                        <div class="small text-muted mt-1"><i class="bi bi-calendar3 me-1"></i>Target <?php echo e($lead->expected_close_date->format('d M Y')); ?></div>
                    <?php endif; ?>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <div class="text-center text-muted small py-4">Kosong</div>
            <?php endif; ?>
        </section>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>

<form id="pipelineMoveForm" method="POST" class="d-none">
    <?php echo csrf_field(); ?>
    <?php echo method_field('PATCH'); ?>
    <input type="hidden" name="pipeline_status" value="">
    <input type="hidden" name="lost_reason" value="">
</form>

<div class="modal fade" id="lostReasonModal" tabindex="-1" aria-labelledby="lostReasonModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="lostReasonForm" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="lostReasonModalLabel">Alasan Lead Lost</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <label for="pipelineLostReasonInput" class="form-label">Alasan Penolakan / Lost <span class="text-danger">*</span></label>
                <input id="pipelineLostReasonInput" type="text" class="form-control" placeholder="Contoh: Anggaran belum tersedia" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger">Simpan Lost</button>
            </div>
        </form>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.crm', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Downloads\mini-crm-login-ui-updated-v2\mini-crm-login-ui-updated\resources\views/leads/pipeline.blade.php ENDPATH**/ ?>