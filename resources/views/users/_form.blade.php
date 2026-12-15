<div class="row g-3">
    @foreach ([
        'name' => 'Nama lengkap', 'username' => 'Username', 'email' => 'Email', 'phone' => 'Telepon',
    ] as $field => $label)
        <div class="col-md-6">
            <label class="form-label" for="{{ $field }}">{{ $label }}</label>
            <input id="{{ $field }}" name="{{ $field }}" class="form-control @error($field) is-invalid @enderror"
                   value="{{ old($field, $user->$field) }}">
            @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    @endforeach

    <div class="col-md-6">
        <label class="form-label" for="role">Role</label>
        <select id="role" name="role" class="form-select">
            @foreach (\App\Models\User::ROLES as $role)
                <option value="{{ $role }}" @selected(old('role', $user->role ?? 'sales') === $role)>{{ ucfirst($role) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="account_status">Status akun</label>
        <select id="account_status" name="account_status" class="form-select">
            @foreach (\App\Models\User::STATUSES as $status)
                <option value="{{ $status }}" @selected(old('account_status', $user->account_status ?? 'aktif') === $status)>{{ $status }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="password">Password {{ $user->exists ? '(kosongkan jika tidak diubah)' : '' }}</label>
        <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror">
        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>
