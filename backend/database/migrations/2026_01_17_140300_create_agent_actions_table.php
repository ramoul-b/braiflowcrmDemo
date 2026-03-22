<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_actions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('run_id')->nullable()->constrained('agent_runs')->nullOnDelete();
            $table->foreignUlid('agent_id')->constrained('agents')->cascadeOnDelete();
            $table->foreignUlid('account_id')->constrained('accounts')->cascadeOnDelete();
            $table->string('status')->default('proposed');
            $table->string('action_type');
            $table->json('payload_json')->nullable();
            $table->string('entity_type')->nullable();
            $table->string('entity_id')->nullable();
            $table->boolean('requires_approval')->default(true);
            $table->string('idempotency_key')->nullable();
            $table->timestamp('executed_at')->nullable();
            $table->json('error_json')->nullable();
            $table->timestamps();

            $table->index(['account_id', 'agent_id']);
            $table->index(['account_id', 'status']);
            $table->index(['agent_id', 'created_at']);
            $table->index(['run_id', 'action_type']);
            $table->unique(['agent_id', 'idempotency_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_actions');
    }
};
