<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Skipped where the table already exists (local DB ran the old split migrations)
        if (!Schema::hasTable('insurance_requests')) {
            // Insurance > Requests: optional step before a policy
            Schema::create('insurance_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->string('request_no', 50);
                $table->date('request_date');
                $table->foreignId('insurance_type_id')->constrained('insurance_types')->restrictOnDelete();
                $table->unsignedBigInteger('vendor_id')->nullable(); // insurance company asked for cover
                $table->foreignId('master_bank_id')->nullable()->constrained('master_banks')->nullOnDelete();
                // Insured party (own company) details
                $table->text('address')->nullable();
                $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
                $table->string('ntn_no', 50)->nullable();
                $table->string('strn_no', 50)->nullable();
                $table->date('period_from')->nullable();
                $table->date('period_to')->nullable();
                $table->decimal('sum_insured', 18, 2)->default(0);
                // FK is added in the insurance_policies migration (table does not exist yet)
                $table->unsignedBigInteger('renewed_from_id')->nullable()->index();
                $table->text('remarks')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->foreign('vendor_id')->references('id')->on('vendors')->nullOnDelete();
                $table->unique(['company_id', 'request_no']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('insurance_requests');
    }
};
