@extends('layouts.crm')
@section('title', 'Laporan Penjualan')

@php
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
@endphp

@section('content')
<div class="page-head">
    <div>
        <h2>Laporan Penjualan</h2>
        <p>Ringkasan pipeline, hasil penutupan, dan kinerja sales pada periode terpilih.</p>
    </div>
    <div class="page-head-actions d-print-none">
        <a href="{{ route('reports.export', ['from' => $from, 'to' => $to]) }}" class="btn btn-outline-secondary bg-white"><i class="bi bi-download me-1"></i>Ekspor CSV</a>
        <button type="button" class="btn btn-outline-secondary bg-white" data-print><i class="bi bi-printer me-1"></i>Cetak / PDF</button>
    </div>
</div>

<form class="row g-2 align-items-end mb-4 d-print-none">
    <div class="col-6 col-sm-auto"><label class="form-label small">Dari</label><input type="date" name="from" value="{{ $from }}" class="form-control"></div>
    <div class="col-6 col-sm-auto"><label class="form-label small">Sampai</label><input type="date" name="to" value="{{ $to }}" class="form-control"></div>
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
                @if ($reportData['won'] + $reportData['lost'] === 0)
                    <div class="empty-state py-4"><i class="bi bi-pie-chart"></i>Belum ada lead ditutup pada periode ini.</div>
                @else
                    <div class="chart-box chart-box--sm"><canvas id="repClosedChart" role="img" aria-label="Grafik deal won dan lost"></canvas></div>
                @endif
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
                @foreach ($stages as $stage)
                    <tr>
                        <td>{{ $stage }}</td>
                        <td class="text-end">{{ $byStage[$stage]->total ?? 0 }}</td>
                        <td class="text-end">Rp {{ number_format($byStage[$stage]->value ?? 0, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card shadow-sm"><div class="card-header bg-white fw-semibold">Lead Ditutup pada Periode (berdasarkan tanggal penutupan)</div>
            <div class="table-responsive"><table class="table mb-0">
                <thead class="table-light"><tr><th>Hasil</th><th class="text-end">Jumlah</th><th class="text-end">Nilai</th></tr></thead>
                <tbody>
                @foreach (['Won', 'Lost'] as $result)
                    <tr>
                        <td>{{ $result }}</td>
                        <td class="text-end">{{ $closedByStage[$result]->total ?? 0 }}</td>
                        <td class="text-end">Rp {{ number_format($closedByStage[$result]->value ?? 0, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        </div>
    </div>

    <div class="col-12">
        <div class="card shadow-sm"><div class="card-header bg-white fw-semibold">Kinerja per Sales</div>
            <div class="table-responsive"><table class="table mb-0">
                <thead class="table-light"><tr><th>Sales</th><th class="text-end">Lead Masuk</th><th class="text-end">Won (ditutup)</th><th class="text-end">Nilai Won</th></tr></thead>
                <tbody>
                @forelse ($bySales as $row)
                    <tr>
                        <td>{{ $salesNames[$row->assigned_sales_id] ?? 'Belum ditugaskan' }}</td>
                        <td class="text-end">{{ $row->total }}</td>
                        <td class="text-end">{{ $row->won }}</td>
                        <td class="text-end">Rp {{ number_format($row->won_value, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-3">Belum ada lead pada periode ini.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script type="application/json" id="report-data">@json($reportData)</script>
@endpush
