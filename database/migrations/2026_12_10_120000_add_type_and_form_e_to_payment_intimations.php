<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Payment Intimation Sales aur Export dono ke liye (same tables):
     *  - payment_intimations.type: sale_order (Sales, Sale Order ke against) / export (Export, Form-E ke against)
     *  - payment_intimation_form_e: Export wali intimation ke multiple Form-E
     *  - Export Payment Intimation ki permissions (Sales wali se alag)
     */
    public function up(): void
    {
        if (Schema::hasTable('payment_intimations') && !Schema::hasColumn('payment_intimations', 'type')) {
            Schema::table('payment_intimations', function (Blueprint $table) {
                $table->string('type', 20)->default('sale_order')->after('id')->index();
            });
            DB::table('payment_intimations')->whereNull('type')->update(['type' => 'sale_order']);
        }

        if (!Schema::hasTable('payment_intimation_form_e')) {
            Schema::create('payment_intimation_form_e', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('payment_intimation_id');
                $table->unsignedBigInteger('export_form_e_id');
                $table->timestamps();

                $table->foreign('payment_intimation_id')->references('id')->on('payment_intimations')->onDelete('cascade');
                $table->foreign('export_form_e_id')->references('id')->on('export_form_es')->onDelete('cascade');
                $table->unique(['payment_intimation_id', 'export_form_e_id'], 'pi_form_e_unique');
            });
        }

        $this->addExportPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_intimation_form_e');

        if (Schema::hasTable('payment_intimations') && Schema::hasColumn('payment_intimations', 'type')) {
            Schema::table('payment_intimations', function (Blueprint $table) {
                $table->dropIndex(['type']);
                $table->dropColumn('type');
            });
        }
        // Permissions nahi hatate - roles ko assign ho chuki hon to un ka data na jaye
    }

    /**
     * Export menu ("export-sales") ke neeche:
     *   export-payment-intimation
     *     view-export-payment-intimation / manage-export-payment-intimation / export-payment-intimation-status
     */
    private function addExportPermissions(): void
    {
        if (!Schema::hasTable('permissions')) {
            return;
        }

        $now = now();
        $parentId = DB::table('permissions')->where('name', 'export-sales')->value('id');

        $groupId = DB::table('permissions')->where('name', 'export-payment-intimation')->value('id');
        if (!$groupId) {
            $groupId = DB::table('permissions')->insertGetId([
                'parent_id' => $parentId,
                'name' => 'export-payment-intimation',
                'guard_name' => 'web',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        foreach (['view-export-payment-intimation', 'manage-export-payment-intimation', 'export-payment-intimation-status'] as $name) {
            if (!DB::table('permissions')->where('name', $name)->exists()) {
                DB::table('permissions')->insert([
                    'parent_id' => $groupId,
                    'name' => $name,
                    'guard_name' => 'web',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        if (class_exists(\Spatie\Permission\PermissionRegistrar::class)) {
            app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }
};
