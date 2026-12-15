@php
    $textFields = [
        'name' => 'Nama', 'company_name' => 'Perusahaan', 'contact_person' => 'Contact Person', 'job_title' => 'Jabatan',
        'email' => 'Email', 'phone' => 'Telepon', 'whatsapp' => 'WhatsApp',
        'city' => 'Kota', 'province' => 'Provinsi', 'postal_code' => 'Kode Pos',
        'country' => 'Negara', 'website' => 'Website', 'industry' => 'Industri',
        'source' => 'Sumber',
    ];
@endphp

<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label" for="contact_type">Tipe</label>
        <select id="contact_type" name="contact_type" class="form-select @error('contact_type') is-invalid @enderror">
            @foreach (\App\Models\Contact::TYPES as $type)
                <option value="{{ $type }}" @selected(old('contact_type', $contact->contact_type) === $type)>{{ $type }}</option>
            @endforeach
        </select>
        @error('contact_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label class="form-label" for="lifecycle_status">Status</label>
        <select id="lifecycle_status" name="lifecycle_status" class="form-select @error('lifecycle_status') is-invalid @enderror">
            @foreach (\App\Models\Contact::LIFECYCLES as $status)
                <option value="{{ $status }}" @selected(old('lifecycle_status', $contact->lifecycle_status) === $status)>{{ $status }}</option>
            @endforeach
        </select>
        @error('lifecycle_status')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label class="form-label" for="segment">Segmen</label>
        @php $segments = array_values(array_unique(array_filter([...\App\Models\Contact::SEGMENTS, $contact->segment]))); @endphp
        <select id="segment" name="segment" class="form-select @error('segment') is-invalid @enderror">
            <option value="">— Tanpa segmen —</option>
            @foreach ($segments as $segment)
                <option value="{{ $segment }}" @selected(old('segment', $contact->segment) === $segment)>{{ $segment }}</option>
            @endforeach
        </select>
        @error('segment')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    @foreach ($textFields as $field => $label)
        <div class="col-md-6">
            <label class="form-label" for="{{ $field }}">{{ $label }}</label>
            <input id="{{ $field }}" name="{{ $field }}" class="form-control @error($field) is-invalid @enderror"
                   value="{{ old($field, $contact->$field) }}">
            @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    @endforeach

    @if (auth()->user()->isAdmin())
        <div class="col-md-6">
            <label class="form-label" for="assigned_sales_id">Sales Penanggung Jawab</label>
            <select id="assigned_sales_id" name="assigned_sales_id" class="form-select">
                <option value="">— Belum ditugaskan —</option>
                @foreach ($salesUsers as $sales)
                    <option value="{{ $sales->id }}" @selected(old('assigned_sales_id', $contact->assigned_sales_id) == $sales->id)>{{ $sales->name }}</option>
                @endforeach
            </select>
        </div>
    @endif

    <div class="col-12">
        <label class="form-label" for="address">Alamat</label>
        <textarea id="address" name="address" rows="2" class="form-control">{{ old('address', $contact->address) }}</textarea>
    </div>
    <div class="col-12">
        <label class="form-label" for="notes">Catatan</label>
        <textarea id="notes" name="notes" rows="2" class="form-control">{{ old('notes', $contact->notes) }}</textarea>
    </div>
</div>
