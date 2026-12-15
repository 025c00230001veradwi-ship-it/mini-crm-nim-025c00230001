<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Filter daftar customer oleh Admin (tanpa pembatas kepemilikan) memakai kolom status dan segmen. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->index('lifecycle_status');
            $table->index('segment');
        });
    }

    public function down(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->dropIndex(['lifecycle_status']);
            $table->dropIndex(['segment']);
        });
    }
};
