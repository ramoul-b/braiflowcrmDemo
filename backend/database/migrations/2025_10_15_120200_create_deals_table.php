<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deals', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('account_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUlid('pipeline_id')->constrained('pipelines')->cascadeOnDelete();
            $table->foreignUlid('stage_id')->constrained('stages')->cascadeOnDelete();
            $table->foreignUlid('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignUlid('contact_id')->nullable()->constrained('contacts')->nullOnDelete();
            $table->string('name');
            $table->string('status')->default('open');
            $table->unsignedInteger('position')->default(0);
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('currency', 3)->default('EUR');
            $table->json('custom_json')->nullable();
            $table->timestamps();

            $table->index('stage_id');
            $table->index('team_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deals');
    }
};
