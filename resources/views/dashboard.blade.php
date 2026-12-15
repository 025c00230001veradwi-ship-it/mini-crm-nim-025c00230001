@extends('layouts.crm')
@section('title', 'Dashboard')

@php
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
@endphp

@section('content')
{{-- fitur-grafik: v5 (pipelineChart, closedChart, channelChart) --}}
<div class="page-head">
    <div>
        <h2>Halo, {{ auth()->user()->name }}</h2>
        <p>Ringkasan penjualan dan aktivitas yang perlu perhatian hari ini.</p>
    </div>
    <div class="page-head-actions">
        <a href="{{ route('leads.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Tambah Lead</a>
        <a href="{{ route('contacts.create') }}" class="btn btn-outline-secondary bg-white"><i class="bi bi-person-plus me-1"></i>Tambah Customer</a>
    </div>
</div>

<div class="row g-3 mb-3">
    @foreach ($kpis as [$label, $value, $icon, $tone, $url])
        <div class="col-6 col-md-4 col-xl-3">
            <a href="{{ $url }}" class="text-decoration-none text-reset d-block h-100">
                <div class="card kpi">
                    <div class="min-w-0">
                        <div class="kpi-label">{{ $label }}</div>
                        <div @class(['kpi-value', 'kpi-value--long' => mb_strlen($value) > 12])>{{ $value }}</div>
                    </div>
                    <span class="kpi-icon {{ $tone }}"><i class="bi {{ $icon }}"></i></span>
                </div>
            </a>
        </div>
    @endforeach
</div>

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <a href="{{ route('follow-ups.index', ['tab' => 'today']) }}" class="text-decoration-none text-reset">
            <div class="card kpi"><div><div class="kpi-label">Follow Up Hari Ini</div><div class="kpi-value">{{ $stats['dueToday'] }}</div></div>
                <span class="kpi-icon tone-indigo"><i class="bi bi-calendar-event"></i></span></div>
        </a>
    </div>
    <div class="col-md-6">
        <a href="{{ route('follow-ups.index', ['tab' => 'overdue']) }}" class="text-decoration-none text-reset">
            <div class="card kpi"><div><div class="kpi-label">Follow Up Terlambat</div><div class="kpi-value {{ $stats['overdue'] > 0 ? 'text-danger' : '' }}">{{ $stats['overdue'] }}</div></div>
                <span class="kpi-icon {{ $stats['overdue'] > 0 ? 'tone-red' : 'tone-slate' }}"><i class="bi bi-alarm"></i></span></div>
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
                @if ($sources->isEmpty())
                    <div class="empty-state"><i class="bi bi-pie-chart"></i>Belum ada data lead.</div>
                @else
                    <div class="chart-box"><canvas id="sourceChart" aria-label="Grafik sumber lead"></canvas></div>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between"><span>Sales Pipeline</span><a href="{{ route('leads.pipeline') }}" class="small text-decoration-none">Buka Kanban</a></div>
            <div class="card-body">
                <div class="chart-box chart-box--sm mb-3"><canvas id="pipelineChart" role="img" aria-label="Grafik jumlah lead per tahap pipeline"></canvas></div>
                @foreach ($stages as $stage)
                    @php $total = (int) ($byStage[$stage]->total ?? 0); @endphp
                    <div class="funnel-row">
                        <div class="small fw-semibold">{{ $stage }}</div>
                        <div>
                            <div class="funnel-track"><div class="funnel-fill" style="width: {{ $total / $maxStage * 100 }}%; background: {{ $stageColor[$stage] ?? 'var(--crm-accent)' }}"></div></div>
                            <div class="small text-muted mt-1">{{ $rp($byStage[$stage]->value ?? 0) }}</div>
                        </div>
                        <div class="fw-bold text-end">{{ $total }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between"><span>Follow Up Mendatang</span><a href="{{ route('follow-ups.index') }}" class="small text-decoration-none">Lihat semua</a></div>
            <ul class="list-group list-group-flush">
                @forelse ($upcoming as $followUp)
                    <li class="list-group-item d-flex align-items-start gap-3 py-3">
                        <span class="kpi-icon tone-indigo kpi-icon--sm"><i class="bi bi-calendar-check"></i></span>
                        <div>
                            <a href="{{ route('leads.show', $followUp->lead_id) }}" class="fw-semibold text-decoration-none text-reset">{{ $followUp->lead->contact->name }}</a>
                            <div class="small text-muted">{{ $followUp->next_action ?? 'Tindak lanjut' }}</div>
                            <div class="small text-primary"><i class="bi bi-clock"></i> {{ $followUp->next_followup_at->format('d M Y, H:i') }}</div>
                        </div>
                    </li>
                @empty
                    <li class="list-group-item"><div class="empty-state py-4"><i class="bi bi-calendar2-check"></i>Tidak ada follow-up terjadwal.</div></li>
                @endforelse
            </ul>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">Hasil Penjualan: Won vs Lost</div>
            <div class="card-body">
                @if (($stats['wonCount'] + $stats['lostCount']) === 0)
                    <div class="empty-state"><i class="bi bi-pie-chart"></i>Belum ada lead yang ditutup.</div>
                @else
                    <div class="chart-box chart-box--sm"><canvas id="closedChart" role="img" aria-label="Grafik perbandingan deal won dan lost"></canvas></div>
                @endif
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
            <div class="card-header d-flex justify-content-between"><span>Lead Terbaru</span><a href="{{ route('leads.index') }}" class="small text-decoration-none">Lihat semua</a></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <tbody>
                    @forelse ($recentLeads as $lead)
                        <tr>
                            <td><a href="{{ route('leads.show', $lead) }}" class="fw-semibold text-decoration-none text-reset">{{ $lead->lead_title }}</a><div class="small text-muted">{{ $lead->contact->name }}</div></td>
                            <td><x-status-badge prefix="stage" :value="$lead->pipeline_status" /></td>
                            <td class="text-end small">{{ $rp($lead->estimated_value) }}</td>
                        </tr>
                    @empty
                        <tr><td class="empty-state">Belum ada lead.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100 {{ $overdueList->isNotEmpty() ? 'border-danger-subtle' : '' }}">
            <div class="card-header d-flex justify-content-between"><span><i class="bi bi-exclamation-circle text-danger me-1"></i>Perlu Segera Ditindaklanjuti</span><a href="{{ route('follow-ups.index', ['tab' => 'overdue']) }}" class="small text-decoration-none">Lihat semua</a></div>
            <ul class="list-group list-group-flush">
                @forelse ($overdueList as $followUp)
                    <li class="list-group-item py-3">
                        <a href="{{ route('leads.show', $followUp->lead_id) }}" class="fw-semibold text-decoration-none text-reset">{{ $followUp->lead->contact->name }}</a>
                        <div class="small text-muted">{{ $followUp->next_action ?? 'Tindak lanjut' }}</div>
                        <div class="small text-danger"><i class="bi bi-alarm"></i> Terlambat sejak {{ $followUp->next_followup_at->format('d M Y, H:i') }}</div>
                    </li>
                @empty
                    <li class="list-group-item"><div class="empty-state py-4"><i class="bi bi-emoji-smile"></i>Tidak ada follow-up yang terlambat.</div></li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script type="application/json" id="dashboard-data">@json($dashboardData)</script>
@endpush
