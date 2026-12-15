@extends('layouts.crm')
@section('title', $contact->name)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h4 class="mb-0">{{ $contact->name }} <small class="text-muted">{{ $contact->contact_code }}</small></h4>
    <div class="d-flex flex-wrap gap-2">
        @can('update', $contact)
            <a href="{{ route('contacts.edit', $contact) }}" class="btn btn-sm btn-primary">Ubah</a>
        @endcan
        <a href="{{ route('contacts.index') }}" class="btn btn-sm btn-outline-secondary">Kembali</a>
    </div>
</div>

<x-card class="shadow-sm mb-4">
    <div class="row g-2">
        <div class="col-md-4"><small class="text-muted d-block">Tipe</small>{{ $contact->contact_type }}</div>
        <div class="col-md-4"><small class="text-muted d-block">Perusahaan</small>{{ $contact->company_name ?? '-' }}</div>
        <div class="col-md-4"><small class="text-muted d-block">Status</small><x-status-badge prefix="life" :value="$contact->lifecycle_status" /></div>
        <div class="col-md-4"><small class="text-muted d-block">Email</small>{{ $contact->email ?? '-' }}</div>
        <div class="col-md-4"><small class="text-muted d-block">Telepon</small>{{ $contact->phone ?? '-' }}</div>
        <div class="col-md-4"><small class="text-muted d-block">Sales</small>{{ $contact->assignedSales?->name ?? '-' }}</div>
        <div class="col-12"><small class="text-muted d-block">Alamat</small>{{ $contact->address ?? '-' }}</div>
    </div>
</x-card>

<div class="row g-3">
    <div class="col-12">
        <x-card class="shadow-sm" title="Lead terkait" flush>
            <x-table :headers="['Lead', 'Tahap']" :empty="$contact->leads->isEmpty()" empty-text="Belum ada lead." icon="bi-bullseye">
                @foreach ($contact->leads as $lead)
                    <tr>
                        <td><a href="{{ route('leads.show', $lead) }}">{{ $lead->lead_title }}</a></td>
                        <td><x-status-badge prefix="stage" :value="$lead->pipeline_status" /></td>
                    </tr>
                @endforeach
            </x-table>
        </x-card>
    </div>
</div>
@endsection
