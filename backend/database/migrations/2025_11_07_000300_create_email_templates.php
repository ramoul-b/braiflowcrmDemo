<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('email_templates', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('account_id')->index();
            $table->string('key', 128); // e.g., quotes.send, invoices.send, portal.magic_link
            $table->string('locale', 8)->default('en');
            $table->string('subject', 255);
            $table->text('body');
            $table->foreignUlid('updated_by')->nullable();
            $table->timestamps();
            $table->unique(['account_id','key','locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_templates');
    }
};

