<?php $__env->startSection('title', 'Laporan Penjualan'); ?>

<?php
    $stageTotals = collect($stages)->map(fn ($s) => (int) ($byStage[$s]->total ?? 0))->all();
    $reportData = [
        'stages' => $stages,
        'total' => $stageTotals,
        'value' => collect($stages)->map(fn ($s) => (float) ($byStage[$s]->value ?? 0))->all(),
        'won' => (int) ($closedByStage['Won']->total ?? 0),
        'lost' => (int) ($closedByStage['Lost']->total ?? 0),
        'sales' => $bySales->map(fn ($r) => [
            'name' => $salesNames[$r->assigned_sales_id] ?? 'Belum ditugaskan',
            'total' => (int) $r->total,
            'won' => (int) $r->won,
        ])->values(),
    ];
?>

<?php $__env->startSection('content'); ?>
<div class="page-head">
    <div>
        <h2>Laporan Penjualan</h2>
        <p>Ringkasan pipeline, hasil penutupan, dan kinerja sales pada periode terpilih.</p>
    </div>
    <div class="page-head-actions d-print-none">
        <a href="<?php echo e(route('reports.export', ['from' => $from, 'to' => $to])); ?>" class="btn btn-outline-secondary bg-white"><i class="bi bi-download me-1"></i>Ekspor CSV</a>
        <button type="button" class="btn btn-outline-secondary bg-white" data-print><i class="bi bi-printer me-1"></i>Cetak / PDF</button>
    </div>
</div>

<form class="row g-2 align-items-end mb-4 d-print-none">
    <div class="col-6 col-sm-auto"><label class="form-label small">Dari</label><input type="date" name="from" value="<?php echo e($from); ?>" class="form-control"></div>
    <div class="col-6 col-sm-auto"><label class="form-label small">Sampai</label><input type="date" name="to" value="<?php echo e($to); ?>" class="form-control"></div>
    <div class="col-12 col-sm-auto"><button class="btn btn-primary w-100">Tampilkan</button></div>
</form>

<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="card shadow-sm h-100"><div class="card-header bg-white fw-semibold">Grafik Lead per Tahap</div>
            <div class="card-body"><div class="chart-box chart-box--sm"><canvas id="repStageChart" role="img" aria-label="Grafik jumlah lead per tahap"></canvas></div></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card shadow-sm h-100"><div class="card-header bg-white fw-semibold">Grafik Won vs Lost (ditutup pada periode)</div>
            <div class="card-body">
                <?php if($reportData['won'] + $reportData['lost'] === 0): ?>
                    <div class="empty-state py-4"><i class="bi bi-pie-chart"></i>Belum ada lead ditutup pada periode ini.</div>
                <?php else: ?>
                    <div class="chart-box chart-box--sm"><canvas id="repClosedChart" role="img" aria-label="Grafik deal won dan lost"></canvas></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-12">
        <div class="card shadow-sm"><div class="card-header bg-white fw-semibold">Grafik Kinerja per Sales</div>
            <div class="card-body"><div class="chart-box chart-box--sm"><canvas id="repSalesChart" role="img" aria-label="Grafik kinerja per sales"></canvas></div></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card shadow-sm"><div class="card-header bg-white fw-semibold">Lead Masuk pada Periode (tahapan saat ini)</div>
            <div class="table-responsive"><table class="table mb-0">
                <thead class="table-light"><tr><th>Tahapan</th><th class="text-end">Jumlah</th><th class="text-end">Nilai</th></tr></thead>
                <tbody>
                <?php $__currentLoopData = $stages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $stage): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td><?php echo e($stage); ?></td>
                        <td class="text-end"><?php echo e($byStage[$stage]->total ?? 0); ?></td>
                        <td class="text-end">Rp <?php echo e(number_format($byStage[$stage]->value ?? 0, 0, ',', '.')); ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table></div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card shadow-sm"><div class="card-header bg-white fw-semibold">Lead Ditutup pada Periode (berdasarkan tanggal penutupan)</div>
            <div class="table-responsive"><table class="table mb-0">
                <thead class="table-light"><tr><th>Hasil</th><th class="text-end">Jumlah</th><th class="text-end">Nilai</th></tr></thead>
                <tbody>
                <?php $__currentLoopData = ['Won', 'Lost']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $result): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td><?php echo e($result); ?></td>
                        <td class="text-end"><?php echo e($closedByStage[$result]->total ?? 0); ?></td>
                        <td class="text-end">Rp <?php echo e(number_format($closedByStage[$result]->value ?? 0, 0, ',', '.')); ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table></div>
        </div>
    </div>

    <div class="col-12">
        <div class="card shadow-sm"><div class="card-header bg-white fw-semibold">Kinerja per Sales</div>
            <div class="table-responsive"><table class="table mb-0">
                <thead class="table-light"><tr><th>Sales</th><th class="text-end">Lead Masuk</th><th class="text-end">Won (ditutup)</th><th class="text-end">Nilai Won</th></tr></thead>
                <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $bySales; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td><?php echo e($salesNames[$row->assigned_sales_id] ?? 'Belum ditugaskan'); ?></td>
                        <td class="text-end"><?php echo e($row->total); ?></td>
                        <td class="text-end"><?php echo e($row->won); ?></td>
                        <td class="text-end">Rp <?php echo e(number_format($row->won_value, 0, ',', '.')); ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="4" class="text-center text-muted py-3">Belum ada lead pada periode ini.</td></tr>
                <?php endif; ?>
                </tbody>
            </table></div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
<script type="application/json" id="report-data"><?php echo json_encode($reportData, 15, 512) ?></script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.crm', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Downloads\mini-crm-login-ui-updated-v2\mini-crm-login-ui-updated\resources\views/reports/index.blade.php ENDPATH**/ ?>