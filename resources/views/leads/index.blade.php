@extends('layouts.crm')
@section('title', 'Lead')

@php
    $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
    $stageTone = ['New' => 'tone-sky', 'Contacted' => 'tone-indigo', 'Qualified' => 'tone-amber', 'Won' => 'tone-green', 'Lost' => 'tone-red'];
    $stageIcon = ['New' => 'bi-star', 'Contacted' => 'bi-chat-dots', 'Qualified' => 'bi-check2-circle', 'Won' => 'bi-trophy', 'Lost' => 'bi-x-octagon'];
    $hasFilter = filled($search) || request()->filled('stage') || request()->filled('priority') || request()->filled('source');
@endphp

@section('content')
<div class="page-head">
    <div>
        <h2>Lead Management</h2>
        <p>Pantau peluang penjualan dari tahap awal sampai ditutup.</p>
    </div>
    <div class="page-head-actions">
        <a href="{{ route('leads.pipeline') }}" class="btn btn-outline-secondary bg-white"><i class="bi bi-kanban me-1"></i>Lihat Kanban</a>
        <a href="{{ route('leads.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Tambah Lead</a>
    </div>
</div>

<div class="stat-grid mb-3">
    @foreach ($stages as $stageName)
        <x-stat-card :label="$stageName"
                     :value="(int) ($counts[$stageName]->total ?? 0)"
                     :sub="$rp($counts[$stageName]->value ?? 0)"
                     :icon="$stageIcon[$stageName] ?? 'bi-circle'"
                     :tone="$stageTone[$stageName] ?? 'tone-slate'"
                     :href="route('leads.index', ['stage' => $stageName])"
                     :active="request('stage') === $stageName" />
    @endforeach
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('leads.index') }}" class="row g-2 align-items-center">
            <div class="col-lg">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input name="search" value="{{ $search }}" class="form-control" placeholder="Cari judul, kode, kontak, atau perusahaan">
                </div>
            </div>
            <div class="col-6 col-lg-2">
                <select name="stage" class="form-select">
                    <option value="">Semua stage</option>
                    @foreach ($stages as $stageName)<option value="{{ $stageName }}" @selected(request('stage') === $stageName)>{{ $stageName }}</option>@endforeach
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <select name="priority" class="form-select">
                    <option value="">Semua prioritas</option>
                    @foreach ($priorities as $priorityName)<option value="{{ $priorityName }}" @selected(request('priority') === $priorityName)>{{ $priorityName }}</option>@endforeach
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <select name="source" class="form-select">
                    <option value="">Semua sumber</option>
                    @foreach ($sources as $sourceName)<option value="{{ $sourceName }}" @selected(request('source') === $sourceName)>{{ $sourceName }}</option>@endforeach
                </select>
            </div>
            <div class="col-auto"><button class="btn btn-primary">Filter</button></div>
            @if ($hasFilter)<div class="col-auto"><a href="{{ route('leads.index') }}" class="btn btn-outline-secondary">Reset</a></div>@endif
        </form>
    </div>
</div>

<x-card flush>
    <x-table :headers="['Lead', 'Kontak', '~Sales', 'Stage', '~Prioritas', '>Nilai', '>Aksi']" :empty="$leads->isEmpty()"
             :empty-text="$hasFilter ? 'Tidak ada lead yang cocok dengan filter.' : 'Belum ada lead.'" icon="bi-bullseye">
        @foreach ($leads as $lead)
            <tr>
                <td>
                    <a href="{{ route('leads.show', $lead) }}" class="fw-semibold text-decoration-none text-reset">{{ $lead->lead_title }}</a>
                    <div class="small text-muted">{{ $lead->lead_code }}@if ($lead->lead_source) · {{ $lead->lead_source }}@endif</div>
                    <div class="small d-md-none mt-1"><x-status-badge prefix="prio" :value="$lead->priority" /> <span class="text-muted">{{ $lead->assignedSales?->name ?? '-' }}</span></div>
                </td>
                <td class="small">{{ $lead->contact->name }}@if ($lead->contact->company_name)<div class="text-muted">{{ $lead->contact->company_name }}</div>@endif</td>
                <td class="small d-none d-md-table-cell">{{ $lead->assignedSales?->name ?? '-' }}</td>
                <td><x-status-badge prefix="stage" :value="$lead->pipeline_status" /></td>
                <td class="d-none d-md-table-cell"><x-status-badge prefix="prio" :value="$lead->priority" /></td>
                <td class="text-end fw-semibold">{{ $rp($lead->estimated_value) }}</td>
                <x-row-actions :show="route('leads.show', $lead)" :edit="route('leads.edit', $lead)" :destroy="route('leads.destroy', $lead)" :model="$lead" confirm="Hapus lead ini?" />
            </tr>
        @endforeach
    </x-table>
    @if ($leads->total() > 0)
        <x-slot:footer>
            <small class="text-muted">Menampilkan {{ $leads->firstItem() }}-{{ $leads->lastItem() }} dari {{ $leads->total() }} lead</small>
            {{ $leads->links() }}
        </x-slot:footer>
    @endif
</x-card>
@endsection
