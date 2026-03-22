<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflows', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('account_id')->constrained('accounts')->cascadeOnDelete();
            $table->foreignUlid('team_id')->nullable()->constrained('teams')->nullOnDelete();
            $table->string('name');
            $table->string('type'); // e.g. invoice_due_reminders
            $table->boolean('active')->default(true);
            $table->json('definition_json')->nullable();
            $table->timestamp('last_ran_at')->nullable();
            $table->timestamps();

            $table->index(['account_id', 'type', 'active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflows');
    }
};

