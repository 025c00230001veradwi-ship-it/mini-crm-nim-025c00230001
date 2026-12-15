<?php $__env->startSection('title', 'Dashboard'); ?>

<?php
    $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
    $stageColor = ['New' => 'var(--st-new)', 'Contacted' => 'var(--st-contacted)', 'Qualified' => 'var(--st-qualified)', 'Won' => 'var(--st-won)', 'Lost' => 'var(--st-lost)'];
    $maxStage = max(collect($stages)->map(fn ($s) => (int) ($byStage[$s]->total ?? 0))->max(), 1);
    $kpis = [
        ['Total Customer', number_format($stats['totalCustomers']), 'bi-people', 'tone-indigo', route('contacts.index', ['status' => 'Customer'])],
        ['Total Prospect', number_format($stats['totalContacts'] - $stats['totalCustomers']), 'bi-person-plus', 'tone-sky', route('contacts.index', ['status' => 'Prospect'])],
        ['Total Lead', number_format($stats['totalLeads']), 'bi-bullseye', 'tone-indigo', route('leads.index')],
        ['Deal Won', number_format($stats['wonCount']), 'bi-trophy', 'tone-green', route('leads.index', ['stage' => 'Won'])],
        ['Lead Aktif', number_format($stats['activeLeads']), 'bi-activity', 'tone-sky', route('leads.pipeline')],
        ['Nilai Pipeline', $rp($stats['pipelineValue']), 'bi-cash-stack', 'tone-amber', route('leads.pipeline')],
        ['Lead Lost', number_format($stats['lostCount']), 'bi-x-octagon', 'tone-red', route('leads.index', ['stage' => 'Lost'])],
        ['Win Rate', $stats['winRate'] === null ? '-' : $stats['winRate'].'%', 'bi-percent', 'tone-slate', auth()->user()->isAdmin() ? route('reports.index') : route('leads.index', ['stage' => 'Won'])],
    ];

    // Data grafik disiapkan di sini (bukan di dalam @json) karena @json tidak boleh berisi ekspresi berkurung bersarang.
    $dashboardData = [
        'trend' => $trend,
        'sources' => $sources->values(),
        'pipeline' => [
            'labels' => $stages,
            'counts' => collect($stages)->map(fn ($s) => (int) ($byStage[$s]->total ?? 0))->all(),
            'values' => collect($stages)->map(fn ($s) => (float) ($byStage[$s]->value ?? 0))->all(),
        ],
        'closed' => ['won' => (int) $stats['wonCount'], 'lost' => (int) $stats['lostCount']],
        'channels' => $channelChart,
    ];
?>

<?php $__env->startSection('content'); ?>

<div class="page-head">
    <div>
        <h2>Halo, <?php echo e(auth()->user()->name); ?></h2>
        <p>Ringkasan penjualan dan aktivitas yang perlu perhatian hari ini.</p>
    </div>
    <div class="page-head-actions">
        <a href="<?php echo e(route('leads.create')); ?>" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Tambah Lead</a>
        <a href="<?php echo e(route('contacts.create')); ?>" class="btn btn-outline-secondary bg-white"><i class="bi bi-person-plus me-1"></i>Tambah Customer</a>
    </div>
</div>

<div class="row g-3 mb-3">
    <?php $__currentLoopData = $kpis; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $value, $icon, $tone, $url]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="col-6 col-md-4 col-xl-3">
            <a href="<?php echo e($url); ?>" class="text-decoration-none text-reset d-block h-100">
                <div class="card kpi">
                    <div class="min-w-0">
                        <div class="kpi-label"><?php echo e($label); ?></div>
                        <div class="<?php echo \Illuminate\Support\Arr::toCssClasses(['kpi-value', 'kpi-value--long' => mb_strlen($value) > 12]); ?>"><?php echo e($value); ?></div>
                    </div>
                    <span class="kpi-icon <?php echo e($tone); ?>"><i class="bi <?php echo e($icon); ?>"></i></span>
                </div>
            </a>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <a href="<?php echo e(route('follow-ups.index', ['tab' => 'today'])); ?>" class="text-decoration-none text-reset">
            <div class="card kpi"><div><div class="kpi-label">Follow Up Hari Ini</div><div class="kpi-value"><?php echo e($stats['dueToday']); ?></div></div>
                <span class="kpi-icon tone-indigo"><i class="bi bi-calendar-event"></i></span></div>
        </a>
    </div>
    <div class="col-md-6">
        <a href="<?php echo e(route('follow-ups.index', ['tab' => 'overdue'])); ?>" class="text-decoration-none text-reset">
            <div class="card kpi"><div><div class="kpi-label">Follow Up Terlambat</div><div class="kpi-value <?php echo e($stats['overdue'] > 0 ? 'text-danger' : ''); ?>"><?php echo e($stats['overdue']); ?></div></div>
                <span class="kpi-icon <?php echo e($stats['overdue'] > 0 ? 'tone-red' : 'tone-slate'); ?>"><i class="bi bi-alarm"></i></span></div>
        </a>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-xl-8">
        <div class="card h-100">
            <div class="card-header">Tren 6 Bulan: Lead Baru vs Nilai Deal Won</div>
            <div class="card-body"><div class="chart-box"><canvas id="trendChart" aria-label="Grafik tren lead baru dan nilai deal won"></canvas></div></div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card h-100">
            <div class="card-header">Sumber Lead</div>
            <div class="card-body">
                <?php if($sources->isEmpty()): ?>
                    <div class="empty-state"><i class="bi bi-pie-chart"></i>Belum ada data lead.</div>
                <?php else: ?>
                    <div class="chart-box"><canvas id="sourceChart" aria-label="Grafik sumber lead"></canvas></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between"><span>Sales Pipeline</span><a href="<?php echo e(route('leads.pipeline')); ?>" class="small text-decoration-none">Buka Kanban</a></div>
            <div class="card-body">
                <div class="chart-box chart-box--sm mb-3"><canvas id="pipelineChart" role="img" aria-label="Grafik jumlah lead per tahap pipeline"></canvas></div>
                <?php $__currentLoopData = $stages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $stage): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php $total = (int) ($byStage[$stage]->total ?? 0); ?>
                    <div class="funnel-row">
                        <div class="small fw-semibold"><?php echo e($stage); ?></div>
                        <div>
                            <div class="funnel-track"><div class="funnel-fill" style="width: <?php echo e($total / $maxStage * 100); ?>%; background: <?php echo e($stageColor[$stage] ?? 'var(--crm-accent)'); ?>"></div></div>
                            <div class="small text-muted mt-1"><?php echo e($rp($byStage[$stage]->value ?? 0)); ?></div>
                        </div>
                        <div class="fw-bold text-end"><?php echo e($total); ?></div>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between"><span>Follow Up Mendatang</span><a href="<?php echo e(route('follow-ups.index')); ?>" class="small text-decoration-none">Lihat semua</a></div>
            <ul class="list-group list-group-flush">
                <?php $__empty_1 = true; $__currentLoopData = $upcoming; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $followUp): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <li class="list-group-item d-flex align-items-start gap-3 py-3">
                        <span class="kpi-icon tone-indigo kpi-icon--sm"><i class="bi bi-calendar-check"></i></span>
                        <div>
                            <a href="<?php echo e(route('leads.show', $followUp->lead_id)); ?>" class="fw-semibold text-decoration-none text-reset"><?php echo e($followUp->lead->contact->name); ?></a>
                            <div class="small text-muted"><?php echo e($followUp->next_action ?? 'Tindak lanjut'); ?></div>
                            <div class="small text-primary"><i class="bi bi-clock"></i> <?php echo e($followUp->next_followup_at->format('d M Y, H:i')); ?></div>
                        </div>
                    </li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <li class="list-group-item"><div class="empty-state py-4"><i class="bi bi-calendar2-check"></i>Tidak ada follow-up terjadwal.</div></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">Hasil Penjualan: Won vs Lost</div>
            <div class="card-body">
                <?php if(($stats['wonCount'] + $stats['lostCount']) === 0): ?>
                    <div class="empty-state"><i class="bi bi-pie-chart"></i>Belum ada lead yang ditutup.</div>
                <?php else: ?>
                    <div class="chart-box chart-box--sm"><canvas id="closedChart" role="img" aria-label="Grafik perbandingan deal won dan lost"></canvas></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">Aktivitas Follow Up per Kanal</div>
            <div class="card-body"><div class="chart-box chart-box--sm"><canvas id="channelChart" role="img" aria-label="Grafik aktivitas follow up per kanal"></canvas></div></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between"><span>Lead Terbaru</span><a href="<?php echo e(route('leads.index')); ?>" class="small text-decoration-none">Lihat semua</a></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $recentLeads; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $lead): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td><a href="<?php echo e(route('leads.show', $lead)); ?>" class="fw-semibold text-decoration-none text-reset"><?php echo e($lead->lead_title); ?></a><div class="small text-muted"><?php echo e($lead->contact->name); ?></div></td>
                            <td><?php if (isset($component)) { $__componentOriginal8c81617a70e11bcf247c4db924ab1b62 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8c81617a70e11bcf247c4db924ab1b62 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.status-badge','data' => ['prefix' => 'stage','value' => $lead->pipeline_status]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('status-badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['prefix' => 'stage','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($lead->pipeline_status)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal8c81617a70e11bcf247c4db924ab1b62)): ?>
<?php $attributes = $__attributesOriginal8c81617a70e11bcf247c4db924ab1b62; ?>
<?php unset($__attributesOriginal8c81617a70e11bcf247c4db924ab1b62); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal8c81617a70e11bcf247c4db924ab1b62)): ?>
<?php $component = $__componentOriginal8c81617a70e11bcf247c4db924ab1b62; ?>
<?php unset($__componentOriginal8c81617a70e11bcf247c4db924ab1b62); ?>
<?php endif; ?></td>
                            <td class="text-end small"><?php echo e($rp($lead->estimated_value)); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td class="empty-state">Belum ada lead.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100 <?php echo e($overdueList->isNotEmpty() ? 'border-danger-subtle' : ''); ?>">
            <div class="card-header d-flex justify-content-between"><span><i class="bi bi-exclamation-circle text-danger me-1"></i>Perlu Segera Ditindaklanjuti</span><a href="<?php echo e(route('follow-ups.index', ['tab' => 'overdue'])); ?>" class="small text-decoration-none">Lihat semua</a></div>
            <ul class="list-group list-group-flush">
                <?php $__empty_1 = true; $__currentLoopData = $overdueList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $followUp): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <li class="list-group-item py-3">
                        <a href="<?php echo e(route('leads.show', $followUp->lead_id)); ?>" class="fw-semibold text-decoration-none text-reset"><?php echo e($followUp->lead->contact->name); ?></a>
                        <div class="small text-muted"><?php echo e($followUp->next_action ?? 'Tindak lanjut'); ?></div>
                        <div class="small text-danger"><i class="bi bi-alarm"></i> Terlambat sejak <?php echo e($followUp->next_followup_at->format('d M Y, H:i')); ?></div>
                    </li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <li class="list-group-item"><div class="empty-state py-4"><i class="bi bi-emoji-smile"></i>Tidak ada follow-up yang terlambat.</div></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
<script type="application/json" id="dashboard-data"><?php echo json_encode($dashboardData, 15, 512) ?></script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.crm', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Downloads\mini-crm-login-ui-updated-v2\mini-crm-login-ui-updated\resources\views/dashboard.blade.php ENDPATH**/ ?>