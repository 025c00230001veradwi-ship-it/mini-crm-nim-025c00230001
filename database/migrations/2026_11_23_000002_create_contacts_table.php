<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contacts', function (Blueprint $table) {
            $table->id();
            $table->string('contact_code', 20)->unique();
            $table->enum('contact_type', ['Individual', 'Company']);
            $table->string('name', 150);
            $table->string('company_name', 150)->nullable();
            $table->string('job_title', 100)->nullable();
            $table->string('email', 150)->nullable()->unique();
            $table->string('phone', 30)->nullable();
            $table->string('whatsapp', 30)->nullable();
            $table->text('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('province', 100)->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->string('country', 100)->nullable();
            $table->string('website', 200)->nullable();
            $table->string('industry', 100)->nullable();
            $table->string('segment', 100)->nullable();
            $table->string('source', 100)->nullable();
            $table->enum('lifecycle_status', ['Prospect', 'Customer'])->default('Prospect');
            $table->foreignId('assigned_sales_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contacts');
    }
};
