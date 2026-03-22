<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('audit_logs')) {
            return; // table already exists (idempotent safeguard)
        }
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('account_id')->index();
            $table->foreignUlid('team_id')->nullable()->index();
            $table->foreignUlid('actor_id')->index();
            $table->string('module', 64);
            $table->string('action', 64);
            $table->string('target_id', 36)->nullable();
            $table->string('ip', 64)->nullable();
            $table->string('ua', 255)->nullable();
            $table->json('diff_json')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
