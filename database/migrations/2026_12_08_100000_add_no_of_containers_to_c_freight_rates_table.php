<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Containers available from this rate's company
        if (!Schema::hasColumn('c_freight_rates', 'no_of_containers')) {
            Schema::table('c_freight_rates', function (Blueprint $table) {
                $table->unsignedInteger('no_of_containers')->nullable()->after('container_size');
            });
        }

        // Bulk export orders are requested in MT instead of containers
        if (!Schema::hasColumn('c_freight_rates', 'quantity_mt')) {
            Schema::table('c_freight_rates', function (Blueprint $table) {
                $table->decimal('quantity_mt', 15, 3)->nullable()->after('no_of_containers');
            });
        }

        Schema::table('c_freights', function (Blueprint $table) {
            if (!Schema::hasColumn('c_freights', 'is_bulk')) {
                $table->boolean('is_bulk')->default(false)->after('export_order_id');
            }
            if (!Schema::hasColumn('c_freights', 'requested_quantity')) {
                $table->decimal('requested_quantity', 15, 3)->nullable()->after('requested_containers');
            }
        });
    }

    public function down(): void
    {
        Schema::table('c_freights', function (Blueprint $table) {
            foreach (['is_bulk', 'requested_quantity'] as $column) {
                if (Schema::hasColumn('c_freights', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('c_freight_rates', function (Blueprint $table) {
            foreach (['quantity_mt', 'no_of_containers'] as $column) {
                if (Schema::hasColumn('c_freight_rates', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
