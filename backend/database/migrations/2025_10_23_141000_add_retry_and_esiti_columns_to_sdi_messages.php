<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sdi_messages', function (Blueprint $table): void {
            if (! Schema::hasColumn('sdi_messages', 'attempts')) {
                $table->unsignedInteger('attempts')->default(0);
            }
            if (! Schema::hasColumn('sdi_messages', 'last_attempt_at')) {
                $table->timestamp('last_attempt_at')->nullable();
            }
            if (! Schema::hasColumn('sdi_messages', 'received_at')) {
                $table->timestamp('received_at')->nullable();
            }
            if (! Schema::hasColumn('sdi_messages', 'description')) {
                $table->text('description')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('sdi_messages', function (Blueprint $table): void {
            foreach (['attempts','last_attempt_at','received_at','description'] as $col) {
                if (Schema::hasColumn('sdi_messages', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

