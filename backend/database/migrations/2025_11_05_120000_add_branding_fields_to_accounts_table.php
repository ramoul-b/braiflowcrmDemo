<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table): void {
            $table->string('logo_path')->nullable()->after('plan');
            $table->string('primary_color', 16)->nullable()->after('logo_path');
            $table->string('secondary_color', 16)->nullable()->after('primary_color');
            $table->text('pdf_footer_text')->nullable()->after('secondary_color');
            $table->text('email_footer_text')->nullable()->after('pdf_footer_text');
        });
    }

    public function down(): void
    {
        Schema::table('accounts', function (Blueprint $table): void {
            $table->dropColumn(['logo_path','primary_color','secondary_color','pdf_footer_text','email_footer_text']);
        });
    }
};

