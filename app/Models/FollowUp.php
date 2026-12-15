<?php

namespace App\Models;

use App\Enums\FollowUpChannel;
use App\Models\Concerns\Auditable;
use Database\Factories\FollowUpFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/** @property Carbon|null $next_followup_at */
class FollowUp extends Model
{
    /** @use HasFactory<FollowUpFactory> */
    use Auditable, HasFactory;

    public const CHANNELS = [FollowUpChannel::Phone->value, FollowUpChannel::WhatsApp->value, FollowUpChannel::Email->value, FollowUpChannel::Meeting->value];

    /** Pilihan reminder (menit sebelum jadwal) => label. */
    public const REMINDER_OPTIONS = [15 => '15 menit sebelum', 30 => '30 menit sebelum', 60 => '1 jam sebelum', 1440 => '1 hari sebelum'];

    protected $fillable = [
        'lead_id', 'activity_datetime', 'channel', 'activity_summary',
        'followup_result', 'next_action', 'next_followup_at', 'reminder_minutes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'activity_datetime' => 'datetime',
            'next_followup_at' => 'datetime',
            'channel' => FollowUpChannel::class,
        ];
    }

    /** Reminder aktif bila waktu sekarang sudah masuk jendela pengingat sebelum jadwal. */
    public function isReminderActive(): bool
    {
        return $this->reminder_minutes !== null
            && $this->next_followup_at !== null
            && now()->gte($this->next_followup_at->copy()->subMinutes($this->reminder_minutes));
    }

    /** Terlambat bila jadwal follow-up sebelum awal hari ini. */
    public function isOverdue(): bool
    {
        return $this->next_followup_at !== null
            && $this->next_followup_at->lt(now()->startOfDay());
    }

    /** @return BelongsTo<Lead, $this> */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    /** @return BelongsTo<User, $this> */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Follow-up berjadwal milik lead aktif yang boleh dilihat pengguna.
     *
     * @param  Builder<FollowUp>  $query
     */
    #[Scope]
    protected function scheduledFor(Builder $query, User $user): void
    {
        $query->whereNotNull('next_followup_at')
            ->whereHas('lead', fn ($q) => $q->ownedBy($user)->active());
    }
}
