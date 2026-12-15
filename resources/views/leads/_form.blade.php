@php
    $textFields = [
        'lead_title' => 'Judul Lead', 'product_or_service' => 'Produk / Layanan',
        'lead_source' => 'Sumber Lead', 'estimated_value' => 'Estimasi Nilai (Rp)',
        'expected_close_date' => 'Perkiraan Tanggal Tutup',
    ];
@endphp

<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label" for="contact_id">Customer / Calon Customer</label>
        <select id="contact_id" name="contact_id" class="form-select @error('contact_id') is-invalid @enderror">
            <option value="">{{ $lead->exists ? '— Pilih —' : '— Prospek baru / belum jadi customer —' }}</option>
            @foreach ($contacts as $contact)
                <option value="{{ $contact->id }}" @selected(old('contact_id', $lead->contact_id) == $contact->id)>{{ $contact->name }}</option>
            @endforeach
        </select>
        @error('contact_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    @unless ($lead->exists)
        <div class="col-12">
            <div class="border rounded p-3 bg-light">
                <div class="fw-semibold mb-1">Prospek baru</div>
                <div class="small text-muted mb-2">Isi bagian ini bila customer belum ada di daftar; kontak Prospect dibuat otomatis bersama lead.</div>
                <div class="row g-2">
                    @foreach (['new_contact_name' => 'Nama Kontak', 'new_contact_company' => 'Perusahaan', 'new_contact_email' => 'Email', 'new_contact_phone' => 'Telepon'] as $field => $label)
                        <div class="col-md-6">
                            <label class="form-label small" for="{{ $field }}">{{ $label }}</label>
                            <input id="{{ $field }}" name="{{ $field }}" class="form-control @error($field) is-invalid @enderror" value="{{ old($field) }}">
                            @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endunless

    <div class="col-md-6">
        <label class="form-label" for="priority">Prioritas</label>
        <select id="priority" name="priority" class="form-select">
            @foreach ($priorities as $priority)
                <option value="{{ $priority }}" @selected(old('priority', $lead->priority ?? 'Medium') === $priority)>{{ $priority }}</option>
            @endforeach
        </select>
    </div>

    @foreach ($textFields as $field => $label)
        <div class="col-md-6">
            <label class="form-label" for="{{ $field }}">{{ $label }}</label>
            <input id="{{ $field }}" name="{{ $field }}"
                   type="{{ $field === 'expected_close_date' ? 'date' : ($field === 'estimated_value' ? 'number' : 'text') }}"
                   @if ($field === 'estimated_value') step="0.01" min="0" @endif
                   class="form-control @error($field) is-invalid @enderror"
                   value="{{ old($field, $lead->$field) }}">
            @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    @endforeach

    @if (auth()->user()->isAdmin())
        <div class="col-md-6">
            <label class="form-label" for="assigned_sales_id">Sales Penanggung Jawab</label>
            <select id="assigned_sales_id" name="assigned_sales_id" class="form-select">
                <option value="">— Belum ditugaskan —</option>
                @foreach ($salesUsers as $sales)
                    <option value="{{ $sales->id }}" @selected(old('assigned_sales_id', $lead->assigned_sales_id) == $sales->id)>{{ $sales->name }}</option>
                @endforeach
            </select>
        </div>
    @endif

    <div class="col-12">
        <label class="form-label" for="requirement">Kebutuhan</label>
        <textarea id="requirement" name="requirement" rows="3" class="form-control">{{ old('requirement', $lead->requirement) }}</textarea>
    </div>
</div>
