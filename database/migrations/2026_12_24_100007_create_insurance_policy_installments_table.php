<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Skipped where the table already exists (local DB ran the old split migrations)
        if (!Schema::hasTable('insurance_policy_installments')) {
            // Premium payment plan of a policy (max 4 per policy year); each gets a payment voucher
            Schema::create('insurance_policy_installments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('insurance_policy_id')->constrained('insurance_policies')->cascadeOnDelete();
                $table->unsignedTinyInteger('installment_no');
                $table->date('due_date');
                $table->decimal('amount', 18, 2);
                $table->unsignedBigInteger('payment_voucher_id')->nullable();
                $table->timestamps();

                $table->foreign('payment_voucher_id', 'ins_policy_inst_pv_fk')->references('id')->on('payment_vouchers')->nullOnDelete();
                $table->unique(['insurance_policy_id', 'installment_no'], 'ins_policy_inst_policy_no_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('insurance_policy_installments');
    }
};
