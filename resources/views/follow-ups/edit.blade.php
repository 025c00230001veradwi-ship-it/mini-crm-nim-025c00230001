@extends('layouts.crm')
@section('title', 'Ubah Follow-up')

@section('content')
<h4 class="mb-3">Ubah Follow-up: {{ $followUp->lead->lead_title }}</h4>
<div class="card card-body shadow-sm">
    @include('follow-ups._form', [
        'followUp' => $followUp,
        'action' => route('follow-ups.update', $followUp),
    ])
</div>
<a href="{{ route('leads.show', $followUp->lead) }}" class="btn btn-link mt-3">Kembali ke lead</a>
@endsection
