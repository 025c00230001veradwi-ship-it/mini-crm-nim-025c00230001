<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportFilterRequest;
use App\Models\Lead;
use App\Models\User;
use App\Services\Crm\LeadReport;
use App\Services\Crm\ReportCsvExporter;
use Illuminate\Contracts\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(ReportFilterRequest $request, LeadReport $report): View
    {
        abort_unless($request->user()->isAdmin(), 403);

        $period = $report->period($request->validated('from'), $request->validated('to'));

        return view('reports.index', [
            'from' => $period['from']->toDateString(),
            'to' => $period['to']->toDateString(),
            'salesNames' => User::pluck('name', 'id'),
            'stages' => Lead::STAGES,
            ...$report->build($request->user(), $period),
        ]);
    }

    /** Ekspor ringkasan laporan (tahap, hasil penutupan, kinerja sales) ke CSV; pemisah titik koma seperti ekspor Customer. */
    public function export(ReportFilterRequest $r, ReportCsvExporter $e): StreamedResponse
    {
        abort_unless($r->user()->isAdmin(), 403);

        return $e->download($r->user(), $r->validated('from'), $r->validated('to'));
    }
}
