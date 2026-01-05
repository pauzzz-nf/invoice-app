<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();

            $table->string('invoice_number')->nullable()->unique(); // Bisa null pas awal (Draft)
            $table->string('status')->index(); // Enum disimpan sebagai string
            $table->date('issue_date');
            $table->date('due_date');

            $table->bigInteger('total_amount')->default(0); // Cents
            $table->string('currency', 3)->default('IDR');

            $table->json('metadata')->nullable();
            $table->timestamp('sent_at')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
