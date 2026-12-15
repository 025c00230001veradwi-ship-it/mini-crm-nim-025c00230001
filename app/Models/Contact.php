<?php

namespace App\Models;

use App\Enums\ContactSegment;
use App\Enums\ContactType;
use App\Enums\LifecycleStatus;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\OwnedByUser;
use Database\Factories\ContactFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $contact_code
 * @property string $name
 * @property string|null $contact_type
 * @property string|null $company_name
 * @property string|null $contact_person
 * @property string|null $job_title
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $whatsapp
 * @property string|null $address
 * @property string|null $city
 * @property string|null $province
 * @property string|null $postal_code
 * @property string|null $country
 * @property string|null $website
 * @property string|null $industry
 * @property string|null $segment
 * @property string|null $source
 * @property string|null $lifecycle_status
 * @property int|null $assigned_sales_id
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read int|null $leads_count
 * @property-read string|null $last_contact_at
 * @property-read string $display_name
 *
 * @method static Builder<static> ownedBy(User $user)
 */
class Contact extends Model
{
    /** @use HasFactory<ContactFactory> */
    use Auditable, HasFactory, OwnedByUser;

    public const TYPES = [ContactType::Individual->value, ContactType::Company->value];

    public const SEGMENTS = [ContactSegment::Regular->value, ContactSegment::Prioritas->value, ContactSegment::VIP->value];

    public const LIFECYCLES = [LifecycleStatus::Prospect->value, LifecycleStatus::Customer->value];

    /** Filter query-string => kolom tabel. Nilai hanya dipakai sebagai parameter terikat. */
    public const FILTERS = [
        'status' => 'lifecycle_status',
        'type' => 'contact_type',
        'segment' => 'segment',
        'source' => 'source',
        'industry' => 'industry',
        'city' => 'city',
    ];

    protected $fillable = [
        'name', 'contact_type', 'company_name', 'contact_person', 'job_title', 'email',
        'phone', 'whatsapp', 'address', 'city', 'province', 'postal_code', 'country',
        'website', 'industry', 'segment', 'source', 'lifecycle_status', 'assigned_sales_id', 'notes',
    ];

    protected static function booted(): void
    {
        static::creating(function (Contact $contact) {
            $contact->contact_code ??= 'CTC-'.Str::upper(Str::random(6));
        });

    }

    /** @return BelongsTo<User, $this> */
    public function assignedSales(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_sales_id');
    }

    /** @return HasMany<Lead, $this> */
    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    /**
     * Seluruh follow-up customer ini melalui lead-nya (Contact -> Lead -> FollowUp).
     *
     * @return HasManyThrough<FollowUp, Lead, $this>
     */
    public function followUps(): HasManyThrough
    {
        return $this->hasManyThrough(FollowUp::class, Lead::class);
    }

    /**
     * Mutator: email selalu disimpan huruf kecil tanpa spasi agar pencarian dan unique konsisten.
     *
     * @return Attribute<string|null, string|null>
     */
    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => $value === null || trim($value) === '' ? null : mb_strtolower(trim($value)),
        );
    }

    /**
     * Accessor: nama tampilan, "Nama (Perusahaan)" bila ada perusahaan.
     *
     * @return Attribute<string, never>
     */
    protected function displayName(): Attribute
    {
        return Attribute::get(fn () => $this->company_name ? "{$this->name} ({$this->company_name})" : $this->name);
    }

    /**
     * @param  Builder<Contact>  $query
     * @return Builder<Contact>
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when($term, fn (Builder $q) => $q->where(fn (Builder $inner) => $inner
            ->where('name', 'like', "%{$term}%")
            ->orWhere('company_name', 'like', "%{$term}%")
            ->orWhere('email', 'like', "%{$term}%")));
    }

    /**
     * Filter daftar customer: kolom daftar-putih, rentang tanggal dibuat.
     *
     * @param  Builder<Contact>  $query
     * @param  array<string, ?string>  $params
     * @return Builder<Contact>
     */
    public function scopeFilter(Builder $query, array $params): Builder
    {
        foreach (self::FILTERS as $param => $column) {
            if ($value = $params[$param] ?? null) {
                $query->where($column, $value);
            }
        }

        return $query
            ->when($params['from'] ?? null, fn (Builder $q, string $d) => $q->whereDate('created_at', '>=', $d))
            ->when($params['to'] ?? null, fn (Builder $q, string $d) => $q->whereDate('created_at', '<=', $d));
    }
}
