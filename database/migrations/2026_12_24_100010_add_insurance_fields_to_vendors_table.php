<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Skipped where the columns already exist (local DB ran the old split migrations)
        if (!Schema::hasColumn('vendors', 'is_insurance_company')) {
            // Insurance > Setup > Insurance Companies: vendor flag and its expense ledger
            Schema::table('vendors', function (Blueprint $table) {
                $table->boolean('is_insurance_company')->default(false)->after('status');
                $table->unsignedBigInteger('expense_account_id')->nullable()->after('is_insurance_company');
                $table->foreign('expense_account_id', 'vendors_expense_account_fk')
                    ->references('id')->on('accounts')
                    ->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            $table->dropForeign('vendors_expense_account_fk');
            $table->dropColumn(['is_insurance_company', 'expense_account_id']);
        });
    }
};
