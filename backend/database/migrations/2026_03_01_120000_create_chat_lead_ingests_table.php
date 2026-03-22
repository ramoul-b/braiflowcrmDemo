<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_lead_ingests', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('account_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('webhook_id')->constrained('webhooks')->cascadeOnDelete();
            $table->string('idempotency_key', 191);
            $table->string('conversation_id', 191)->nullable();
            $table->foreignUlid('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->foreignUlid('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignUlid('activity_id')->nullable()->constrained('activities')->nullOnDelete();
            $table->string('status', 32)->default('processed');
            $table->json('payload_json')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->unique(['account_id', 'idempotency_key']);
            $table->index(['webhook_id', 'conversation_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_lead_ingests');
    }
};

