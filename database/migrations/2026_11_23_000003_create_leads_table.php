<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('lead_code', 20)->unique();
            // restrictOnDelete: contact yang punya lead tidak boleh terhapus (menjaga riwayat)
            $table->foreignId('contact_id')->constrained()->restrictOnDelete();
            $table->string('lead_title', 150);
            $table->string('product_or_service', 150)->nullable();
            $table->text('requirement')->nullable();
            $table->string('lead_source', 100)->nullable();
            $table->decimal('estimated_value', 15, 2)->default(0);
            $table->enum('priority', ['Low', 'Medium', 'High'])->default('Medium');
            $table->enum('pipeline_status', ['New', 'Contacted', 'Qualified', 'Won', 'Lost'])->default('New');
            $table->foreignId('assigned_sales_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('expected_close_date')->nullable();
            $table->text('lost_reason')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index('pipeline_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
