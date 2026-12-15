@extends('layouts.crm')
@section('title', 'Tambah Customer')

@section('content')
<h4 class="mb-3">Tambah Customer</h4>
<form method="POST" action="{{ route('contacts.store') }}" class="card card-body shadow-sm">
    @csrf
    @include('contacts._form')
    <div class="mt-4">
        <button class="btn btn-primary">Simpan</button>
        <a href="{{ route('contacts.index') }}" class="btn btn-link">Batal</a>
    </div>
</form>
@endsection
