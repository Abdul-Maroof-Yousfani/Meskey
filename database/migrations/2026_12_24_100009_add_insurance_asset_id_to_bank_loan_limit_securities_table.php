<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Skipped where the columns already exist (local DB ran the old split migrations)
        if (!Schema::hasColumn('bank_loan_limit_securities', 'insurance_asset_id')) {
            // Security is an insured asset from Insurance > Asset Setup
            Schema::table('bank_loan_limit_securities', function (Blueprint $table) {
                $table->unsignedBigInteger('insurance_asset_id')->nullable()->after('bank_loan_limit_id');
                $table->foreign('insurance_asset_id', 'bl_sec_insurance_asset_fk')
                    ->references('id')->on('insurance_assets')
                    ->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::table('bank_loan_limit_securities', function (Blueprint $table) {
            $table->dropForeign('bl_sec_insurance_asset_fk');
            $table->dropColumn('insurance_asset_id');
        });
    }
};
