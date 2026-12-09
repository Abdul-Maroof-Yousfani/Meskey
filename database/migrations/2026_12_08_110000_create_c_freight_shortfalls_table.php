<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Shortfall history: which approved company came short, per round
        if (!Schema::hasTable('c_freight_shortfalls')) {
            Schema::create('c_freight_shortfalls', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->unsignedBigInteger('c_freight_id')->index();
                $table->unsignedBigInteger('c_freight_rate_id')->index();
                $table->unsignedInteger('round')->default(1);
                $table->unsignedInteger('booked_containers')->default(0);
                $table->unsignedInteger('available_containers')->default(0);
                $table->unsignedInteger('shortfall_containers')->default(0);
                $table->string('remarks')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('c_freight_rates', function (Blueprint $table) {
            // Containers actually available from this company after a shortfall
            if (!Schema::hasColumn('c_freight_rates', 'available_containers')) {
                $table->unsignedInteger('available_containers')->nullable()->after('no_of_containers');
            }
            // Set when the rate is sent as an option for a shortfall round
            if (!Schema::hasColumn('c_freight_rates', 'shortfall_round')) {
                $table->unsignedInteger('shortfall_round')->nullable()->after('is_approved');
            }
        });

        Schema::table('c_freights', function (Blueprint $table) {
            if (!Schema::hasColumn('c_freights', 'shortfall_round')) {
                $table->unsignedInteger('shortfall_round')->default(0)->after('status');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('c_freight_shortfalls');

        Schema::table('c_freight_rates', function (Blueprint $table) {
            foreach (['available_containers', 'shortfall_round'] as $column) {
                if (Schema::hasColumn('c_freight_rates', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('c_freights', function (Blueprint $table) {
            if (Schema::hasColumn('c_freights', 'shortfall_round')) {
                $table->dropColumn('shortfall_round');
            }
        });
    }
};