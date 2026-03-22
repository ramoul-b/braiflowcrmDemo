<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_action_approvals', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('agent_action_id')->constrained('agent_actions')->cascadeOnDelete();
            $table->foreignUlid('account_id')->constrained('accounts')->cascadeOnDelete();
            $table->string('decision');
            $table->text('comment')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['account_id', 'agent_action_id']);
            $table->index(['agent_action_id', 'decision']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_action_approvals');
    }
};
