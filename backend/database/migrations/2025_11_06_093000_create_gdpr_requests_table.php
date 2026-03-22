<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('gdpr_requests', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('account_id');
            $table->string('contact_id');
            $table->string('type'); // export|delete|rectify
            $table->string('status')->default('pending'); // pending|completed|rejected
            $table->json('payload_json')->nullable();
            $table->timestamps();
            $table->index(['account_id','contact_id','type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gdpr_requests');
    }
};

