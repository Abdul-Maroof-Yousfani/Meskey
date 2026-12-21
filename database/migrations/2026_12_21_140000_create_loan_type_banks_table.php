<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Banks of a loan type, each with its own liability and markup account
    public function up(): void
    {
        Schema::create('loan_type_banks', function (Blueprint $table) {
            $table->engine = 'InnoDB'; // foreign keys need InnoDB
            $table->id();
            $table->foreignId('loan_type_id')->constrained('loan_types')->cascadeOnDelete();
            $table->foreignId('master_bank_id')->constrained('master_banks')->cascadeOnDelete();
            $table->foreignId('liability_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->foreignId('markup_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->timestamps();

            // Accounts are found by loan type + bank, so a bank can be added only once per type
            $table->unique(['loan_type_id', 'master_bank_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loan_type_banks');
    }
};
