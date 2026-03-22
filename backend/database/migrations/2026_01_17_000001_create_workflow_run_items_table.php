<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflow_run_items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('run_id')->constrained('workflow_runs')->cascadeOnDelete();
            $table->foreignUlid('account_id')->constrained('accounts')->cascadeOnDelete();
            $table->foreignUlid('workflow_id')->constrained('workflows')->cascadeOnDelete();
            $table->string('entity_type');
            $table->string('entity_id');
            $table->boolean('matched')->default(false);
            $table->json('evaluation_json')->nullable();
            $table->json('actions_json')->nullable();
            $table->json('error_json')->nullable();
            $table->timestamps();

            $table->index(['run_id', 'entity_type']);
            $table->index(['workflow_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_run_items');
    }
};
