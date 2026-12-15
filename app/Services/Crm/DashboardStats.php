<?php

namespace App\Services\Crm;

use App\Enums\LifecycleStatus;
use App\Enums\PipelineStatus;
use App\Models\Contact;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Read-model dashboard. Semua agregasi dikerjakan SQL (COUNT/SUM + GROUP BY) sehingga memori PHP
 * tetap O(1) terhadap jumlah baris; tidak ada koleksi model yang di-hydrate untuk dihitung ulang.
 * Pembatasan kepemilikan memakai scope ownedBy()/scheduledFor() yang sama dengan modul lain.
 */
class DashboardStats
{
    private const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    /**
     * @return array{
     *     stats: array<string, int|float|null>,
     *     byStage: Collection<string, object{total: int, value: float}&\stdClass>,
     *     sources: Collection<int, array{label: string, total: int}>,
     *     trend: array{labels: list<string>, leads: list<int>, won: list<float>}
     * }
     */
    public function for(User $user): array
    {
        $byStage = $this->leadsByStage($user);

        return [
            'stats' => $this->summary($user, $byStage),
            'byStage' => $byStage,
            'sources' => $this->sources($user),
            'trend' => $this->monthlyTrend($user),
        ];
    }

    /** @return array<string, mixed> */
    public function overview(User $user): array
    {
        return [
            ...$this->for($user),
            'channelChart' => $this->channelActivity($user),
            'stages' => Lead::STAGES,
            'upcoming' => $this->upcomingFollowUps($user),
            'overdueList' => $this->overdueFollowUps($user),
            'recentLeads' => $this->recentLeads($user),
        ];
    }

    /** @return EloquentCollection<int, FollowUp> */
    public function upcomingFollowUps(User $user, int $limit = 5): EloquentCollection
    {
        return FollowUp::query()->scheduledFor($user)
            ->with('lead.contact')
            ->where('next_followup_at', '>=', now())
            ->orderBy('next_followup_at')
            ->limit($limit)
            ->get();
    }

    /** @return EloquentCollection<int, FollowUp> */
    public function overdueFollowUps(User $user, int $limit = 5): EloquentCollection
    {
        return FollowUp::query()->scheduledFor($user)
            ->with('lead.contact')
            ->where('next_followup_at', '<', now()->startOfDay())
            ->orderBy('next_followup_at')
            ->limit($limit)
            ->get();
    }

    /** @return EloquentCollection<int, Lead> */
    public function recentLeads(User $user, int $limit = 5): EloquentCollection
    {
        return Lead::query()->ownedBy($user)
            ->with('contact')
            ->latest()
            ->limit($limit)
            ->get();
    }

    /** @return Collection<string, object{total: int, value: float}&\stdClass> */
    public function leadsByStage(User $user): Collection
    {
        return Lead::query()->ownedBy($user)
            ->selectRaw('pipeline_status, COUNT(*) AS total, COALESCE(SUM(estimated_value), 0) AS value')
            ->groupBy('pipeline_status')
            ->get()
            ->mapWithKeys(fn ($row) => [(string) $row->getAttribute('pipeline_status') => (object) [
                'total' => (int) $row->getAttribute('total'),
                'value' => (float) $row->getAttribute('value'),
            ]]);
    }

    /**
     * @param  Collection<string, object{total: int, value: float}&\stdClass>  $byStage
     * @return array<string, int|float|null>
     */
    private function summary(User $user, Collection $byStage): array
    {
        $won = $byStage->get(PipelineStatus::Won->value);
        $lost = $byStage->get(PipelineStatus::Lost->value);
        $wonCount = $won->total ?? 0;
        $lostCount = $lost->total ?? 0;
        $closed = $wonCount + $lostCount;

        $active = $byStage->only(Lead::ACTIVE_STAGES);

        $startOfDay = now()->startOfDay();
        $followUps = FollowUp::query()->scheduledFor($user)
            ->selectRaw('SUM(CASE WHEN next_followup_at >= ? AND next_followup_at < ? THEN 1 ELSE 0 END) AS due_today', [$startOfDay, $startOfDay->copy()->addDay()])
            ->selectRaw('SUM(CASE WHEN next_followup_at < ? THEN 1 ELSE 0 END) AS overdue', [$startOfDay])
            ->first();

        return [
            'totalContacts' => Contact::query()->ownedBy($user)->count(),
            'totalCustomers' => Contact::query()->ownedBy($user)->where('lifecycle_status', LifecycleStatus::Customer->value)->count(),
            'totalLeads' => (int) $byStage->sum('total'),
            'activeLeads' => (int) $active->sum('total'),
            'pipelineValue' => (float) $active->sum('value'),
            'wonCount' => $wonCount,
            'lostCount' => $lostCount,
            'wonValue' => (float) ($won->value ?? 0),
            'winRate' => $closed > 0 ? (int) round($wonCount / $closed * 100) : null,
            'dueToday' => (int) ($followUps?->getAttribute('due_today') ?? 0),
            'overdue' => (int) ($followUps?->getAttribute('overdue') ?? 0),
        ];
    }

    /** @return Collection<int, array{label: string, total: int}> */
    public function sources(User $user): Collection
    {
        return Lead::query()->ownedBy($user)
            ->selectRaw('lead_source, COUNT(*) AS total')
            ->groupBy('lead_source')
            ->orderByDesc('total')
            ->limit(6)
            ->get()
            ->map(fn ($row) => [
                'label' => (string) ($row->getAttribute('lead_source') ?: 'Tidak diketahui'),
                'total' => (int) $row->getAttribute('total'),
            ]);
    }

    /**
     * Tren 6 bulan terakhir: lead baru (created_at) dan nilai Won (closed_at), dikelompokkan di SQL.
     *
     * @return array{labels: list<string>, leads: list<int>, won: list<float>}
     */
    public function monthlyTrend(User $user): array
    {
        $start = CarbonImmutable::now()->startOfMonth()->subMonths(5);

        $months = [];
        for ($i = 0; $i < 6; $i++) {
            $month = $start->addMonths($i);
            $months[$month->format('Y-m')] = ['label' => self::MONTHS[$month->month - 1].' '.$month->year, 'leads' => 0, 'won' => 0.0];
        }

        $created = $this->monthExpression('created_at');
        $newLeads = Lead::query()->ownedBy($user)->where('created_at', '>=', $start)
            ->selectRaw("{$created} AS ym, COUNT(*) AS total")->groupBy('ym')->get();
        foreach ($newLeads as $row) {
            $key = (string) $row->getAttribute('ym');
            if (isset($months[$key])) {
                $months[$key]['leads'] = (int) $row->getAttribute('total');
            }
        }

        $closedMonth = $this->monthExpression('closed_at');
        $wonRows = Lead::query()->ownedBy($user)
            ->where('pipeline_status', PipelineStatus::Won->value)->where('closed_at', '>=', $start)
            ->selectRaw("{$closedMonth} AS ym, COALESCE(SUM(estimated_value), 0) AS value")->groupBy('ym')->get();
        foreach ($wonRows as $row) {
            $key = (string) $row->getAttribute('ym');
            if (isset($months[$key])) {
                $months[$key]['won'] = (float) $row->getAttribute('value');
            }
        }

        return [
            'labels' => array_column($months, 'label'),
            'leads' => array_column($months, 'leads'),
            'won' => array_column($months, 'won'),
        ];
    }

    /**
     * Jumlah aktivitas follow-up per kanal untuk grafik dashboard.
     *
     * Memakai Query Builder murni (DB::table + join + groupBy), berdampingan dengan Eloquent di
     * method lain. Pembatasan kepemilikan sama dengan scope ownedBy(): Admin semua, Sales miliknya.
     *
     * @return array{labels: list<string>, counts: list<int>}
     */
    public function channelActivity(User $user): array
    {
        $totals = DB::table('follow_ups')
            ->join('leads', 'leads.id', '=', 'follow_ups.lead_id')
            ->when(! $user->isAdmin(), fn ($query) => $query->where('leads.assigned_sales_id', $user->id))
            ->select('follow_ups.channel', DB::raw('COUNT(*) AS total'))
            ->groupBy('follow_ups.channel')
            ->pluck('total', 'channel');

        return [
            'labels' => FollowUp::CHANNELS,
            'counts' => array_map(fn (string $channel) => (int) ($totals[$channel] ?? 0), FollowUp::CHANNELS),
        ];
    }

    /** Ekspresi "YYYY-MM" sesuai driver; kolom berasal dari kode, bukan input pengguna. */
    private function monthExpression(string $column): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => "strftime('%Y-%m', {$column})",
            'pgsql' => "to_char({$column}, 'YYYY-MM')",
            default => "DATE_FORMAT({$column}, '%Y-%m')",
        };
    }
}
