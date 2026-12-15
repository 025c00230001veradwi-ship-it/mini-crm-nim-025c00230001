<?php

namespace App\Http\Controllers;

use App\Http\Requests\LeadRequest;
use App\Http\Requests\UpdateLeadStatusRequest;
use App\Models\Lead;
use App\Services\Crm\LeadListing;
use App\Services\Crm\LeadPipelineService;
use App\Services\Crm\LeadService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LeadController extends Controller
{
    public function __construct(
        private readonly LeadListing $listing,
        private readonly LeadService $leads,
        private readonly LeadPipelineService $pipeline,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Lead::class);

        return view('leads.index', $this->listing->listFor($request->user(), $request));
    }

    public function pipeline(Request $request): View
    {
        $this->authorize('viewAny', Lead::class);

        return view('leads.pipeline', [
            'stages' => Lead::STAGES,
            'leadsByStage' => $this->listing->pipelineByStage($request->user()),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Lead::class);

        return view('leads.create', $this->leads->formData($request->user(), new Lead));
    }

    public function store(LeadRequest $request): RedirectResponse
    {
        $this->authorize('create', Lead::class);

        $lead = $this->leads->create($request->user(), $request->validated());

        return redirect()->route('leads.show', $lead)->with('success', 'Lead berhasil ditambahkan.');
    }

    public function show(Lead $lead): View
    {
        $this->authorize('view', $lead);

        $lead->load(['contact', 'assignedSales', 'followUps.createdBy']);

        return view('leads.show', ['lead' => $lead, 'stages' => Lead::STAGES]);
    }

    public function edit(Request $request, Lead $lead): View
    {
        $this->authorize('update', $lead);

        return view('leads.edit', $this->leads->formData($request->user(), $lead));
    }

    public function update(LeadRequest $request, Lead $lead): RedirectResponse
    {
        $this->authorize('update', $lead);

        $this->leads->update($request->user(), $lead, $request->validated());

        return redirect()->route('leads.show', $lead)->with('success', 'Lead diperbarui.');
    }

    public function destroy(Lead $lead): RedirectResponse
    {
        $this->authorize('delete', $lead);

        DB::transaction(fn () => $lead->delete());

        return redirect()->route('leads.index')->with('success', 'Lead berhasil dihapus.');
    }

    /** Mengubah tahapan pipeline: New, Contacted, Qualified, Won, atau Lost. */
    public function updateStatus(UpdateLeadStatusRequest $request, Lead $lead): RedirectResponse
    {
        if (! $this->pipeline->transitionFor(
            $request->user(),
            $lead,
            $request->validated('pipeline_status'),
            $request->validated('lost_reason'),
        )) {
            return back()->with('error', 'Lead yang sudah ditutup (Won/Lost) hanya dapat dibuka kembali oleh Admin.');
        }

        return back()->with('success', 'Status pipeline diperbarui.');
    }
}
