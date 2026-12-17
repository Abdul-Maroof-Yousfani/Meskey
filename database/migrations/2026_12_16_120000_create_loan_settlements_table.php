<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loan_settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            // Optional: a settlement may or may not come from a request
            $table->foreignId('loan_request_id')->nullable()->unique()->constrained('loan_requests')->restrictOnDelete();
            $table->foreignId('master_bank_id')->constrained('master_banks')->restrictOnDelete();
            $table->string('loan_type', 50)->nullable(); // see LoanSettlement::LOAN_TYPES
            $table->decimal('loan_amount', 18, 2);
            $table->date('disbursement_date');
            $table->date('maturity_date');
            $table->decimal('markup_rate', 8, 4); // annual %
            $table->unsignedInteger('days');
            $table->decimal('interest_amount', 18, 2);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loan_settlements');
    }
};
