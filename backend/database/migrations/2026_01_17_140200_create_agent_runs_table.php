<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_runs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('agent_id')->constrained('agents')->cascadeOnDelete();
            $table->foreignUlid('account_id')->constrained('accounts')->cascadeOnDelete();
            $table->string('status')->default('queued');
            $table->string('trigger_type')->default('manual');
            $table->string('idempotency_key')->nullable();
            $table->json('error_json')->nullable();
            $table->unsignedInteger('cost_tokens')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['account_id', 'agent_id']);
            $table->index(['account_id', 'status']);
            $table->index(['agent_id', 'created_at']);
            $table->unique(['agent_id', 'idempotency_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_runs');
    }
};
