<?php $__env->startSection('title', $lead->lead_title); ?>

<?php $__env->startSection('content'); ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h4 class="mb-0"><?php echo e($lead->lead_title); ?> <small class="text-muted"><?php echo e($lead->lead_code); ?></small></h4>
    <div class="d-flex flex-wrap gap-2">
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('update', $lead)): ?>
            <a href="<?php echo e(route('leads.edit', $lead)); ?>" class="btn btn-sm btn-primary">Ubah</a>
        <?php endif; ?>
        <a href="<?php echo e(route('leads.index')); ?>" class="btn btn-sm btn-outline-secondary">Kembali</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <?php if (isset($component)) { $__componentOriginal53747ceb358d30c0105769f8471417f6 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal53747ceb358d30c0105769f8471417f6 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.card','data' => ['class' => 'shadow-sm mb-3']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'shadow-sm mb-3']); ?><div class="row g-2">
            <div class="col-md-6"><small class="text-muted d-block">Customer</small><?php echo e($lead->contact->name); ?></div>
            <div class="col-md-6"><small class="text-muted d-block">Sales</small><?php echo e($lead->assignedSales?->name ?? '-'); ?></div>
            <div class="col-md-6"><small class="text-muted d-block">Produk / Layanan</small><?php echo e($lead->product_or_service ?? '-'); ?></div>
            <div class="col-md-6"><small class="text-muted d-block">Prioritas</small><?php if (isset($component)) { $__componentOriginal8c81617a70e11bcf247c4db924ab1b62 = $component; } ?>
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
<?php endif; ?></div>
            <div class="col-md-6"><small class="text-muted d-block">Estimasi Nilai</small>Rp <?php echo e(number_format($lead->estimated_value, 0, ',', '.')); ?></div>
            <div class="col-md-6"><small class="text-muted d-block">Perkiraan Tutup</small><?php echo e($lead->expected_close_date?->format('d M Y') ?? '-'); ?></div>
            <div class="col-12"><small class="text-muted d-block">Kebutuhan</small><?php echo e($lead->requirement ?? '-'); ?></div>
            <?php if($lead->pipeline_status === 'Lost'): ?>
                <div class="col-12 text-danger"><small class="d-block">Alasan Lost</small><?php echo e($lead->lost_reason); ?></div>
            <?php endif; ?>
        </div> <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal53747ceb358d30c0105769f8471417f6)): ?>
<?php $attributes = $__attributesOriginal53747ceb358d30c0105769f8471417f6; ?>
<?php unset($__attributesOriginal53747ceb358d30c0105769f8471417f6); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal53747ceb358d30c0105769f8471417f6)): ?>
<?php $component = $__componentOriginal53747ceb358d30c0105769f8471417f6; ?>
<?php unset($__componentOriginal53747ceb358d30c0105769f8471417f6); ?>
<?php endif; ?>

        <?php if (isset($component)) { $__componentOriginal53747ceb358d30c0105769f8471417f6 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal53747ceb358d30c0105769f8471417f6 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.card','data' => ['class' => 'shadow-sm','title' => 'Riwayat Follow-up']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'shadow-sm','title' => 'Riwayat Follow-up']); ?>
            <div>
                <?php echo $__env->make('follow-ups._form', [
                    'followUp' => new \App\Models\FollowUp(),
                    'action' => route('follow-ups.store', $lead),
                ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <hr>
                <ul class="list-group">
                    <?php $__empty_1 = true; $__currentLoopData = $lead->followUps; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $followUp): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <li class="list-group-item">
                            <div class="d-flex flex-wrap justify-content-between gap-1">
                                <strong><?php echo e($followUp->channel?->value); ?></strong>
                                <small class="text-muted"><?php echo e($followUp->activity_datetime->format('d M Y H:i')); ?></small>
                            </div>
                            <div><?php echo e($followUp->activity_summary); ?></div>
                            <?php if($followUp->next_followup_at): ?>
                                <small class="text-muted">Berikutnya: <?php echo e($followUp->next_followup_at->format('d M Y H:i')); ?></small>
                            <?php endif; ?>
                            <div class="mt-1">
                                <a href="<?php echo e(route('follow-ups.edit', $followUp)); ?>" class="small">Ubah</a>
                            </div>
                        </li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <li class="list-group-item text-muted">Belum ada follow-up.</li>
                    <?php endif; ?>
                </ul>
            </div>
         <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal53747ceb358d30c0105769f8471417f6)): ?>
<?php $attributes = $__attributesOriginal53747ceb358d30c0105769f8471417f6; ?>
<?php unset($__attributesOriginal53747ceb358d30c0105769f8471417f6); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal53747ceb358d30c0105769f8471417f6)): ?>
<?php $component = $__componentOriginal53747ceb358d30c0105769f8471417f6; ?>
<?php unset($__componentOriginal53747ceb358d30c0105769f8471417f6); ?>
<?php endif; ?>
    </div>

    <div class="col-lg-5">
        <?php if(config('leadscoring.enabled')): ?>
        <div class="card shadow-sm mb-3"><div class="card-header bg-white fw-semibold">Skor Lead</div>
            <div class="card-body">
                <?php if($lead->lead_score !== null): ?>
                    <div class="fs-3 fw-bold"><?php echo e($lead->lead_score); ?><small class="fs-6 text-muted"> / 100</small></div>
                    <small class="text-muted d-block mb-2">
                        Aturan <?php echo e($lead->score_version); ?>, dihitung <?php echo e($lead->scored_at?->format('d M Y H:i')); ?>

                    </small>
                <?php else: ?>
                    <p class="text-muted">Belum dihitung.</p>
                <?php endif; ?>
                <?php if (! ($lead->isClosed())): ?>
                    <form method="POST" action="<?php echo e(route('leads.score', $lead)); ?>">
                        <?php echo csrf_field(); ?>
                        <button class="btn btn-sm btn-outline-primary">Hitung skor</button>
                    </form>
                <?php endif; ?>
                <small class="text-muted d-block mt-2">Poin dihitung dari prioritas, nilai estimasi, sumber, tipe kontak, serta kelengkapan WhatsApp dan email. Skor bersifat bantuan prioritas, bukan keputusan akhir.</small>
            </div>
        </div>
        <?php endif; ?>
        <div class="card shadow-sm"><div class="card-header bg-white fw-semibold">Ubah Tahapan Pipeline</div>
            <div class="card-body">
                <?php if($lead->isClosed() && ! auth()->user()->isAdmin()): ?>
                    <p class="mb-0 text-muted">Lead ini sudah <strong><?php echo e($lead->pipeline_status); ?></strong>. Hanya Admin yang dapat membukanya kembali.</p>
                <?php else: ?>
                <form method="POST" action="<?php echo e(route('leads.status', $lead)); ?>">
                    <?php echo csrf_field(); ?>
                    <?php echo method_field('PATCH'); ?>
                    <select name="pipeline_status" class="form-select mb-2">
                        <?php $__currentLoopData = $stages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $stage): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($stage); ?>" <?php if($lead->pipeline_status === $stage): echo 'selected'; endif; ?>><?php echo e($stage); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                    <input name="lost_reason" class="form-control mb-2 <?php $__errorArgs = ['lost_reason'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>" placeholder="Alasan jika Lost">
                    <?php $__errorArgs = ['lost_reason'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="invalid-feedback d-block mb-2"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    <button class="btn btn-primary w-100">Simpan Tahapan</button>
                    <small class="text-muted d-block mt-2">Won akan mengubah status customer menjadi Customer. Membuka kembali lead Won/Lost menghapus data penutupannya.</small>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.crm', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Downloads\mini-crm-login-ui-updated-v2\mini-crm-login-ui-updated\resources\views/leads/show.blade.php ENDPATH**/ ?>