@extends('layouts.crm')
@section('title', 'Tambah Lead')

@section('content')
<h4 class="mb-3">Tambah Lead</h4>
<form method="POST" action="{{ route('leads.store') }}" class="card card-body shadow-sm">
    @csrf
    @include('leads._form')
    <div class="mt-4">
        <button class="btn btn-primary">Simpan</button>
        <a href="{{ route('leads.index') }}" class="btn btn-link">Batal</a>
    </div>
</form>
@endsection
