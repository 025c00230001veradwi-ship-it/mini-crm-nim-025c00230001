<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UserRequest extends FormRequest
{
    /** Dijalankan sebelum validasi: pengguna non-Admin langsung mendapat 403. */
    public function authorize(): bool
    {
        $user = $this->route('user');

        return $user instanceof User
            ? $this->user()->can('update', $user)
            : $this->user()->can('create', User::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $userId = $this->route('user')?->id;

        return [
            'name' => ['required', 'string', 'max:150'],
            'username' => ['nullable', 'string', 'max:50', Rule::unique('users', 'username')->ignore($userId)],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($userId)],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(User::ROLES)],
            'account_status' => ['required', Rule::in(User::STATUSES)],
            // Wajib saat membuat akun; opsional saat diubah (kosong = password tidak berubah).
            'password' => [$userId ? 'nullable' : 'required', 'string', 'min:8'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $target = $this->route('user');

            if (! $target instanceof User || ! $target->is($this->user())) {
                return;
            }

            // Admin tidak boleh mengubah role/status akunnya sendiri (mencegah terkunci dari sistem).
            if ($this->input('role') !== $target->role) {
                $validator->errors()->add('role', 'Anda tidak dapat mengubah role akun Anda sendiri.');
            }

            if ($this->input('account_status') !== $target->account_status) {
                $validator->errors()->add('account_status', 'Anda tidak dapat mengubah status akun Anda sendiri.');
            }
        });
    }

    /** @return array<string, mixed> */
    public function payload(): array
    {
        $data = $this->validated();

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        return $data;
    }
}
