<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Skipped where the table already exists (local DB ran the old split migrations)
        if (!Schema::hasTable('insurance_policies')) {
            // Insurance > Policies
            Schema::create('insurance_policies', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                // Optional; one policy per request
                $table->foreignId('insurance_request_id')->nullable()->unique()->constrained('insurance_requests')->nullOnDelete();
                $table->foreignId('insurance_type_id')->constrained('insurance_types')->restrictOnDelete();
                $table->unsignedBigInteger('vendor_id'); // insurance company (Master > Vendors)
                $table->foreignId('master_bank_id')->nullable()->constrained('master_banks')->nullOnDelete(); // loss payee
                // Insured party (own company) details
                $table->text('address')->nullable();
                $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
                $table->string('ntn_no', 50)->nullable();
                $table->string('strn_no', 50)->nullable();
                $table->string('policy_no', 100);
                $table->string('cover_note_no', 100)->nullable();
                $table->date('issue_date');
                $table->date('period_from');
                $table->date('period_to');
                $table->decimal('sum_insured', 18, 2)->default(0);
                $table->decimal('gross_premium', 18, 2)->default(0);
                // Charges on top of gross premium; a _rate (% of gross) calculates the amount
                $table->decimal('admin_surcharge', 18, 2)->default(0);
                $table->decimal('admin_surcharge_rate', 8, 4)->nullable();
                $table->decimal('federal_insurance_fee', 18, 2)->default(0);
                $table->decimal('federal_insurance_fee_rate', 8, 4)->nullable();
                $table->decimal('sales_tax', 18, 2)->default(0);
                $table->decimal('sales_tax_rate', 8, 4)->nullable();
                $table->decimal('stamp_duty', 18, 2)->default(0);
                $table->decimal('stamp_duty_rate', 8, 4)->nullable();
                $table->decimal('other_charges', 18, 2)->default(0);
                $table->decimal('other_charges_rate', 8, 4)->nullable();
                $table->decimal('net_premium', 18, 2)->default(0);
                // Installment payment vouchers: paid from bank/cash, charged to the insurer's expense account
                $table->string('voucher_type', 30)->nullable();
                $table->foreignId('payment_account_id')->nullable()->constrained('accounts')->restrictOnDelete();
                $table->foreignId('expense_account_id')->nullable()->constrained('accounts')->restrictOnDelete();
                // Policy wording
                $table->text('clauses')->nullable();
                $table->text('conditions')->nullable();
                $table->text('deductibles')->nullable();
                $table->text('description')->nullable();
                $table->foreignId('renewed_from_id')->nullable()->constrained('insurance_policies')->nullOnDelete();
                $table->enum('status', ['active', 'cancelled'])->default('active');
                $table->text('remarks')->nullable();
                $table->string('attachment')->nullable();
                $table->string('attachment_name')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->foreign('vendor_id')->references('id')->on('vendors')->restrictOnDelete();
                $table->unique(['company_id', 'policy_no']);
            });

            // Circular link: a renewal request points to the policy it renews
            Schema::table('insurance_requests', function (Blueprint $table) {
                $table->foreign('renewed_from_id')->references('id')->on('insurance_policies')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::table('insurance_requests', function (Blueprint $table) {
            $table->dropForeign(['renewed_from_id']);
        });

        Schema::dropIfExists('insurance_policies');
    }
};
