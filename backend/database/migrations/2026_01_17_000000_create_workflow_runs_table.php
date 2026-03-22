<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflow_runs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('account_id')->constrained('accounts')->cascadeOnDelete();
            $table->foreignUlid('team_id')->nullable()->constrained('teams')->nullOnDelete();
            $table->foreignUlid('workflow_id')->constrained('workflows')->cascadeOnDelete();
            $table->string('mode')->default('simulate'); // simulate|execute
            $table->string('status')->default('success'); // success|partial|failed
            $table->unsignedInteger('candidates_count')->default(0);
            $table->unsignedInteger('matched_count')->default(0);
            $table->unsignedInteger('actions_count')->default(0);
            $table->unsignedInteger('errors_count')->default(0);
            $table->unsignedInteger('duration_ms')->default(0);
            $table->json('summary_json')->nullable();
            $table->string('triggered_by_type')->nullable(); // user|system
            $table->string('triggered_by_id')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['workflow_id', 'created_at']);
            $table->index(['account_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_runs');
    }
};
