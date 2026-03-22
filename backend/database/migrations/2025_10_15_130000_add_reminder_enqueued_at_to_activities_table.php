<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('activities', 'reminder_enqueued_at')) {
            Schema::table('activities', function (Blueprint $table) {
                $table->timestamp('reminder_enqueued_at')->nullable()->after('done_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('activities', 'reminder_enqueued_at')) {
            Schema::table('activities', function (Blueprint $table) {
                $table->dropColumn('reminder_enqueued_at');
            });
        }
    }
};

