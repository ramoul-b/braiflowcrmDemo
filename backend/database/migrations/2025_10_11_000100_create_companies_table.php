<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('account_id');
            $table->ulid('team_id')->nullable();
            $table->unsignedBigInteger('owner_id')->nullable();
            $table->string('name');
            $table->string('domain')->nullable();
            $table->string('website')->nullable();
            $table->json('custom_fields')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['account_id', 'name']);
            $table->unique(['account_id', 'domain']);
            $table->index('team_id');
            $table->index('owner_id');
        });

        Schema::create('company_contact', function (Blueprint $table): void {
            $table->ulid('company_id');
            $table->ulid('contact_id');
            $table->timestamps();

            $table->primary(['company_id', 'contact_id']);
            $table->index('contact_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_contact');
        Schema::dropIfExists('companies');
    }
};
