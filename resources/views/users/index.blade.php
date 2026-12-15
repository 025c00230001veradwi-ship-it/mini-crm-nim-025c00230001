@extends('layouts.crm')
@section('title', 'Pengguna')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h4 class="mb-0">Pengguna</h4>
    <a href="{{ route('users.create') }}" class="btn btn-primary btn-sm">+ Tambah Akun Sales</a>
</div>

<div class="card shadow-sm"><div class="table-responsive">
<table class="table table-hover align-middle mb-0">
    <thead class="table-light"><tr><th>Nama</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
    <tbody>
    @foreach ($users as $user)
        <tr>
            <td>{{ $user->name }}</td>
            <td>{{ $user->username ?? '-' }}</td>
            <td>{{ $user->email }}</td>
            <td>{{ ucfirst($user->role) }}</td>
            <td><span class="badge {{ $user->account_status === 'aktif' ? 'bg-success' : 'bg-secondary' }}">{{ $user->account_status }}</span></td>
            <td class="text-end text-nowrap">
                <a href="{{ route('users.edit', $user) }}" class="btn btn-sm btn-outline-primary">Ubah</a>
                @if ($user->id !== auth()->id())
                    <form action="{{ route('users.destroy', $user) }}" method="POST" class="d-inline" data-confirm="Hapus akun ini?">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">Hapus</button>
                    </form>
                @endif
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
</div></div>
<div class="mt-3">{{ $users->links() }}</div>
@endsection
