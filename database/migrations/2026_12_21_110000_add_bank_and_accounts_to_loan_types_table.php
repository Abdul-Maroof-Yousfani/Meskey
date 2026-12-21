<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MyISAM does not support foreign keys
        foreach (['master_banks', 'loan_types'] as $name) {
            $engine = DB::table('information_schema.TABLES')
                ->where('TABLE_SCHEMA', DB::getDatabaseName())
                ->where('TABLE_NAME', $name)
                ->value('ENGINE');

            if ($engine !== 'InnoDB') {
                DB::statement('ALTER TABLE ' . $name . ' ENGINE = InnoDB');
            }
        }

        Schema::table('loan_types', function (Blueprint $table) {
            $table->foreignId('master_bank_id')->nullable()->after('company_id')->constrained('master_banks')->nullOnDelete();
            $table->foreignId('liability_account_id')->nullable()->after('master_bank_id')->constrained('accounts')->nullOnDelete();
            $table->foreignId('markup_account_id')->nullable()->after('liability_account_id')->constrained('accounts')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('loan_types', function (Blueprint $table) {
            $table->dropConstrainedForeignId('markup_account_id');
            $table->dropConstrainedForeignId('liability_account_id');
            $table->dropConstrainedForeignId('master_bank_id');
        });
    }
};
