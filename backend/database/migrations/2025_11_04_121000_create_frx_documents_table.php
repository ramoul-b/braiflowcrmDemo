<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('frx_documents', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('account_id')->constrained('accounts')->cascadeOnDelete();
            $table->foreignUlid('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->string('xml_path');
            $table->string('status')->default('generated');
            $table->boolean('validation_ok')->default(true);
            $table->json('validation_errors_json')->nullable();
            $table->timestamps();
            $table->unique(['invoice_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('frx_documents');
    }
};

