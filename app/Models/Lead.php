<?php

namespace App\Models;

use App\Enums\PipelineStatus;
use App\Enums\Priority;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\OwnedByUser;
use App\Observers\LeadObserver;
use App\Services\Crm\LeadPipelineService;
use Database\Factories\LeadFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $contact_id
 * @property string $lead_code
 * @property string $lead_title
 * @property string|null $product_or_service
 * @property string|null $requirement
 * @property string|null $lead_source
 * @property string|null $estimated_value
 * @property string|null $priority
 * @property int|null $assigned_sales_id
 * @property Carbon|null $expected_close_date
 * @property string $pipeline_status
 * @property string|null $lost_reason
 * @property Carbon|null $closed_at
 * @property int|null $lead_score
 * @property string|null $score_version
 * @property Carbon|null $scored_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Contact $contact
 *
 * @method static Builder<static> ownedBy(User $user)
 */
#[ObservedBy([LeadObserver::class])]
class Lead extends Model
{
    /** @use HasFactory<LeadFactory> */
    use Auditable, HasFactory, OwnedByUser;

    public const STAGES = [PipelineStatus::New->value, PipelineStatus::Contacted->value, PipelineStatus::Qualified->value, PipelineStatus::Won->value, PipelineStatus::Lost->value];

    public const ACTIVE_STAGES = [PipelineStatus::New->value, PipelineStatus::Contacted->value, PipelineStatus::Qualified->value];

    public const PRIORITIES = [Priority::Low->value, Priority::Medium->value, Priority::High->value];

    /**
     * Status pipeline sengaja TIDAK masuk $fillable agar tidak bisa diubah
     * lewat input form biasa. Perubahan status hanya lewat method di bawah.
     */
    protected $fillable = [
        'contact_id', 'lead_title', 'product_or_service', 'requirement', 'lead_source',
        'estimated_value', 'priority', 'assigned_sales_id', 'expected_close_date',
    ];

    protected function casts(): array
    {
        return [
            'estimated_value' => 'decimal:2',
            'expected_close_date' => 'date',
            'closed_at' => 'datetime',
            'lead_score' => 'integer',
            'scored_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Lead $lead) {
            $lead->lead_code ??= 'LD-'.Str::upper(Str::random(6));
        });
    }

    /** @return BelongsTo<Contact, $this> */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    /** @return BelongsTo<User, $this> */
    public function assignedSales(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_sales_id');
    }

    /** @return HasMany<FollowUp, $this> */
    public function followUps(): HasMany
    {
        return $this->hasMany(FollowUp::class)->orderByDesc('activity_datetime');
    }

    /** @param Builder<Lead> $query */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereIn('pipeline_status', self::ACTIVE_STAGES);
    }

    /** @param Builder<Lead> $query */
    #[Scope]
    protected function search(Builder $query, ?string $term): void
    {
        $query->when($term, fn (Builder $q) => $q->where(fn (Builder $inner) => $inner
            ->where('lead_title', 'like', "%{$term}%")
            ->orWhere('lead_code', 'like', "%{$term}%")
            ->orWhereHas('contact', fn ($c) => $c
                ->where('name', 'like', "%{$term}%")
                ->orWhere('company_name', 'like', "%{$term}%"))));
    }

    /** @param Builder<Lead> $query */
    #[Scope]
    protected function atStage(Builder $query, ?string $stage): void
    {
        $query->when($stage, fn (Builder $q) => $q->where('pipeline_status', $stage));
    }

    /** @param Builder<Lead> $query */
    #[Scope]
    protected function withPriority(Builder $query, ?string $priority): void
    {
        $query->when($priority, fn (Builder $q) => $q->where('priority', $priority));
    }

    /** @param Builder<Lead> $query */
    #[Scope]
    protected function fromSource(Builder $query, ?string $source): void
    {
        $query->when($source, fn (Builder $q) => $q->where('lead_source', $source));
    }

    public function isClosed(): bool
    {
        return in_array($this->pipeline_status, [PipelineStatus::Won->value, PipelineStatus::Lost->value], true);
    }

    public function isWon(): bool
    {
        return $this->pipeline_status === PipelineStatus::Won->value;
    }

    public function isActive(): bool
    {
        return in_array($this->pipeline_status, self::ACTIVE_STAGES, true);
    }

    /** Lead Won: status ditutup dan kontak berubah menjadi Customer (Slide 3). */
    public function markAsWon(): void
    {
        app(LeadPipelineService::class)->markAsWon($this);
    }

    /** Lead Lost tetap disimpan sebagai riwayat (Slide 3). */
    public function markAsLost(string $reason): void
    {
        app(LeadPipelineService::class)->markAsLost($this, $reason);
    }

    /** Memindahkan lead ke tahap aktif dan menghapus data penutupan bila sebelumnya ditutup. */
    public function moveTo(string $stage): void
    {
        app(LeadPipelineService::class)->moveTo($this, $stage);
    }
}
