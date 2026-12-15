<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom tambahan (opsional) untuk Skor Lead berbasis aturan PHP (0-100).
 * Tidak mengubah kolom standar Slide 3.
 * Catatan: nama berkas dipertahankan agar riwayat migrasi tidak berubah;
 * isinya kini hanya skor aturan, tanpa komponen AI/ML.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->unsignedTinyInteger('lead_score')->nullable()->after('closed_at');
            $table->string('score_version', 20)->nullable()->after('lead_score');
            $table->timestamp('scored_at')->nullable()->after('score_version');
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropColumn(['lead_score', 'score_version', 'scored_at']);
        });
    }
};
