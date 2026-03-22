<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fpa_documents', function (Blueprint $table): void {
            if (! Schema::hasColumn('fpa_documents', 'validation_ok')) {
                $table->boolean('validation_ok')->nullable()->after('status');
            }
            if (! Schema::hasColumn('fpa_documents', 'validation_errors_json')) {
                $table->json('validation_errors_json')->nullable()->after('validation_ok');
            }
        });
    }

    public function down(): void
    {
        Schema::table('fpa_documents', function (Blueprint $table): void {
            if (Schema::hasColumn('fpa_documents', 'validation_errors_json')) {
                $table->dropColumn('validation_errors_json');
            }
            if (Schema::hasColumn('fpa_documents', 'validation_ok')) {
                $table->dropColumn('validation_ok');
            }
        });
    }
};

