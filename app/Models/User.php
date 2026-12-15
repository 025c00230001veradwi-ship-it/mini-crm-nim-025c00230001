<?php

namespace App\Models;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\Concerns\Auditable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasFactory, Notifiable;

    public const ROLES = [Role::Admin->value, Role::Sales->value];

    public const STATUSES = [AccountStatus::Active->value, AccountStatus::Inactive->value];

    /**
     * role dan account_status sengaja TIDAK masuk $fillable (sama seperti Lead::pipeline_status):
     * keduanya menentukan hak akses, jadi hanya boleh diisi eksplisit lewat forceFill()
     * setelah lolos UserRequest + UserPolicy (lihat UserController).
     */
    protected $fillable = [
        'name', 'username', 'email', 'password', 'phone',
    ];

    protected $hidden = ['password', 'remember_token'];

    /** @var array<string, mixed> */
    protected $attributes = [
        'account_status' => 'aktif',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin->value;
    }

    public function isActive(): bool
    {
        return $this->account_status === AccountStatus::Active->value;
    }

    /** @return HasMany<Contact, $this> */
    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class, 'assigned_sales_id');
    }

    /** @return HasMany<Lead, $this> */
    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class, 'assigned_sales_id');
    }

    public function hasAssignedRecords(): bool
    {
        return $this->contacts()->exists() || $this->leads()->exists();
    }

    /**
     * Aturan validasi untuk kolom assigned_sales_id: hanya akun Sales yang aktif.
     * $currentId (Sales yang sedang menjabat) tetap diizinkan agar edit data lama tidak gagal.
     */
    public static function assignableRule(?int $currentId = null): Exists
    {
        return Rule::exists('users', 'id')->where(fn ($q) => $q
            ->where('role', 'sales')
            ->where(fn ($w) => $w->where('account_status', 'aktif')
                ->when($currentId, fn ($x) => $x->orWhere('id', $currentId))));
    }

    /** @return Collection<int, static> */
    public static function salesOptions(): Collection
    {
        return static::query()
            ->where('role', 'sales')
            ->where('account_status', 'aktif')
            ->orderBy('name')
            ->get();
    }
}
