<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('delivery_order', function (Blueprint $table) {
            // User said yes on DO create: attach to the SO's loading programs once approved
            $table->boolean('attach_to_loading_program')->default(false)->after('do_status');
        });
    }

    public function down(): void
    {
        Schema::table('delivery_order', function (Blueprint $table) {
            $table->dropColumn('attach_to_loading_program');
        });
    }
};
