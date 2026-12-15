<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Booking Realization: exchange rate lines and adjustments are now made against one Form-E
     * of the export payment intimation, and stay within what was deposited against that Form-E.
     */
    public function up(): void
    {
        foreach (['forward_booking_realization_lines' => 'fb_real_lines_form_e_idx', 'forward_booking_realization_adjustments' => 'fb_real_adj_form_e_idx'] as $table => $index) {
            if (!Schema::hasColumn($table, 'export_form_e_id')) {
                Schema::table($table, function (Blueprint $table) use ($index) {
                    $table->unsignedBigInteger('export_form_e_id')->nullable()->after('payment_intimation_id')->index($index);
                });
            }
        }

        // Saved rows of an intimation with only one Form-E belong to that Form-E.
        $singleFormE = DB::table('payment_intimation_form_e')
            ->groupBy('payment_intimation_id')
            ->havingRaw('COUNT(DISTINCT export_form_e_id) = 1')
            ->selectRaw('payment_intimation_id as pi_id, MIN(export_form_e_id) as form_e_id')
            ->get();

        foreach ($singleFormE as $row) {
            foreach (['forward_booking_realization_lines', 'forward_booking_realization_adjustments'] as $table) {
                DB::table($table)
                    ->where('payment_intimation_id', $row->pi_id)
                    ->whereNull('export_form_e_id')
                    ->update(['export_form_e_id' => $row->form_e_id]);
            }
        }
    }

    public function down(): void
    {
        foreach (['forward_booking_realization_lines' => 'fb_real_lines_form_e_idx', 'forward_booking_realization_adjustments' => 'fb_real_adj_form_e_idx'] as $table => $index) {
            if (Schema::hasColumn($table, 'export_form_e_id')) {
                Schema::table($table, function (Blueprint $table) use ($index) {
                    $table->dropIndex($index);
                    $table->dropColumn('export_form_e_id');
                });
            }
        }
    }
};
