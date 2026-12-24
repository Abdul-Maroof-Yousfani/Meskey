<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Skipped where the table already exists (local DB ran the old split migrations)
        if (!Schema::hasTable('insurance_policy_items')) {
            // Assets covered by a policy
            Schema::create('insurance_policy_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('insurance_policy_id')->constrained('insurance_policies')->cascadeOnDelete();
                $table->foreignId('insurance_asset_id')->constrained('insurance_assets')->restrictOnDelete();
                $table->decimal('market_value', 18, 2)->default(0); // asset value when the policy was made
                $table->decimal('sum_insured', 18, 2);
                $table->decimal('rate', 8, 4)->default(0); // premium rate %
                $table->decimal('premium', 18, 2)->default(0);
                $table->timestamps();

                $table->unique(['insurance_policy_id', 'insurance_asset_id'], 'ins_policy_items_policy_asset_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('insurance_policy_items');
    }
};
