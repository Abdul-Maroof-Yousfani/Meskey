<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Max loan the company can take from each bank
        Schema::create('bank_loan_limits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('master_bank_id')->constrained('master_banks')->restrictOnDelete();
            $table->decimal('limit_amount', 18, 2);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'master_bank_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_loan_limits');
    }
};
