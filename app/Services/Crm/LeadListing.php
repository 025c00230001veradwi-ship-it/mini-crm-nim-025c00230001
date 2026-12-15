<?php

namespace App\Services\Crm;

use App\Models\Lead;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/** Pencarian, penyaringan, dan ringkasan daftar lead. */
class LeadListing
{
    /**
     * @param  array{search?: ?string, stage?: ?string, priority?: ?string, source?: ?string}  $filters
     * @return Builder<Lead>
     */
    public function query(User $user, array $filters): Builder
    {
        return Lead::query()
            ->ownedBy($user)
            ->with(['contact', 'assignedSales'])
            ->search($filters['search'] ?? null)
            ->atStage($filters['stage'] ?? null)
            ->withPriority($filters['priority'] ?? null)
            ->fromSource($filters['source'] ?? null);
    }

    /**
     * @param  array{search?: ?string, stage?: ?string, priority?: ?string, source?: ?string}  $filters
     * @return LengthAwarePaginator<int, Lead>
     */
    public function paginate(User $user, array $filters, int $perPage = 10): LengthAwarePaginator
    {
        return $this->query($user, $filters)->latest()->orderByDesc('id')->paginate($perPage)->withQueryString();
    }

    /** @return Collection<(int|string), Lead> jumlah dan nilai per tahap */
    public function stageTotals(User $user): Collection
    {
        return Lead::query()->ownedBy($user)
            ->selectRaw('pipeline_status, COUNT(*) AS total, COALESCE(SUM(estimated_value), 0) AS value')
            ->groupBy('pipeline_status')
            ->get()
            ->keyBy('pipeline_status');
    }

    /** @return Collection<int, string> */
    public function sources(User $user): Collection
    {
        return Lead::query()->ownedBy($user)
            ->whereNotNull('lead_source')->where('lead_source', '!=', '')
            ->distinct()->orderBy('lead_source')->pluck('lead_source');
    }

    /** @return array<string, mixed> */
    public function listFor(User $user, Request $request): array
    {
        $filters = [
            'search' => $this->textInput($request, 'search'),
            'stage' => $this->textInput($request, 'stage'),
            'priority' => $this->textInput($request, 'priority'),
            'source' => $this->textInput($request, 'source'),
        ];

        return [
            'leads' => $this->paginate($user, $filters),
            'stages' => Lead::STAGES,
            'priorities' => Lead::PRIORITIES,
            'sources' => $this->sources($user),
            'counts' => $this->stageTotals($user),
            'search' => $filters['search'],
        ];
    }

    /** @return Collection<(int|string), Collection<int, Lead>> */
    public function pipelineByStage(User $user): Collection
    {
        return Lead::query()
            ->ownedBy($user)
            ->with('contact')
            ->latest()
            ->get()
            ->toBase()
            ->groupBy('pipeline_status');
    }

    private function textInput(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
