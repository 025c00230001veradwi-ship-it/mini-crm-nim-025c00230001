<?php

namespace App\Services\Crm;

use App\Models\Contact;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContactCsvExporter
{
    /** Header mengikuti contoh file customers-*.csv (pemisah titik koma). */
    public const HEADERS = [
        'Kode', 'Nama', 'Tipe', 'Perusahaan', 'Email', 'Telepon', 'Website', 'Industri',
        'Kota', 'Provinsi', 'Kode Pos', 'Alamat', 'Status', 'Segmen', 'Sumber', 'Sales',
        'Jumlah Lead', 'Kontak Terakhir', 'Terdaftar',
    ];

    /**
     * Ekspor CSV: data dialirkan per potongan agar hemat memori.
     *
     * @param  Builder<Contact>  $query
     */
    public function download(Builder $query): StreamedResponse
    {
        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($handle, self::HEADERS, ';');

            $query->with('assignedSales')
                ->withCount('leads')
                ->withMax('followUps as last_contact_at', 'activity_datetime')
                ->chunkById(200, function ($contacts) use ($handle) {
                    /** @var Contact $contact */
                    foreach ($contacts as $contact) {
                        fputcsv($handle, array_map($this->safeCell(...), $this->row($contact)), ';');
                    }
                });

            fclose($handle);
        }, 'customers-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return list<mixed> */
    public function row(Contact $contact): array
    {
        return [
            $contact->contact_code, $contact->name, $contact->contact_type, $contact->company_name,
            $contact->email, $contact->phone, $contact->website, $contact->industry,
            $contact->city, $contact->province, $contact->postal_code, $contact->address,
            $contact->lifecycle_status, $contact->segment, $contact->source,
            $contact->assignedSales?->name, $contact->leads_count,
            $contact->last_contact_at ? Carbon::parse($contact->last_contact_at)->format('d/m/Y') : '',
            $contact->created_at?->format('d/m/Y'),
        ];
    }

    /** Mencegah CSV injection: sel yang diawali =, +, -, @, tab, atau CR dibaca sebagai rumus oleh Excel. */
    public function safeCell(mixed $value): mixed
    {
        if (is_string($value) && $value !== '' && str_contains("=+-@\t\r", $value[0])) {
            return "'".$value;
        }

        return $value;
    }
}
