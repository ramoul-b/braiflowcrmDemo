<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }
        // Switch quote_lines.description from VARCHAR to TEXT to allow long descriptions.
        if (Schema::hasTable('quote_lines') && Schema::hasColumn('quote_lines', 'description')) {
            // MySQL / MariaDB compatible ALTER; adjust if you ever change database engine.
            DB::statement('ALTER TABLE quote_lines MODIFY description TEXT');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }
        // Revert to VARCHAR(255) if needed.
        if (Schema::hasTable('quote_lines') && Schema::hasColumn('quote_lines', 'description')) {
            DB::statement("ALTER TABLE quote_lines MODIFY description VARCHAR(255)"); 
        }
    }
};
