<?php

namespace App\Http\Controllers;

use App\Http\Requests\FollowUpRequest;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Services\Crm\FollowUpSchedule;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FollowUpController extends Controller
{
    public function __construct(private readonly FollowUpSchedule $schedule) {}

    public function index(Request $request): View
    {
        return view('follow-ups.index', $this->schedule->listFor(
            $request->user(),
            $request->query('tab'),
            $request->query('channel'),
            $request->query('from'),
            $request->query('to'),
        ));
    }

    public function store(FollowUpRequest $request, Lead $lead): RedirectResponse
    {
        DB::transaction(fn () => $lead->followUps()->create([
            ...$request->validated(),
            'created_by' => $request->user()->id,
        ]));

        return back()->with('success', 'Aktivitas follow-up dicatat.');
    }

    public function edit(FollowUp $followUp): View
    {
        $followUp->loadMissing('lead');
        $this->authorize('update', $followUp);

        return view('follow-ups.edit', ['followUp' => $followUp]);
    }

    public function update(FollowUpRequest $request, FollowUp $followUp): RedirectResponse
    {
        DB::transaction(fn () => $followUp->update($request->validated()));

        return redirect()->route('leads.show', $followUp->lead_id)->with('success', 'Follow-up diperbarui.');
    }

    public function destroy(FollowUp $followUp): RedirectResponse
    {
        $followUp->loadMissing('lead');
        $this->authorize('delete', $followUp);

        DB::transaction(fn () => $followUp->delete());

        return back()->with('success', 'Catatan follow-up dihapus.');
    }
}
