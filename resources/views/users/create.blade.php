@extends('layouts.crm')
@section('title', 'Tambah Akun')

@section('content')
<h4 class="mb-3">Tambah Akun</h4>
<form method="POST" action="{{ route('users.store') }}" class="card card-body shadow-sm">
    @csrf
    @include('users._form')
    <div class="mt-4">
        <button class="btn btn-primary">Simpan</button>
        <a href="{{ route('users.index') }}" class="btn btn-link">Batal</a>
    </div>
</form>
@endsection
