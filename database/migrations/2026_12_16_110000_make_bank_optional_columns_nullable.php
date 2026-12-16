<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Bank master (/export/bank): SWIFT Code and Bank Address are optional in the form and its validation,
 * but the columns were NOT NULL, so saving a bank without them failed with a database error.
 * Description is validated up to 1000 characters but the column held only 255.
 *
 * Raw ALTER (no doctrine/dbal needed); the column types stay as they are.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE `banks` MODIFY `swift_code` VARCHAR(255) NULL DEFAULT NULL');
        DB::statement('ALTER TABLE `banks` MODIFY `bank_address` VARCHAR(255) NULL DEFAULT NULL');
        DB::statement('ALTER TABLE `banks` MODIFY `description` VARCHAR(1000) NULL DEFAULT NULL');
    }

    public function down(): void
    {
        // Back to NOT NULL: empty values become '' first so the change cannot fail
        DB::table('banks')->whereNull('swift_code')->update(['swift_code' => '']);
        DB::table('banks')->whereNull('bank_address')->update(['bank_address' => '']);
        DB::table('banks')->whereRaw('CHAR_LENGTH(description) > 255')->update(['description' => DB::raw('LEFT(description, 255)')]);

        DB::statement('ALTER TABLE `banks` MODIFY `swift_code` VARCHAR(255) NOT NULL');
        DB::statement('ALTER TABLE `banks` MODIFY `bank_address` VARCHAR(255) NOT NULL');
        DB::statement('ALTER TABLE `banks` MODIFY `description` VARCHAR(255) NULL DEFAULT NULL');
    }
};
