<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Skipped where the table already exists (local DB ran the old split migrations)
        if (!Schema::hasTable('insurance_claims')) {
            // Insurance > Claims
            Schema::create('insurance_claims', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->string('claim_no', 50);
                $table->foreignId('insurance_policy_id')->constrained('insurance_policies')->restrictOnDelete();
                $table->foreignId('insurance_asset_id')->constrained('insurance_assets')->restrictOnDelete();
                $table->date('incident_date');
                $table->date('intimation_date');
                $table->text('loss_description');
                $table->decimal('claim_amount', 18, 2);
                $table->string('insurer_claim_ref', 100)->nullable();
                $table->string('surveyor_name')->nullable();
                $table->date('survey_date')->nullable();
                $table->decimal('approved_amount', 18, 2)->nullable();
                $table->decimal('settled_amount', 18, 2)->nullable();
                $table->date('settlement_date')->nullable();
                $table->enum('status', ['intimated', 'under_survey', 'approved', 'settled', 'rejected'])->default('intimated');
                $table->text('remarks')->nullable();
                $table->string('attachment')->nullable();
                $table->string('attachment_name')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['company_id', 'claim_no']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('insurance_claims');
    }
};
