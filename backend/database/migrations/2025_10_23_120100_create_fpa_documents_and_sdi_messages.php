<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fpa_documents', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('account_id')->index();
            $table->ulid('invoice_id')->unique();
            $table->string('xml_path');
            $table->string('status', 32)->default('generated');
            $table->timestamps();
        });

        Schema::create('sdi_messages', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('account_id')->index();
            $table->ulid('invoice_id')->index();
            $table->string('identificativo_sdi', 64)->nullable()->index();
            $table->string('status', 32)->default('pending'); // pending|inviato|ack|nack|failed
            $table->json('payload_json')->nullable();
            $table->json('response_json')->nullable();
            // Retries & esiti
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('last_attempt_at')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sdi_messages');
        Schema::dropIfExists('fpa_documents');
    }
};
