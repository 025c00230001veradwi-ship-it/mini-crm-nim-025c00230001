<?php

namespace App\Services\Crm;

use App\Models\FollowUp;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class FollowUpSchedule
{
    public const TABS = ['all', 'overdue', 'today', 'upcoming'];

    /** @return array<string, mixed> */
    public function listFor(User $user, mixed $rawTab, mixed $rawChannel, mixed $rawFrom, mixed $rawTo): array
    {
        $tab = is_string($rawTab) && in_array($rawTab, self::TABS, true) ? $rawTab : 'all';
        $channel = is_string($rawChannel) && in_array($rawChannel, FollowUp::CHANNELS, true) ? $rawChannel : null;
        $from = $this->dateInput($rawFrom);
        $to = $this->dateInput($rawTo);

        $followUps = $this->forTab($user, $tab)->with('lead.contact')
            ->when($channel, fn ($q) => $q->where('channel', $channel))
            ->when($from, fn ($q) => $q->whereDate('activity_datetime', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('activity_datetime', '<=', $to))
            ->orderBy($tab === 'all' ? 'activity_datetime' : 'next_followup_at', $tab === 'all' ? 'desc' : 'asc')
            ->orderByDesc('id')->paginate(15)->withQueryString();

        return ['followUps' => $followUps, 'tab' => $tab, 'counts' => $this->counts($user), 'channels' => FollowUp::CHANNELS, 'channel' => $channel, 'from' => $from, 'to' => $to];
    }

    /** @return Builder<FollowUp> */
    public function forTab(User $user, string $tab): Builder
    {
        return match ($tab) {
            'overdue' => FollowUp::query()->scheduledFor($user)->where('next_followup_at', '<', now()->startOfDay()),
            'today' => FollowUp::query()->scheduledFor($user)->whereBetween('next_followup_at', [now()->startOfDay(), now()->endOfDay()]),
            'upcoming' => FollowUp::query()->scheduledFor($user)->where('next_followup_at', '>', now()->endOfDay()),
            default => FollowUp::query()->whereHas('lead', fn ($q) => $q->ownedBy($user)),
        };
    }

    /** @return Collection<string, int<0, max>> */
    public function counts(User $user): Collection
    {
        return collect(self::TABS)->mapWithKeys(fn (string $tab) => [$tab => $this->forTab($user, $tab)->count()]);
    }

    private function dateInput(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^\d{4}\-\d{2}\-\d{2}$/', $value) ? $value : null;
    }
}
