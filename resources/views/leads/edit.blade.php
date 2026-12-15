@extends('layouts.crm')
@section('title', 'Ubah Lead')

@section('content')
<h4 class="mb-3">Ubah Lead: {{ $lead->lead_title }}</h4>
<form method="POST" action="{{ route('leads.update', $lead) }}" class="card card-body shadow-sm">
    @csrf
    @method('PUT')
    @include('leads._form')
    <div class="mt-4">
        <button class="btn btn-primary">Perbarui</button>
        <a href="{{ route('leads.show', $lead) }}" class="btn btn-link">Batal</a>
    </div>
</form>
@endsection
