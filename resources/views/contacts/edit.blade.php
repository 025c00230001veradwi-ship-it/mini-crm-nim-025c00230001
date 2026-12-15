@extends('layouts.crm')
@section('title', 'Ubah Customer')

@section('content')
<h4 class="mb-3">Ubah Customer: {{ $contact->name }}</h4>
<form method="POST" action="{{ route('contacts.update', $contact) }}" class="card card-body shadow-sm">
    @csrf
    @method('PUT')
    @include('contacts._form')
    <div class="mt-4">
        <button class="btn btn-primary">Perbarui</button>
        <a href="{{ route('contacts.show', $contact) }}" class="btn btn-link">Batal</a>
    </div>
</form>
@endsection
