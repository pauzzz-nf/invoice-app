<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Buat tabel companies jika belum ada
        if (! Schema::hasTable('companies')) {
            Schema::create('companies', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('name');
                $table->string('legal_name')->nullable();
                $table->string('email')->nullable();
                $table->string('phone')->nullable();
                $table->string('npwp')->nullable(); // Tax ID
                $table->text('address')->nullable();
                $table->string('city')->nullable();
                $table->string('postal_code')->nullable();
                $table->string('logo_path')->nullable();

                // Info Perbankan Perusahaan
                $table->string('bank_name')->nullable();
                $table->string('bank_account_number')->nullable();
                $table->string('bank_account_holder')->nullable();
                $table->string('bank_branch')->nullable();

                // Default Format Invoice
                $table->string('invoice_prefix')->default('INV');
                $table->decimal('default_tax_rate', 5, 2)->default(11.00); // PPN 11%
                $table->text('invoice_footer_notes')->nullable();

                $table->timestamps();
                $table->softDeletes();
            });
        }

        // 2. Update tabel clients
        Schema::table('clients', function (Blueprint $table) {
            if (! Schema::hasColumn('clients', 'company_id')) {
                $table->foreignId('company_id')->nullable()->constrained()->cascadeOnDelete();
            }
            if (! Schema::hasColumn('clients', 'phone')) {
                $table->string('phone')->nullable();
            }
            if (! Schema::hasColumn('clients', 'pic_name')) {
                $table->string('pic_name')->nullable();
            }
        });

        // 3. Update tabel products
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'company_id')) {
                $table->foreignId('company_id')->nullable()->constrained()->cascadeOnDelete();
            }
            if (! Schema::hasColumn('products', 'sku')) {
                $table->string('sku')->nullable();
            }
            if (! Schema::hasColumn('products', 'unit')) {
                $table->string('unit')->default('Unit');
            }
        });

        // 4. Update tabel invoices
        Schema::table('invoices', function (Blueprint $table) {
            if (! Schema::hasColumn('invoices', 'company_id')) {
                $table->foreignId('company_id')->nullable()->constrained()->cascadeOnDelete();
            }
            if (! Schema::hasColumn('invoices', 'po_number')) {
                $table->string('po_number')->nullable();
            }
            if (! Schema::hasColumn('invoices', 'tax_rate')) {
                $table->decimal('tax_rate', 5, 2)->default(11.00);
            }
            if (! Schema::hasColumn('invoices', 'tax_amount')) {
                $table->bigInteger('tax_amount')->default(0); // Cents
            }
            if (! Schema::hasColumn('invoices', 'discount_amount')) {
                $table->bigInteger('discount_amount')->default(0); // Cents
            }
            if (! Schema::hasColumn('invoices', 'subtotal_amount')) {
                $table->bigInteger('subtotal_amount')->default(0); // Cents
            }
            if (! Schema::hasColumn('invoices', 'notes')) {
                $table->text('notes')->nullable();
            }
            if (! Schema::hasColumn('invoices', 'terms')) {
                $table->text('terms')->nullable();
            }
        });

        // 5. Update tabel invoice_items
        Schema::table('invoice_items', function (Blueprint $table) {
            if (! Schema::hasColumn('invoice_items', 'unit')) {
                $table->string('unit')->default('Unit');
            }
            if (! Schema::hasColumn('invoice_items', 'discount_percent')) {
                $table->decimal('discount_percent', 5, 2)->default(0);
            }
        });

        // 6. Update tabel invoice_sequences
        Schema::table('invoice_sequences', function (Blueprint $table) {
            if (! Schema::hasColumn('invoice_sequences', 'company_id')) {
                $table->foreignId('company_id')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('invoice_sequences', function (Blueprint $table) {
            $table->dropColumn('company_id');
        });

        Schema::table('invoice_items', function (Blueprint $table) {
            $table->dropColumn(['unit', 'discount_percent']);
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropForeign(['company_id']);
            $table->dropColumn([
                'company_id',
                'po_number',
                'tax_rate',
                'tax_amount',
                'discount_amount',
                'subtotal_amount',
                'notes',
                'terms',
            ]);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['company_id']);
            $table->dropColumn(['company_id', 'sku', 'unit']);
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->dropForeign(['company_id']);
            $table->dropColumn(['company_id', 'phone', 'pic_name']);
        });

        Schema::dropIfExists('companies');
    }
};
