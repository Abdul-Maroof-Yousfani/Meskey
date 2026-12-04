<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Bag Issuance posts its stock-out with voucher_type 'bag_issuance', which the enum did not allow
 * (strict mode rejected the insert and the whole issuance rolled back). Existing values are kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE stocks MODIFY COLUMN voucher_type ENUM('grn','gdn','sale_return','purchase_return','delivery_challan','qc','production_voucher','bag_issuance') NOT NULL");
    }

    public function down(): void
    {
        // Only safe while no bag issuance stock rows exist
        DB::table('stocks')->where('voucher_type', 'bag_issuance')->delete();
        DB::statement("ALTER TABLE stocks MODIFY COLUMN voucher_type ENUM('grn','gdn','sale_return','purchase_return','delivery_challan','qc','production_voucher') NOT NULL");
    }
};
