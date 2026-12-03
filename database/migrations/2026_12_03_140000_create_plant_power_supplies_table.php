<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Plant power supplies master + power breakdowns (per production voucher) and their items
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('plant_power_supplies')) {
            Schema::create('plant_power_supplies', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies');
                $table->string('name');
                $table->string('description', 500)->nullable();
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                // Unique name per company is checked in PlantPowerSupplyRequest (DB unique index too long for utf8mb4)
            });
        }

        // One power breakdown per production voucher
        if (!Schema::hasTable('power_breakdowns')) {
            Schema::create('power_breakdowns', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies');
                $table->foreignId('production_voucher_id')->constrained('production_vouchers');
                $table->date('date')->nullable();
                $table->decimal('total_produced_qty', 15, 2)->default(0);
                $table->text('remarks')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        // One row per plant power supply (KE + Solar, Gas Genset, ...)
        if (!Schema::hasTable('power_breakdown_items')) {
            Schema::create('power_breakdown_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('power_breakdown_id')->constrained('power_breakdowns')->cascadeOnDelete();
                $table->foreignId('plant_power_supply_id')->nullable()->constrained('plant_power_supplies')->nullOnDelete();
                $table->string('power_supply_name')->nullable();
                $table->decimal('start_units', 15, 2)->nullable();
                $table->decimal('end_units', 15, 2)->nullable();
                $table->decimal('consumption_kwh', 15, 2)->nullable();
                $table->decimal('consumption_mwh', 15, 4)->nullable();
                $table->decimal('avg_unit_cost', 12, 4)->nullable();
                $table->decimal('total_cost', 18, 4)->nullable();
                $table->decimal('total_prod_kgs', 15, 2)->nullable();
                $table->decimal('per_kg_cost', 12, 4)->nullable();
                $table->decimal('per_ton_cost', 15, 4)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('power_breakdown_items');
        Schema::dropIfExists('power_breakdowns');
        Schema::dropIfExists('plant_power_supplies');
    }
};
