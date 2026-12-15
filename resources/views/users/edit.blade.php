@extends('layouts.crm')
@section('title', 'Ubah Akun')

@section('content')
<h4 class="mb-3">Ubah Akun: {{ $user->name }}</h4>
<form method="POST" action="{{ route('users.update', $user) }}" class="card card-body shadow-sm">
    @csrf
    @method('PUT')
    @include('users._form')
    <div class="mt-4">
        <button class="btn btn-primary">Perbarui</button>
        <a href="{{ route('users.index') }}" class="btn btn-link">Batal</a>
    </div>
</form>
@endsection
