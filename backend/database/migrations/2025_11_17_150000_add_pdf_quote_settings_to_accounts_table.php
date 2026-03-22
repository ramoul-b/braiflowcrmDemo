<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table): void {
            if (! Schema::hasColumn('accounts', 'pdf_quote_settings')) {
                $table->json('pdf_quote_settings')->nullable()->after('email_footer_text');
            }
        });
    }

    public function down(): void
    {
        Schema::table('accounts', function (Blueprint $table): void {
            if (Schema::hasColumn('accounts', 'pdf_quote_settings')) {
                $table->dropColumn('pdf_quote_settings');
            }
        });
    }
};

