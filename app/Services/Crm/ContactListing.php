<?php

namespace App\Services\Crm;

use App\Enums\ContactSegment;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/** Penyaringan, pengurutan, dan ringkasan daftar customer (dipakai halaman daftar dan ekspor). */
class ContactListing
{
    public const FILTERS = Contact::FILTERS;

    /** Pilihan urutan (daftar putih agar kolom urut tidak berasal dari input pengguna). */
    public const SORTS = [
        'terbaru' => ['created_at', 'desc'],
        'terlama' => ['created_at', 'asc'],
        'nama' => ['name', 'asc'],
        'nama_desc' => ['name', 'desc'],
    ];

    public const PER_PAGE_OPTIONS = [10, 15, 30, 50];

    /**
     * Parameter yang sudah disanitasi (input mentah bisa berupa array).
     *
     * @return array<string, ?string>
     */
    public function params(Request $request): array
    {
        $params = [];
        foreach (['search', 'sort', 'has_lead', 'per_page', 'view', ...array_keys(self::FILTERS)] as $key) {
            $params[$key] = $this->string($request, $key);
        }
        $params['from'] = $this->date($request, 'from');
        $params['to'] = $this->date($request, 'to');

        return $params;
    }

    /** @param array<string, ?string> $params */
    public function activeFilterCount(array $params): int
    {
        return collect(array_keys(self::FILTERS))->push('from', 'to', 'has_lead')
            ->filter(fn ($key) => ($params[$key] ?? null) !== null)->count();
    }

    /**
     * @param  array<string, ?string>  $params
     * @return Builder<Contact>
     */
    public function query(User $user, array $params): Builder
    {
        return Contact::query()
            ->ownedBy($user)
            ->search($params['search'] ?? null)
            ->filter($params)
            ->when(($params['has_lead'] ?? null) === 'ada', fn (Builder $q) => $q->has('leads'))
            ->when(($params['has_lead'] ?? null) === 'belum', fn (Builder $q) => $q->doesntHave('leads'));
    }

    /** @return array<string, mixed> */
    public function listFor(User $user, Request $request, int $perPage = 10): array
    {
        $params = $this->params($request);
        [$sortColumn, $sortDirection] = $this->sort($params['sort']);
        $requestedPerPage = (int) ($params['per_page'] ?? $perPage);
        $resolvedPerPage = in_array($requestedPerPage, self::PER_PAGE_OPTIONS, true) ? $requestedPerPage : $perPage;
        $viewMode = ($params['view'] ?? 'table') === 'grid' ? 'grid' : 'table';

        $contacts = $this->query($user, $params)
            ->with('assignedSales')
            ->withCount('leads')
            ->orderBy($sortColumn, $sortDirection)
            ->orderByDesc('id')
            ->paginate($resolvedPerPage)
            ->withQueryString();

        return [
            'params' => $params,
            'contacts' => $contacts,
            'stats' => $this->stats($user),
            'options' => $this->options($user),
            'sorts' => array_keys(self::SORTS),
            'perPage' => $resolvedPerPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'viewMode' => $viewMode,
            'activeFilters' => $this->activeFilterCount($params),
        ];
    }

    /** @return array{0: string, 1: string} */
    public function sort(?string $key): array
    {
        return self::SORTS[$key ?? 'terbaru'] ?? self::SORTS['terbaru'];
    }

    /** @return array<string, Collection<int, string>> */
    public function options(User $user): array
    {
        $options = [];
        foreach (['segment', 'source', 'industry', 'city'] as $column) {
            $options[$column] = Contact::query()->ownedBy($user)
                ->whereNotNull($column)->where($column, '!=', '')
                ->distinct()->orderBy($column)->pluck($column);
        }

        // Pilihan segmen selalu lengkap (Regular, Prioritas, VIP) walau belum ada datanya.
        $options['segment'] = collect(Contact::SEGMENTS)->merge($options['segment'])->unique()->values();

        return $options;
    }

    /** @return array<string, int> */
    public function stats(User $user): array
    {
        $visible = fn () => Contact::query()->ownedBy($user);

        return [
            'total' => $visible()->count(),
            'customers' => $visible()->where('lifecycle_status', 'Customer')->count(),
            'prospects' => $visible()->where('lifecycle_status', 'Prospect')->count(),
            'newThisMonth' => $visible()->where('created_at', '>=', now()->startOfMonth())->count(),
            'vip' => $visible()->where('segment', ContactSegment::VIP->value)->count(),
            'withoutLead' => $visible()->whereDoesntHave('leads')->count(),
        ];
    }

    private function string(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    private function date(Request $request, string $key): ?string
    {
        $value = $this->string($request, $key);

        return $value !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
    }
}
