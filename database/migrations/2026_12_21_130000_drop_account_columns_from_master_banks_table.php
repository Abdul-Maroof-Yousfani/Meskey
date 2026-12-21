<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Liability and markup accounts are now opened by the user and selected on the loan type
    public function up(): void
    {
        $this->deleteAutoCreatedAccounts();

        foreach (['loan_account_id', 'markup_account_id'] as $column) {
            if (!Schema::hasColumn('master_banks', $column)) {
                continue;
            }

            // Some databases have only an index here, no foreign key
            $hasForeign = DB::table('information_schema.TABLE_CONSTRAINTS')
                ->where('TABLE_SCHEMA', DB::getDatabaseName())
                ->where('TABLE_NAME', 'master_banks')
                ->where('CONSTRAINT_NAME', "master_banks_{$column}_foreign")
                ->where('CONSTRAINT_TYPE', 'FOREIGN KEY')
                ->exists();

            Schema::table('master_banks', function (Blueprint $table) use ($column, $hasForeign) {
                if ($hasForeign) {
                    $table->dropForeign([$column]);
                }
                $table->dropColumn($column);
            });
        }
    }

    // Deleted accounts are not restored
    public function down(): void
    {
        Schema::table('master_banks', function (Blueprint $table) {
            $table->foreignId('loan_account_id')->nullable()->after('short_name')->constrained('accounts')->nullOnDelete();
            $table->foreignId('markup_account_id')->nullable()->after('loan_account_id')->constrained('accounts')->nullOnDelete();
        });
    }

    // Soft delete the "<Bank> - Loan" / "<Bank> - Markup" accounts: posted ledger entries still point to them
    private function deleteAutoCreatedAccounts(): void
    {
        foreach (['loan_account_id', 'markup_account_id'] as $column) {
            if (Schema::hasColumn('master_banks', $column)) {
                DB::table('accounts')
                    ->whereIn('id', DB::table('master_banks')->whereNotNull($column)->pluck($column))
                    ->where('table_name', 'master_banks')
                    ->whereNull('deleted_at')
                    ->update(['deleted_at' => now()]);
            }
        }
    }
};
