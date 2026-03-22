<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Create credit_notes or align existing table to the expected schema
        if (! Schema::hasTable('credit_notes')) {
            Schema::create('credit_notes', function (Blueprint $table) {
                $table->ulid('id')->primary();
                $table->foreignUlid('account_id')->constrained('accounts')->cascadeOnDelete();
                $table->foreignUlid('invoice_id')->constrained('invoices')->cascadeOnDelete();
                $table->string('number');
                $table->string('reason')->nullable();
                $table->decimal('total', 12, 2)->default(0);
                $table->string('pdf_path')->nullable();
                $table->timestamps();
                $table->index(['invoice_id']);
            });
        } else {
            Schema::table('credit_notes', function (Blueprint $table) {
                if (! Schema::hasColumn('credit_notes', 'number')) {
                    $table->string('number')->nullable()->after('invoice_id');
                }
                if (! Schema::hasColumn('credit_notes', 'total')) {
                    $table->decimal('total', 12, 2)->default(0)->after('reason');
                }
                if (! Schema::hasColumn('credit_notes', 'pdf_path')) {
                    $table->string('pdf_path')->nullable()->after('total');
                }
            });
        }

        // Create credit_note_lines if missing
        if (! Schema::hasTable('credit_note_lines')) {
            Schema::create('credit_note_lines', function (Blueprint $table) {
                $table->ulid('id')->primary();
                $table->foreignUlid('credit_note_id')->constrained('credit_notes')->cascadeOnDelete();
                $table->string('description');
                $table->decimal('qty', 10, 3)->default(1);
                $table->decimal('unit_price', 12, 2)->default(0);
                $table->decimal('tax_rate', 5, 2)->default(0);
                $table->decimal('total', 12, 2)->default(0);
                $table->unsignedInteger('position')->default(0);
                $table->timestamps();
                $table->index(['credit_note_id', 'position']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_note_lines');
        Schema::dropIfExists('credit_notes');
    }
};
