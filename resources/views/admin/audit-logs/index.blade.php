@extends('layouts.crm')

@section('title', 'Jejak Audit')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h4 mb-0">Jejak Audit</h1>
    <form method="GET" class="d-flex flex-wrap gap-2">
        <select name="type" class="form-select form-select-sm" aria-label="Entitas">
            <option value="">Semua entitas</option>
            @foreach ($types as $t)
                <option value="{{ $t }}" @selected($type === $t)>{{ $t }}</option>
            @endforeach
        </select>
        <select name="action" class="form-select form-select-sm" aria-label="Aksi">
            <option value="">Semua aksi</option>
            @foreach (['created' => 'Dibuat', 'updated' => 'Diubah', 'deleted' => 'Dihapus'] as $value => $label)
                <option value="{{ $value }}" @selected($action === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="btn btn-sm btn-primary">Terapkan</button>
    </form>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Entitas</th><th>Deskripsi</th><th>IP</th></tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td class="text-nowrap small">{{ $log->created_at?->format('d M Y H:i:s') }}</td>
                        <td>{{ $log->user?->name ?? 'Sistem' }}</td>
                        <td><span class="badge text-bg-secondary">{{ $log->action }}</span></td>
                        <td>{{ $log->model_type }} <span class="text-muted">#{{ $log->model_id }}</span></td>
                        <td class="small">{{ $log->description }}</td>
                        <td class="small text-muted">{{ $log->ip_address }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada catatan audit.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $logs->links() }}</div>
@endsection
