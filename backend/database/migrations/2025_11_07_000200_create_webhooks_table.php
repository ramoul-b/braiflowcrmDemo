<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('webhooks', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('account_id')->index();
            $table->string('url', 1024);
            $table->string('secret', 128);
            $table->json('headers_json')->nullable();
            $table->json('events_json')->nullable();
            $table->json('ip_allowlist_json')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamp('last_delivery_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhooks');
    }
};

