<?php

namespace App\Services\Crm;

use App\Models\Lead;
use App\Models\User;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportCsvExporter
{
    public function __construct(
        private readonly LeadReport $report,
        private readonly ContactCsvExporter $csv,
    ) {}

    public function download(User $user, ?string $from, ?string $to): StreamedResponse
    {
        $period = $this->report->period($from, $to);
        $data = $this->report->build($user, $period);
        $names = User::pluck('name', 'id');

        return response()->streamDownload(function () use ($data, $period, $names) {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Laporan Penjualan', $period['from']->toDateString().' s/d '.$period['to']->toDateString()], ';');
            fputcsv($out, [], ';');
            fputcsv($out, ['Lead Masuk per Tahap', 'Jumlah', 'Nilai'], ';');
            foreach (Lead::STAGES as $stage) {
                fputcsv($out, [$stage, $data['byStage'][$stage]->total ?? 0, $data['byStage'][$stage]->value ?? 0], ';');
            }

            fputcsv($out, [], ';');
            fputcsv($out, ['Lead Ditutup', 'Jumlah', 'Nilai'], ';');
            foreach (['Won', 'Lost'] as $result) {
                fputcsv($out, [$result, $data['closedByStage'][$result]->total ?? 0, $data['closedByStage'][$result]->value ?? 0], ';');
            }

            fputcsv($out, [], ';');
            fputcsv($out, ['Kinerja Sales', 'Lead Masuk', 'Won', 'Nilai Won'], ';');
            foreach ($data['bySales'] as $row) {
                $salesName = $names[$row->assigned_sales_id] ?? 'Belum ditugaskan';
                fputcsv($out, [$this->csv->safeCell($salesName), $row->total, $row->won, $row->won_value], ';');
            }

            fclose($out);
        }, 'laporan-penjualan-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
