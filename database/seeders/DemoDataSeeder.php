<?php

namespace Database\Seeders;

use App\Models\Contact;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data contoh agar dashboard, pipeline, dan laporan langsung terisi saat demo.
 *
 * Lead dipindah tahap lewat alur domain yang sama dengan aplikasi (LeadPipelineService), sehingga
 * lead Won otomatis mengubah kontak menjadi Customer lewat LeadObserver.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::unguarded(fn () => User::firstOrCreate(['email' => 'admin@crm.test'], [
            'name' => 'Admin', 'username' => 'admin', 'password' => 'password', 'role' => 'admin',
        ]));

        $vera = User::unguarded(fn () => User::firstOrCreate(['email' => 'vera@crm.test'], [
            'name' => 'Vera', 'username' => 'vera', 'password' => 'password', 'role' => 'sales',
        ]));

        $rian = User::unguarded(fn () => User::firstOrCreate(['email' => 'rian@crm.test'], [
            'name' => 'Rian', 'username' => 'rian', 'password' => 'password', 'role' => 'sales',
        ]));

        $maju = Contact::create([
            'name' => 'Dedi Pratama', 'contact_type' => 'Company', 'company_name' => 'PT Maju Bersama',
            'email' => 'dedi@majubersama.test', 'phone' => '024-5551001', 'city' => 'Semarang',
            'province' => 'Jawa Tengah', 'industry' => 'Manufaktur', 'segment' => 'VIP',
            'source' => 'Referral', 'lifecycle_status' => 'Prospect', 'assigned_sales_id' => $vera->id,
        ]);

        $sukses = Contact::create([
            'name' => 'Sri Wahyuni', 'contact_type' => 'Company', 'company_name' => 'CV Sukses Abadi',
            'email' => 'sri@suksesabadi.test', 'phone' => '024-5551002', 'city' => 'Semarang',
            'province' => 'Jawa Tengah', 'industry' => 'Perdagangan', 'segment' => 'Regular',
            'source' => 'Website', 'lifecycle_status' => 'Prospect', 'assigned_sales_id' => $rian->id,
        ]);

        $budi = Contact::create([
            'name' => 'Budi Santoso', 'contact_type' => 'Individual', 'email' => 'budi@example.test',
            'phone' => '081234567890', 'city' => 'Semarang', 'province' => 'Jawa Tengah',
            'source' => 'Instagram', 'lifecycle_status' => 'Prospect', 'assigned_sales_id' => $vera->id,
        ]);

        $lead = fn (Contact $contact, array $attributes): Lead => Lead::create(['contact_id' => $contact->id] + $attributes);

        // Lead Won: kontak otomatis menjadi Customer (LeadObserver).
        $lead($maju, [
            'lead_title' => 'Paket Software Akuntansi', 'product_or_service' => 'Lisensi CRM',
            'lead_source' => 'Referral', 'estimated_value' => 25000000, 'priority' => 'High',
            'assigned_sales_id' => $vera->id,
        ])->markAsWon();

        $leadNegotiation = $lead($sukses, [
            'lead_title' => 'Integrasi Gudang', 'product_or_service' => 'Modul Inventori',
            'lead_source' => 'Website', 'estimated_value' => 12000000, 'priority' => 'Medium',
            'assigned_sales_id' => $rian->id, 'expected_close_date' => now()->addDays(14),
        ]);
        $leadNegotiation->moveTo('Qualified');

        $lead($maju, [
            'lead_title' => 'Upgrade Server Tahunan', 'product_or_service' => 'Layanan Maintenance',
            'lead_source' => 'Referral', 'estimated_value' => 8500000, 'priority' => 'Medium',
            'assigned_sales_id' => $vera->id, 'expected_close_date' => now()->addDays(30),
        ])->moveTo('Contacted');

        // Lead Lost tetap disimpan sebagai riwayat beserta alasannya.
        $lead($budi, [
            'lead_title' => 'Aplikasi Toko Online', 'product_or_service' => 'Modul Penjualan',
            'lead_source' => 'Instagram', 'estimated_value' => 4500000, 'priority' => 'Low',
            'assigned_sales_id' => $vera->id,
        ])->markAsLost('Anggaran belum tersedia');

        $lead($budi, [
            'lead_title' => 'Pelatihan Staf', 'product_or_service' => 'Pelatihan',
            'lead_source' => 'Instagram', 'estimated_value' => 2000000, 'priority' => 'Low',
            'assigned_sales_id' => $vera->id,
        ])->markAsLost('Tidak ada kebutuhan');

        $leadNew = $lead($budi, [
            'lead_title' => 'Konsultasi Awal', 'product_or_service' => 'Konsultasi',
            'lead_source' => 'Instagram', 'estimated_value' => 3000000, 'priority' => 'Medium',
            'assigned_sales_id' => $vera->id,
        ]);

        FollowUp::create([
            'lead_id' => $leadNegotiation->id, 'activity_datetime' => now()->subDay(),
            'channel' => 'Phone', 'activity_summary' => 'Menjelaskan paket dan jadwal demo.',
            'followup_result' => 'Minta proposal tertulis', 'next_action' => 'Kirim proposal',
            'next_followup_at' => now()->subDay(), 'created_by' => $rian->id,
        ]);

        FollowUp::create([
            'lead_id' => $leadNew->id, 'activity_datetime' => now(),
            'channel' => 'WhatsApp', 'activity_summary' => 'Mengirim materi perkenalan.',
            'next_action' => 'Telepon untuk jadwal meeting', 'next_followup_at' => now()->addHours(3),
            'created_by' => $vera->id,
        ]);
    }
}
