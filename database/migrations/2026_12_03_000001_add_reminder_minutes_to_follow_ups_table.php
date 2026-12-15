<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Reminder opsional: berapa menit sebelum next_followup_at pengingat ditampilkan. Aditif, boleh kosong. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('follow_ups', function (Blueprint $table) {
            $table->unsignedSmallInteger('reminder_minutes')->nullable()->after('next_followup_at');
        });
    }

    public function down(): void
    {
        Schema::table('follow_ups', function (Blueprint $table) {
            $table->dropColumn('reminder_minutes');
        });
    }
};
