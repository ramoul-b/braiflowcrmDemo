<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('i18n_override_versions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('account_id');
            $table->string('locale', 5);
            $table->unsignedBigInteger('version');
            $table->longText('items_json');
            $table->timestamp('published_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->unique(['account_id','locale','version']);
            $table->index(['account_id','locale','published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('i18n_override_versions');
    }
};

