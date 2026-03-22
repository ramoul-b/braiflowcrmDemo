<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->date('issue_date')->nullable()->after('status');
            $table->foreignUlid('company_id')->nullable()->constrained('companies')->nullOnDelete()->after('owner_id');
            $table->foreignUlid('contact_id')->nullable()->constrained('contacts')->nullOnDelete()->after('company_id');
            $table->text('notes')->nullable()->after('currency');

            $table->index(['account_id', 'company_id']);
            $table->index(['account_id', 'contact_id']);
            $table->index(['account_id', 'issue_date']);
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropIndex(['account_id', 'company_id']);
            $table->dropIndex(['account_id', 'contact_id']);
            $table->dropIndex(['account_id', 'issue_date']);
            $table->dropConstrainedForeignId('company_id');
            $table->dropConstrainedForeignId('contact_id');
            $table->dropColumn(['issue_date', 'notes']);
        });
    }
};

