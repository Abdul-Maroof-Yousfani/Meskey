<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Permission for Profile Settings > System Tools > Migrate Specific, under Access Control
 * (next to Database Backup). Give it to a role from the roles screen.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('permissions')->where('name', 'migrate-specific')->where('guard_name', 'web')->exists()) {
            return;
        }

        DB::table('permissions')->insert([
            'parent_id' => DB::table('permissions')->where('name', 'access-control')->value('id'),
            'name' => 'migrate-specific',
            'guard_name' => 'web',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->forgetCaches();
    }

    public function down(): void
    {
        $id = DB::table('permissions')->where('name', 'migrate-specific')->where('guard_name', 'web')->value('id');
        if ($id) {
            DB::table('role_has_permissions')->where('permission_id', $id)->delete();
            DB::table('model_has_permissions')->where('permission_id', $id)->delete();
            DB::table('permissions')->where('id', $id)->delete();
        }

        $this->forgetCaches();
    }

    private function forgetCaches(): void
    {
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        \App\Services\PermissionService::flush();
    }
};
