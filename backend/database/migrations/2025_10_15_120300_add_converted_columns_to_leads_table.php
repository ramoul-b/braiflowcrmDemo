<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->foreignUlid('converted_contact_id')->nullable()->constrained('contacts')->nullOnDelete();
            $table->foreignUlid('converted_deal_id')->nullable()->constrained('deals')->nullOnDelete();
            $table->timestamp('converted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropConstrainedForeignId('converted_contact_id');
            $table->dropConstrainedForeignId('converted_deal_id');
            $table->dropColumn('converted_at');
        });
    }
};

