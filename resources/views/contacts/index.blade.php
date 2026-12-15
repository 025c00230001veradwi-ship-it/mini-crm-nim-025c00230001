@extends('layouts.crm')
@section('title', 'Customer')

@php
    $sortLabels = ['terbaru' => 'Terbaru', 'terlama' => 'Terlama', 'nama' => 'Nama A-Z', 'nama_desc' => 'Nama Z-A'];
    $kpis = [
        ['Total Customer', $stats['total'], 'bi-people', 'tone-indigo'],
        ['Sudah Customer', $stats['customers'], 'bi-patch-check', 'tone-green'],
        ['Masih Prospect', $stats['prospects'], 'bi-hourglass-split', 'tone-amber'],
        ['Baru Bulan Ini', $stats['newThisMonth'], 'bi-person-plus', 'tone-sky'],
        ['Customer VIP', $stats['vip'], 'bi-gem', 'tone-indigo'],
        ['Belum Punya Lead', $stats['withoutLead'], 'bi-bullseye', 'tone-slate'],
    ];
    $select = function (string $name, string $placeholder, $items) use ($params) {
        $html = '<select name="'.$name.'" class="form-select"><option value="">'.e($placeholder).'</option>';
        foreach ($items as $value => $label) {
            $html .= '<option value="'.e($value).'"'.(($params[$name] ?? null) === (string) $value ? ' selected' : '').'>'.e($label).'</option>';
        }

        return new \Illuminate\Support\HtmlString($html.'</select>');
    };
    $asMap = fn ($collection) => collect($collection)->mapWithKeys(fn ($v) => [$v => $v])->all();
@endphp

@section('content')
<div class="page-head">
    <div>
        <h2>Customer Management</h2>
        <p>Kelola data customer, kontak, dan riwayat hubungan bisnis.</p>
    </div>
    <div class="page-head-actions">
        <a href="{{ route('contacts.export', array_filter($params)) }}" class="btn btn-outline-secondary bg-white"><i class="bi bi-download me-1"></i>Export CSV</a>
        <a href="{{ route('contacts.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Tambah Customer</a>
    </div>
</div>

<div class="row g-3 mb-3">
    @foreach ($kpis as [$label, $value, $icon, $tone])
        <div class="col-6 col-md-4 col-xl">
            <div class="card kpi"><div><div class="kpi-label">{{ $label }}</div><div class="kpi-value">{{ number_format($value) }}</div></div>
                <span class="kpi-icon {{ $tone }}"><i class="bi {{ $icon }}"></i></span></div>
        </div>
    @endforeach
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('contacts.index') }}">
            <div class="row g-2 align-items-center">
                <div class="col-lg">
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                        <input name="search" value="{{ $params['search'] }}" class="form-control" placeholder="Cari nama, perusahaan, atau email">
                    </div>
                </div>
                <div class="col-sm-6 col-lg-3">{{ $select('sort', 'Urutkan: Terbaru', collect($sortLabels)->except('terbaru')->all()) }}</div>
                <div class="col-auto">
                    <button class="btn btn-outline-primary position-relative" type="button" data-bs-toggle="collapse" data-bs-target="#filterPanel" aria-expanded="{{ $activeFilters ? 'true' : 'false' }}">
                        <i class="bi bi-funnel me-1"></i>Filter
                        @if ($activeFilters)<span class="badge rounded-pill bg-primary ms-1">{{ $activeFilters }}</span>@endif
                    </button>
                </div>
                <div class="col-auto"><button class="btn btn-primary">Cari</button></div>
            </div>

            <div class="collapse {{ $activeFilters ? 'show' : '' }} mt-3 pt-3 border-top" id="filterPanel">
                <div class="row g-3">
                    <div class="col-6 col-lg-3"><label class="form-label small fw-semibold">Status</label>{{ $select('status', 'Semua status', ['Prospect' => 'Prospect', 'Customer' => 'Customer']) }}</div>
                    <div class="col-6 col-lg-3"><label class="form-label small fw-semibold">Tipe</label>{{ $select('type', 'Semua tipe', ['Individual' => 'Individual', 'Company' => 'Company']) }}</div>
                    <div class="col-6 col-lg-3"><label class="form-label small fw-semibold">Segmen</label>{{ $select('segment', 'Semua segmen', $asMap($options['segment'])) }}</div>
                    <div class="col-6 col-lg-3"><label class="form-label small fw-semibold">Sumber</label>{{ $select('source', 'Semua sumber', $asMap($options['source'])) }}</div>
                    <div class="col-6 col-lg-3"><label class="form-label small fw-semibold">Industri</label>{{ $select('industry', 'Semua industri', $asMap($options['industry'])) }}</div>
                    <div class="col-6 col-lg-3"><label class="form-label small fw-semibold">Kota</label>{{ $select('city', 'Semua kota', $asMap($options['city'])) }}</div>
                    <div class="col-6 col-lg-3"><label class="form-label small fw-semibold">Lead</label>{{ $select('has_lead', 'Semua', ['ada' => 'Ada Lead', 'belum' => 'Belum Ada Lead']) }}</div>
                    <div class="col-6 col-lg-3"><label class="form-label small fw-semibold">Terdaftar dari</label><input type="date" name="from" value="{{ $params['from'] }}" class="form-control"></div>
                    <div class="col-6 col-lg-3"><label class="form-label small fw-semibold">Terdaftar sampai</label><input type="date" name="to" value="{{ $params['to'] }}" class="form-control"></div>
                </div>
                <div class="mt-3 d-flex flex-wrap gap-2">
                    <button class="btn btn-primary">Terapkan</button>
                    <a href="{{ route('contacts.index') }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
    <form method="GET" action="{{ route('contacts.index') }}" class="d-flex align-items-center gap-2">
        @foreach (array_filter($params, fn ($v, $k) => $v !== null && $k !== 'per_page', ARRAY_FILTER_USE_BOTH) as $key => $val)
            <input type="hidden" name="{{ $key }}" value="{{ $val }}">
        @endforeach
        <label for="per_page" class="small text-muted mb-0">Per halaman</label>
        <select id="per_page" name="per_page" class="form-select form-select-sm w-auto" data-autosubmit>
            @foreach ($perPageOptions as $opt)
                <option value="{{ $opt }}" @selected($perPage === $opt)>{{ $opt }}</option>
            @endforeach
        </select>
    </form>
    <div class="btn-group btn-group-sm" role="group" aria-label="Mode tampilan">
        <a href="{{ route('contacts.index', array_merge(array_filter($params), ['view' => 'table'])) }}"
           class="btn {{ $viewMode === 'table' ? 'btn-primary' : 'btn-outline-secondary bg-white' }}"
           aria-label="Tampilan daftar"><i class="bi bi-list-ul"></i></a>
        <a href="{{ route('contacts.index', array_merge(array_filter($params), ['view' => 'grid'])) }}"
           class="btn {{ $viewMode === 'grid' ? 'btn-primary' : 'btn-outline-secondary bg-white' }}"
           aria-label="Tampilan kartu"><i class="bi bi-grid-3x3-gap"></i></a>
    </div>
</div>

@if ($viewMode === 'grid')
    @if ($contacts->isEmpty())
        <x-card><div class="text-center text-muted py-4">{{ $activeFilters || $params['search'] ? 'Tidak ada customer yang cocok dengan filter.' : 'Belum ada data customer.' }}</div></x-card>
    @else
        <div class="row g-3 mb-3">
            @foreach ($contacts as $contact)
                <div class="col-md-6 col-xl-4">
                    <div class="card h-100">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <div class="small text-muted">{{ $contact->contact_code }}</div>
                                    <a href="{{ route('contacts.show', $contact) }}" class="fw-semibold text-decoration-none text-reset">{{ $contact->name }}</a>
                                    @if ($contact->company_name)<div class="small text-muted">{{ $contact->company_name }}</div>@endif
                                </div>
                                <x-status-badge prefix="life" :value="$contact->lifecycle_status" />
                            </div>
                            <div class="small text-muted mb-3">
                                @if ($contact->email)<div><i class="bi bi-envelope me-1"></i>{{ $contact->email }}</div>@endif
                                @if ($contact->phone)<div><i class="bi bi-telephone me-1"></i>{{ $contact->phone }}</div>@endif
                                <div><i class="bi bi-bullseye me-1"></i>{{ $contact->leads_count }} lead · {{ $contact->assignedSales?->name ?? '-' }}</div>
                            </div>
                            <div class="mt-auto d-flex justify-content-end gap-2">
                                <a href="{{ route('contacts.show', $contact) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                                @can('update', $contact)
                                    <a href="{{ route('contacts.edit', $contact) }}" class="btn btn-sm btn-outline-secondary">Ubah</a>
                                @endcan
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <small class="text-muted">Menampilkan {{ $contacts->firstItem() }}-{{ $contacts->lastItem() }} dari {{ $contacts->total() }} customer</small>
            {{ $contacts->links() }}
        </div>
    @endif
@else
<x-card flush>
    <x-table :headers="['Customer', 'Kontak', '~Lokasi', 'Status', 'Lead', '~Sales', '>Aksi']" :empty="$contacts->isEmpty()"
             :empty-text="$activeFilters || $params['search'] ? 'Tidak ada customer yang cocok dengan filter.' : 'Belum ada data customer.'" icon="bi-people">
        @foreach ($contacts as $contact)
            <tr>
                <td>
                    <a href="{{ route('contacts.show', $contact) }}" class="fw-semibold text-decoration-none text-reset">{{ $contact->name }}</a>
                    <div class="small text-muted">{{ $contact->contact_code }}@if ($contact->company_name) · {{ $contact->company_name }}@endif</div>
                    <div class="small text-muted d-md-none">{{ collect([$contact->city, $contact->province])->filter()->implode(', ') ?: '-' }} · {{ $contact->assignedSales?->name ?? '-' }}</div>
                </td>
                <td class="small">
                    @if ($contact->email)<div><i class="bi bi-envelope text-muted me-1"></i>{{ $contact->email }}</div>@endif
                    @if ($contact->phone)<div><i class="bi bi-telephone text-muted me-1"></i>{{ $contact->phone }}</div>@endif
                    @if (! $contact->email && ! $contact->phone)<span class="text-muted">-</span>@endif
                </td>
                <td class="small d-none d-md-table-cell">{{ collect([$contact->city, $contact->province])->filter()->implode(', ') ?: '-' }}@if ($contact->segment)<div class="text-muted">{{ $contact->segment }}</div>@endif</td>
                <td><x-status-badge prefix="life" :value="$contact->lifecycle_status" /></td>
                <td><span class="badge text-bg-light border">{{ $contact->leads_count }}</span></td>
                <td class="small d-none d-md-table-cell">{{ $contact->assignedSales?->name ?? '-' }}</td>
                <x-row-actions :show="route('contacts.show', $contact)" :edit="route('contacts.edit', $contact)" :destroy="route('contacts.destroy', $contact)" :model="$contact" confirm="Hapus customer ini?" />
            </tr>
        @endforeach
    </x-table>
    @if ($contacts->total() > 0)
        <x-slot:footer>
            <small class="text-muted">Menampilkan {{ $contacts->firstItem() }}-{{ $contacts->lastItem() }} dari {{ $contacts->total() }} customer</small>
            {{ $contacts->links() }}
        </x-slot:footer>
    @endif
</x-card>
@endif
@endsection
