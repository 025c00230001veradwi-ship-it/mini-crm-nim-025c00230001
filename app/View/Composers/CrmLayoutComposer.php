<?php

namespace App\View\Composers;

use App\Models\FollowUp;
use App\Models\User;
use Illuminate\View\View;

class CrmLayoutComposer
{
    public function compose(View $view): void
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            $view->with([
                'authUser' => null,
                'initial' => '',
                'menu' => [],
                'reminders' => collect(),
                'reminderCount' => 0,
            ]);

            return;
        }

        $due = FollowUp::query()
            ->scheduledFor($user)
            ->where('next_followup_at', '<=', now()->endOfDay());

        $view->with([
            'authUser' => $user,
            'initial' => mb_strtoupper(mb_substr($user->name, 0, 1)),
            'menu' => $this->menuFor($user),
            'reminderCount' => (clone $due)->count(),
            'reminders' => $due->with('lead.contact')->orderBy('next_followup_at')->limit(5)->get(),
        ]);
    }

    /** @return list<array{0: string, 1: string, 2: string, 3: bool}> */
    private function menuFor(User $user): array
    {
        $menu = [
            ['dashboard', 'Dashboard', 'bi-house-door', request()->routeIs('dashboard')],
            ['contacts.index', 'Customer', 'bi-people', request()->routeIs('contacts.*')],
            ['leads.index', 'Lead', 'bi-bullseye', request()->routeIs('leads.*') && ! request()->routeIs('leads.pipeline')],
            ['follow-ups.index', 'Follow Up', 'bi-calendar-check', request()->routeIs('follow-ups.*')],
            ['leads.pipeline', 'Pipeline', 'bi-kanban', request()->routeIs('leads.pipeline')],
        ];

        if ($user->isAdmin()) {
            $menu[] = ['reports.index', 'Laporan', 'bi-bar-chart-line', request()->routeIs('reports.*')];
            $menu[] = ['users.index', 'Pengguna', 'bi-person-gear', request()->routeIs('users.*')];
            $menu[] = ['admin.audit-logs.index', 'Jejak Audit', 'bi-clipboard-data', request()->routeIs('admin.audit-logs.*')];
        }

        return $menu;
    }
}
