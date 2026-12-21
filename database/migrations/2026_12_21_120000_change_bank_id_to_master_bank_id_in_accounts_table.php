<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Account links to a registered bank (master_banks), not to a bank account (banks)
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('bank_id');
        });

        Schema::table('accounts', function (Blueprint $table) {
            $table->foreignId('master_bank_id')->nullable()->after('parent_id')->constrained('master_banks')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('master_bank_id');
        });

        Schema::table('accounts', function (Blueprint $table) {
            $table->foreignId('bank_id')->nullable()->after('parent_id')->constrained('banks')->nullOnDelete();
        });
    }
};
