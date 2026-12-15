{{-- Dipakai untuk menambah (store) dan mengubah (update) follow-up. --}}
<form method="POST" action="{{ $action }}" class="row g-2">
    @csrf
    @if ($followUp->exists)
        @method('PUT')
    @endif

    <div class="col-md-4">
        <label class="form-label small">Waktu aktivitas</label>
        <input type="datetime-local" name="activity_datetime" required
               class="form-control @error('activity_datetime') is-invalid @enderror"
               value="{{ old('activity_datetime', $followUp->activity_datetime?->format('Y-m-d\TH:i')) }}">
        @error('activity_datetime')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label small">Kanal</label>
        <select name="channel" class="form-select">
            @foreach (\App\Models\FollowUp::CHANNELS as $channel)
                <option value="{{ $channel }}" @selected(old('channel', $followUp->channel?->value) === $channel)>{{ $channel }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label small">Jadwal berikutnya</label>
        <input type="datetime-local" name="next_followup_at"
               class="form-control @error('next_followup_at') is-invalid @enderror"
               value="{{ old('next_followup_at', $followUp->next_followup_at?->format('Y-m-d\TH:i')) }}">
        @error('next_followup_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label small">Reminder</label>
        <select name="reminder_minutes" class="form-select @error('reminder_minutes') is-invalid @enderror">
            <option value="">Tanpa reminder</option>
            @foreach (\App\Models\FollowUp::REMINDER_OPTIONS as $minutes => $label)
                <option value="{{ $minutes }}" @selected((string) old('reminder_minutes', $followUp->reminder_minutes) === (string) $minutes)>{{ $label }}</option>
            @endforeach
        </select>
        @error('reminder_minutes')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <textarea name="activity_summary" rows="2" required placeholder="Ringkasan aktivitas"
                  class="form-control @error('activity_summary') is-invalid @enderror">{{ old('activity_summary', $followUp->activity_summary) }}</textarea>
        @error('activity_summary')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <input name="followup_result" class="form-control" placeholder="Hasil tindak lanjut"
               value="{{ old('followup_result', $followUp->followup_result) }}">
    </div>
    <div class="col-md-6">
        <input name="next_action" class="form-control" placeholder="Tindakan berikutnya"
               value="{{ old('next_action', $followUp->next_action) }}">
    </div>
    <div class="col-12">
        <button class="btn btn-sm btn-primary">{{ $followUp->exists ? 'Perbarui Follow-up' : 'Catat Follow-up' }}</button>
    </div>
</form>
