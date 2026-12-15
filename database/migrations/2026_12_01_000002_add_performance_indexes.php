<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indeks gabungan untuk kueri yang paling sering berjalan: pembatasan kepemilikan
 * (assigned_sales_id) dikombinasikan dengan status, pengurutan tanggal, dan jadwal follow-up.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->index(['assigned_sales_id', 'created_at'], 'contacts_owner_created_idx');
            $table->index(['assigned_sales_id', 'lifecycle_status'], 'contacts_owner_lifecycle_idx');
            $table->index('name');
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->index(['assigned_sales_id', 'pipeline_status'], 'leads_owner_stage_idx');
            $table->index(['pipeline_status', 'closed_at'], 'leads_stage_closed_idx');
            $table->index('contact_id');
            $table->index('created_at');
        });

        Schema::table('follow_ups', function (Blueprint $table) {
            $table->index(['lead_id', 'next_followup_at'], 'follow_ups_lead_next_idx');
            $table->index('activity_datetime');
        });
    }

    public function down(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->dropIndex('contacts_owner_created_idx');
            $table->dropIndex('contacts_owner_lifecycle_idx');
            $table->dropIndex(['name']);
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->dropIndex('leads_owner_stage_idx');
            $table->dropIndex('leads_stage_closed_idx');
            $table->dropIndex(['contact_id']);
            $table->dropIndex(['created_at']);
        });

        Schema::table('follow_ups', function (Blueprint $table) {
            $table->dropIndex('follow_ups_lead_next_idx');
            $table->dropIndex(['activity_datetime']);
        });
    }
};
