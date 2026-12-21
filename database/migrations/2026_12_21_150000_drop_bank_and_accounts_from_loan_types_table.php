<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Bank and accounts now live in loan_type_banks; already saved ones are moved there first
    public function up(): void
    {
        $columns = ['master_bank_id', 'liability_account_id', 'markup_account_id'];

        DB::table('loan_types')->whereNotNull('master_bank_id')->get(['id', ...$columns])->each(
            fn ($type) => DB::table('loan_type_banks')->insertOrIgnore([
                'loan_type_id' => $type->id,
                'master_bank_id' => $type->master_bank_id,
                'liability_account_id' => $type->liability_account_id,
                'markup_account_id' => $type->markup_account_id,
                'created_at' => now(),
                'updated_at' => now(),
            ])
        );

        Schema::table('loan_types', function (Blueprint $table) use ($columns) {
            foreach ($columns as $column) {
                $table->dropConstrainedForeignId($column);
            }
        });
    }

    // Only the first bank of each type fits back in the old columns
    public function down(): void
    {
        Schema::table('loan_types', function (Blueprint $table) {
            $table->foreignId('master_bank_id')->nullable()->after('company_id')->constrained('master_banks')->nullOnDelete();
            $table->foreignId('liability_account_id')->nullable()->after('master_bank_id')->constrained('accounts')->nullOnDelete();
            $table->foreignId('markup_account_id')->nullable()->after('liability_account_id')->constrained('accounts')->nullOnDelete();
        });

        DB::table('loan_type_banks')->orderBy('id')->get()->unique('loan_type_id')->each(
            fn ($row) => DB::table('loan_types')->where('id', $row->loan_type_id)->update([
                'master_bank_id' => $row->master_bank_id,
                'liability_account_id' => $row->liability_account_id,
                'markup_account_id' => $row->markup_account_id,
            ])
        );
    }
};
