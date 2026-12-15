@extends('layouts.crm')
@section('title', $lead->lead_title)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h4 class="mb-0">{{ $lead->lead_title }} <small class="text-muted">{{ $lead->lead_code }}</small></h4>
    <div class="d-flex flex-wrap gap-2">
        @can('update', $lead)
            <a href="{{ route('leads.edit', $lead) }}" class="btn btn-sm btn-primary">Ubah</a>
        @endcan
        <a href="{{ route('leads.index') }}" class="btn btn-sm btn-outline-secondary">Kembali</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <x-card class="shadow-sm mb-3"><div class="row g-2">
            <div class="col-md-6"><small class="text-muted d-block">Customer</small>{{ $lead->contact->name }}</div>
            <div class="col-md-6"><small class="text-muted d-block">Sales</small>{{ $lead->assignedSales?->name ?? '-' }}</div>
            <div class="col-md-6"><small class="text-muted d-block">Produk / Layanan</small>{{ $lead->product_or_service ?? '-' }}</div>
            <div class="col-md-6"><small class="text-muted d-block">Prioritas</small><x-status-badge prefix="prio" :value="$lead->priority" /></div>
            <div class="col-md-6"><small class="text-muted d-block">Estimasi Nilai</small>Rp {{ number_format($lead->estimated_value, 0, ',', '.') }}</div>
            <div class="col-md-6"><small class="text-muted d-block">Perkiraan Tutup</small>{{ $lead->expected_close_date?->format('d M Y') ?? '-' }}</div>
            <div class="col-12"><small class="text-muted d-block">Kebutuhan</small>{{ $lead->requirement ?? '-' }}</div>
            @if ($lead->pipeline_status === 'Lost')
                <div class="col-12 text-danger"><small class="d-block">Alasan Lost</small>{{ $lead->lost_reason }}</div>
            @endif
        </div></x-card>

        <x-card class="shadow-sm" title="Riwayat Follow-up">
            <div>
                @include('follow-ups._form', [
                    'followUp' => new \App\Models\FollowUp(),
                    'action' => route('follow-ups.store', $lead),
                ])
                <hr>
                <ul class="list-group">
                    @forelse ($lead->followUps as $followUp)
                        <li class="list-group-item">
                            <div class="d-flex flex-wrap justify-content-between gap-1">
                                <strong>{{ $followUp->channel?->value }}</strong>
                                <small class="text-muted">{{ $followUp->activity_datetime->format('d M Y H:i') }}</small>
                            </div>
                            <div>{{ $followUp->activity_summary }}</div>
                            @if ($followUp->next_followup_at)
                                <small class="text-muted">Berikutnya: {{ $followUp->next_followup_at->format('d M Y H:i') }}</small>
                            @endif
                            <div class="mt-1">
                                <a href="{{ route('follow-ups.edit', $followUp) }}" class="small">Ubah</a>
                            </div>
                        </li>
                    @empty
                        <li class="list-group-item text-muted">Belum ada follow-up.</li>
                    @endforelse
                </ul>
            </div>
        </x-card>
    </div>

    <div class="col-lg-5">
        @if (config('leadscoring.enabled'))
        <div class="card shadow-sm mb-3"><div class="card-header bg-white fw-semibold">Skor Lead</div>
            <div class="card-body">
                @if ($lead->lead_score !== null)
                    <div class="fs-3 fw-bold">{{ $lead->lead_score }}<small class="fs-6 text-muted"> / 100</small></div>
                    <small class="text-muted d-block mb-2">
                        Aturan {{ $lead->score_version }}, dihitung {{ $lead->scored_at?->format('d M Y H:i') }}
                    </small>
                @else
                    <p class="text-muted">Belum dihitung.</p>
                @endif
                @unless ($lead->isClosed())
                    <form method="POST" action="{{ route('leads.score', $lead) }}">
                        @csrf
                        <button class="btn btn-sm btn-outline-primary">Hitung skor</button>
                    </form>
                @endunless
                <small class="text-muted d-block mt-2">Poin dihitung dari prioritas, nilai estimasi, sumber, tipe kontak, serta kelengkapan WhatsApp dan email. Skor bersifat bantuan prioritas, bukan keputusan akhir.</small>
            </div>
        </div>
        @endif
        <div class="card shadow-sm"><div class="card-header bg-white fw-semibold">Ubah Tahapan Pipeline</div>
            <div class="card-body">
                @if ($lead->isClosed() && ! auth()->user()->isAdmin())
                    <p class="mb-0 text-muted">Lead ini sudah <strong>{{ $lead->pipeline_status }}</strong>. Hanya Admin yang dapat membukanya kembali.</p>
                @else
                <form method="POST" action="{{ route('leads.status', $lead) }}">
                    @csrf
                    @method('PATCH')
                    <select name="pipeline_status" class="form-select mb-2">
                        @foreach ($stages as $stage)
                            <option value="{{ $stage }}" @selected($lead->pipeline_status === $stage)>{{ $stage }}</option>
                        @endforeach
                    </select>
                    <input name="lost_reason" class="form-control mb-2 @error('lost_reason') is-invalid @enderror" placeholder="Alasan jika Lost">
                    @error('lost_reason')<div class="invalid-feedback d-block mb-2">{{ $message }}</div>@enderror
                    <button class="btn btn-primary w-100">Simpan Tahapan</button>
                    <small class="text-muted d-block mt-2">Won akan mengubah status customer menjadi Customer. Membuka kembali lead Won/Lost menghapus data penutupannya.</small>
                </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
