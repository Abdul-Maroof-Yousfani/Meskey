<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Skipped where the table already exists (local DB ran the old split migrations)
        if (!Schema::hasTable('insurance_request_items')) {
            // Assets asked to be insured in a request
            Schema::create('insurance_request_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('insurance_request_id')->constrained('insurance_requests')->cascadeOnDelete();
                $table->foreignId('insurance_asset_id')->constrained('insurance_assets')->restrictOnDelete();
                $table->decimal('market_value', 18, 2)->default(0);
                $table->decimal('sum_insured', 18, 2);
                $table->timestamps();

                $table->unique(['insurance_request_id', 'insurance_asset_id'], 'ins_request_items_request_asset_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('insurance_request_items');
    }
};
