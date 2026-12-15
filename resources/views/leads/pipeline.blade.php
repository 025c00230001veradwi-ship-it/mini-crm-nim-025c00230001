@extends('layouts.crm')
@section('title', 'Pipeline')

@php
    $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
    $stageColor = ['New' => 'var(--st-new)', 'Contacted' => 'var(--st-contacted)', 'Qualified' => 'var(--st-qualified)', 'Won' => 'var(--st-won)', 'Lost' => 'var(--st-lost)'];
@endphp

@section('content')
<div class="page-head">
    <div>
        <h2>Sales Pipeline</h2>
        <p>Drag &amp; drop kartu antar tahap untuk memindahkan stage, atau buka lead untuk detail &amp; follow-up.</p>
    </div>
    <div class="page-head-actions">
        <a href="{{ route('leads.index') }}" class="btn btn-outline-secondary bg-white"><i class="bi bi-list-ul me-1"></i>Tampilan Daftar</a>
        <a href="{{ route('leads.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Tambah Lead</a>
    </div>
</div>

<div class="kanban" data-pipeline-board>
    @foreach ($stages as $stage)
        @php $items = $leadsByStage->get($stage, collect()); @endphp
        <section class="kan-col" data-stage="{{ $stage }}" aria-label="Tahap {{ $stage }}">
            <div class="kan-bar" style="background: {{ $stageColor[$stage] ?? 'var(--crm-accent)' }}"></div>
            <div class="kan-head">
                <span class="fw-semibold">{{ $stage }}</span>
                <span class="badge rounded-pill text-bg-light border">{{ $items->count() }}</span>
            </div>
            <div class="small text-muted mb-2">{{ $rp($items->sum('estimated_value')) }}</div>

            @forelse ($items as $lead)
                @php $canDrag = ! $lead->isClosed() || auth()->user()->isAdmin(); @endphp
                <div class="kan-card" @if ($canDrag) draggable="true" data-lead-id="{{ $lead->id }}" data-lead-stage="{{ $lead->pipeline_status }}" data-status-url="{{ route('leads.status', $lead) }}" @endif>
                    <a href="{{ route('leads.show', $lead) }}">{{ $lead->lead_title }}</a>
                    <div class="small text-muted mt-1"><i class="bi bi-person me-1"></i>{{ $lead->contact->name }}</div>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mt-2">
                        <span class="small fw-semibold">{{ $rp($lead->estimated_value) }}</span>
                        <x-status-badge prefix="prio" :value="$lead->priority" />
                    </div>
                    @if ($lead->expected_close_date)
                        <div class="small text-muted mt-1"><i class="bi bi-calendar3 me-1"></i>Target {{ $lead->expected_close_date->format('d M Y') }}</div>
                    @endif
                </div>
            @empty
                <div class="text-center text-muted small py-4">Kosong</div>
            @endforelse
        </section>
    @endforeach
</div>

<form id="pipelineMoveForm" method="POST" class="d-none">
    @csrf
    @method('PATCH')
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
@endsection
