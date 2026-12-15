<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Export Payment Intimation: har deposit row ek Form-E ke against (Form-E ka amount limit isi se check hota hai).
     */
    public function up(): void
    {
        Schema::table('payment_intimation_deposits', function (Blueprint $table) {
            $table->foreignId('export_form_e_id')->nullable()->after('payment_intimation_id')
                ->constrained('export_form_es')->nullOnDelete();
        });

        // Purani export intimation jis ka ek hi Form-E tha: us ke saare deposits usi Form-E ke
        $singleFormE = DB::table('payment_intimation_form_e')
            ->join('payment_intimations', 'payment_intimations.id', '=', 'payment_intimation_form_e.payment_intimation_id')
            ->where('payment_intimations.type', 'export')
            ->groupBy('payment_intimation_form_e.payment_intimation_id')
            ->havingRaw('COUNT(DISTINCT payment_intimation_form_e.export_form_e_id) = 1')
            ->selectRaw('payment_intimation_form_e.payment_intimation_id as pi_id, MIN(payment_intimation_form_e.export_form_e_id) as form_e_id')
            ->get();

        foreach ($singleFormE as $row) {
            DB::table('payment_intimation_deposits')
                ->where('payment_intimation_id', $row->pi_id)
                ->whereNull('export_form_e_id')
                ->update(['export_form_e_id' => $row->form_e_id]);
        }
    }

    public function down(): void
    {
        Schema::table('payment_intimation_deposits', function (Blueprint $table) {
            $table->dropConstrainedForeignId('export_form_e_id');
        });
    }
};
