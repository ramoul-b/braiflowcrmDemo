<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_config_versions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('agent_id')->constrained('agents')->cascadeOnDelete();
            $table->foreignUlid('account_id')->constrained('accounts')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->json('config_json')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['agent_id', 'version']);
            $table->index(['account_id', 'agent_id']);
        });

        Schema::table('agents', function (Blueprint $table) {
            $table->foreign('current_config_version_id')
                ->references('id')
                ->on('agent_config_versions')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('agents', function (Blueprint $table) {
            $table->dropForeign(['current_config_version_id']);
        });
        Schema::dropIfExists('agent_config_versions');
    }
};
