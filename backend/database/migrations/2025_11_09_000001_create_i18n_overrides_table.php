<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('i18n_overrides', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('account_id');
            $table->string('locale', 5);
            $table->string('key');
            $table->text('value');
            $table->timestamps();

            $table->index(['account_id', 'locale']);
            $table->unique(['account_id', 'locale', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('i18n_overrides');
    }
};

