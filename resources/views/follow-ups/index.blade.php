@extends('layouts.crm')
@section('title', 'Follow Up')

@php
    $tabs = ['all' => 'Semua', 'overdue' => 'Terlambat', 'today' => 'Hari Ini', 'upcoming' => 'Akan Datang'];
    $channelIcon = ['Phone' => 'bi-telephone', 'WhatsApp' => 'bi-whatsapp', 'Email' => 'bi-envelope', 'Meeting' => 'bi-people'];
    $filterQuery = array_filter(['channel' => $channel, 'from' => $from, 'to' => $to]);
@endphp

@section('content')
<div class="page-head">
    <div>
        <h2>Follow Up</h2>
        <p>Riwayat aktivitas dan jadwal tindak lanjut ke lead. Untuk menambah catatan, buka halaman lead terkait.</p>
    </div>
    <div class="page-head-actions">
        <a href="{{ route('leads.index') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Catat dari Lead</a>
    </div>
</div>

<div class="tabs-pill">
    @foreach ($tabs as $key => $label)
        <a href="{{ route('follow-ups.index', ['tab' => $key] + $filterQuery) }}" class="{{ $tab === $key ? 'active' : '' }}">
            {{ $label }} <span class="count">{{ $counts[$key] }}</span>
        </a>
    @endforeach
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('follow-ups.index') }}" class="row g-2 align-items-end">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="col-6 col-md-3">
                <label class="form-label small fw-semibold">Kanal</label>
                <select name="channel" class="form-select">
                    <option value="">Semua kanal</option>
                    @foreach ($channels as $channelName)<option value="{{ $channelName }}" @selected($channel === $channelName)>{{ $channelName }}</option>@endforeach
                </select>
            </div>
            <div class="col-6 col-md-3"><label class="form-label small fw-semibold">Aktivitas dari</label><input type="date" name="from" value="{{ $from }}" class="form-control"></div>
            <div class="col-6 col-md-3"><label class="form-label small fw-semibold">Aktivitas sampai</label><input type="date" name="to" value="{{ $to }}" class="form-control"></div>
            <div class="col-auto"><button class="btn btn-primary">Filter</button></div>
            @if ($filterQuery)<div class="col-auto"><a href="{{ route('follow-ups.index', ['tab' => $tab]) }}" class="btn btn-outline-secondary">Reset</a></div>@endif
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Waktu</th><th>Lead</th><th>Kanal</th><th>Ringkasan</th><th>Berikutnya</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            @forelse ($followUps as $followUp)
                @php
                    $next = $followUp->next_followup_at;
                    $late = $next && $next->lt(now()->startOfDay()) && ! $followUp->lead->isClosed();
                @endphp
                <tr>
                    <td class="text-nowrap small">{{ $followUp->activity_datetime->format('d M Y') }}<div class="text-muted">{{ $followUp->activity_datetime->format('H:i') }}</div></td>
                    <td>
                        <a href="{{ route('leads.show', $followUp->lead) }}" class="fw-semibold text-decoration-none text-reset">{{ $followUp->lead->lead_title }}</a>
                        <div class="small text-muted">{{ $followUp->lead->contact->name }}</div>
                    </td>
                    <td class="text-nowrap"><i class="bi {{ $channelIcon[$followUp->channel?->value] ?? 'bi-chat' }} me-1 text-muted"></i>{{ $followUp->channel?->value }}</td>
                    <td class="small cell-summary">{{ \Illuminate\Support\Str::limit($followUp->activity_summary, 110) }}</td>
                    <td class="text-nowrap small">
                        @if ($next)
                            <span class="{{ $late ? 'text-danger fw-semibold' : '' }}">{{ $next->format('d M Y, H:i') }}</span>
                            @if ($late)<div class="text-danger">Terlambat</div>@endif
                            @if ($followUp->next_action)<div class="text-muted">{{ $followUp->next_action }}</div>@endif
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </td>
                    <td class="text-end text-nowrap">
                        @can('update', $followUp)<a href="{{ route('follow-ups.edit', $followUp) }}" class="btn btn-sm btn-outline-primary" title="Ubah"><i class="bi bi-pencil"></i></a>@endcan
                        <form action="{{ route('follow-ups.destroy', $followUp) }}" method="POST" class="d-inline" data-confirm="Hapus catatan ini?">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty-state"><i class="bi bi-calendar2-check"></i>Tidak ada follow-up pada tampilan ini.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($followUps->total() > 0)
        <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <small class="text-muted">Menampilkan {{ $followUps->firstItem() }}-{{ $followUps->lastItem() }} dari {{ $followUps->total() }} catatan</small>
            {{ $followUps->links() }}
        </div>
    @endif
</div>
@endsection
