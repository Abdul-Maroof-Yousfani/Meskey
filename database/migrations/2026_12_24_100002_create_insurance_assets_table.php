<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Skipped where the table already exists (local DB ran the old split migrations)
        if (!Schema::hasTable('insurance_assets')) {
            // Insurance > Setup > Asset Setup: assets with market value, base of every policy
            Schema::create('insurance_assets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->string('asset_code', 50);
                $table->enum('category', ['building', 'plant', 'machine', 'stock', 'vehicle', 'other']);
                // Link to an existing record (plants, production_machines, company_locations, arrival_locations)
                $table->string('source_type', 50)->nullable();
                $table->unsignedBigInteger('source_id')->nullable();
                $table->string('name');
                $table->foreignId('company_location_id')->nullable()->constrained('company_locations')->nullOnDelete();
                $table->string('registration_no', 100)->nullable(); // vehicle no / serial no
                $table->decimal('purchase_value', 18, 2)->nullable();
                $table->decimal('market_value', 18, 2);
                $table->date('valuation_date')->nullable();
                $table->text('description')->nullable();
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['company_id', 'asset_code']);
                $table->unique(['company_id', 'source_type', 'source_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('insurance_assets');
    }
};
