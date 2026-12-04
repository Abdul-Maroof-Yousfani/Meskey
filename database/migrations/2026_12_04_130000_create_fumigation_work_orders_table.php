<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fumigation_work_orders', function (Blueprint $table) {
            $table->id();
            // Where the work order came from: reference_type = model class, reference_id = that record's id
            // (e.g. App\Models\Production\JobOrder\JobOrderRawMaterialQcItem + the RM QC row id)
            $table->string('reference_type');
            $table->unsignedBigInteger('reference_id');
            $table->unsignedBigInteger('company_id')->nullable();
            $table->string('work_order_no')->unique();
            $table->date('work_order_date');
            $table->enum('fumigation_by', ['internal', 'external']);
            $table->string('fumigation_type')->nullable();
            $table->unsignedBigInteger('fumigation_company_id')->nullable();
            $table->enum('inventory_owner', ['own', 'fumigation_company'])->nullable();
            $table->string('dosage', 100)->nullable();
            $table->unsignedInteger('quantity_mt')->nullable();
            $table->text('review')->nullable();
            $table->string('status', 30)->default('pending')->index();

            // Filled when the work order is completed
            $table->date('completion_date')->nullable();
            $table->time('completion_time')->nullable();
            $table->unsignedInteger('exposure_days')->nullable();
            // completion date + time + exposure days
            $table->dateTime('exposure_end_at')->nullable();
            // Dosage actually used (the dosage column keeps the one set at generate)
            $table->string('completion_dosage', 100)->nullable();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['reference_type', 'reference_id']);
        });

        // Items used in the fumigation (filled on completion)
        Schema::create('fumigation_work_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fumigation_work_order_id')->constrained('fumigation_work_orders')->cascadeOnDelete();
            // Plain id for now; becomes a foreign key once the items table is decided
            $table->unsignedBigInteger('item_id')->index();
            $table->decimal('quantity', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fumigation_work_order_items');
        Schema::dropIfExists('fumigation_work_orders');
    }
};
