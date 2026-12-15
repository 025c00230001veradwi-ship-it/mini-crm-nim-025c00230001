<?php

namespace App\Services\Crm;

use App\Enums\PipelineStatus;
use App\Models\Lead;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Agregasi laporan lead: lead masuk (menurut tanggal dibuat) dan penutupan (menurut tanggal ditutup). */
class LeadReport
{
    /** @return array{from: CarbonImmutable, to: CarbonImmutable} */
    public function period(?string $from, ?string $to): array
    {
        return [
            'from' => CarbonImmutable::parse($from ?? now()->startOfMonth()->toDateString())->startOfDay(),
            'to' => CarbonImmutable::parse($to ?? now()->toDateString())->endOfDay(),
        ];
    }

    /**
     * @param  array{from: CarbonImmutable, to: CarbonImmutable}  $period
     * @return array<string, mixed>
     */
    public function build(User $user, array $period): array
    {
        $created = $this->created($user, $period);
        $closed = $this->closed($user, $period);

        return [
            'byStage' => $this->byStage($created()),
            'closedByStage' => $this->byStage($closed()),
            'bySales' => $this->bySales($created, $closed),
        ];
    }

    /**
     * @param  array{from: CarbonImmutable, to: CarbonImmutable}  $period
     * @return \Closure(): Builder<Lead>
     */
    private function created(User $user, array $period): \Closure
    {
        return fn () => Lead::query()->ownedBy($user)->whereBetween('created_at', [$period['from'], $period['to']]);
    }

    /**
     * @param  array{from: CarbonImmutable, to: CarbonImmutable}  $period
     * @return \Closure(): Builder<Lead>
     */
    private function closed(User $user, array $period): \Closure
    {
        return fn () => Lead::query()->ownedBy($user)
            ->whereIn('pipeline_status', [PipelineStatus::Won->value, PipelineStatus::Lost->value])
            ->whereBetween('closed_at', [$period['from'], $period['to']]);
    }

    /**
     * @param  Builder<Lead>  $query
     * @return Collection<string, Lead>
     */
    private function byStage(Builder $query): Collection
    {
        return $query->selectRaw('pipeline_status, COUNT(*) AS total, COALESCE(SUM(estimated_value), 0) AS value')
            ->groupBy('pipeline_status')->get()->keyBy('pipeline_status');
    }

    /** @return Collection<int, object> */
    private function bySales(\Closure $created, \Closure $closed): Collection
    {
        $createdBySales = $created()->selectRaw('assigned_sales_id, COUNT(*) AS total')
            ->groupBy('assigned_sales_id')->get()->keyBy(fn ($row) => (int) $row->assigned_sales_id);

        $wonBySales = $closed()->where('pipeline_status', PipelineStatus::Won->value)
            ->selectRaw('assigned_sales_id, COUNT(*) AS won, COALESCE(SUM(estimated_value), 0) AS won_value')
            ->groupBy('assigned_sales_id')->get()->keyBy(fn ($row) => (int) $row->assigned_sales_id);

        return $createdBySales->keys()->merge($wonBySales->keys())->unique()->values()
            ->map(fn (int $id) => (object) [
                'assigned_sales_id' => $id ?: null,
                'total' => $createdBySales[$id]->total ?? 0,
                'won' => $wonBySales[$id]->won ?? 0,
                'won_value' => $wonBySales[$id]->won_value ?? 0,
            ]);
    }
}
