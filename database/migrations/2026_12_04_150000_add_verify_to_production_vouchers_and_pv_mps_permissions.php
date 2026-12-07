<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;

/**
 * Production Voucher verification + PV / Machine Plan Setting permissions.
 *
 *  - production_vouchers: verify_status (pending | verified), verified_by, verified_at.
 *    Vouchers that already exist are marked verified.
 *  - PV permissions (under "production-voucher"): create, edit, view, verify.
 *    Every role that already has "production-voucher" gets create, edit and view (so nobody loses
 *    what they could do before). Verify is given from the Roles screen.
 *  - MPS permissions: "production-machine-plan-setting" (menu / list, under "production") and its
 *    create, edit, delete, logs. These names were already used by the menu / list but did not exist;
 *    firstOrCreate keeps any that already exist (and the roles that have them).
 *  The permission names / roles touched are printed while migrating.
 */
return new class extends Migration
{
    private array $pvPermissions = [
        'production-voucher-create' => 'Create Production Voucher',
        'production-voucher-edit' => 'Edit Production Voucher (until it is verified)',
        'production-voucher-view' => 'View Production Vouchers (of the plants assigned to the user)',
        'production-voucher-verify' => 'Verify Production Vouchers of the plants assigned to the user (also gives that plant\'s Machine Plan Settings and their Manage Logs)',
    ];

    private array $mpsPermissions = [
        'machine-plan-setting-create' => 'Create Machine Plan Setting',
        'machine-plan-setting-edit' => 'Edit Machine Plan Setting (until its Production Voucher is verified)',
        'machine-plan-setting-delete' => 'Delete Machine Plan Setting (until its Production Voucher is verified)',
        'machine-plan-setting-logs' => 'Update Machine Plan Setting logs (Manage Logs)',
    ];

    public function up(): void
    {
        if (!Schema::hasColumn('production_vouchers', 'verify_status')) {
            Schema::table('production_vouchers', function (Blueprint $table) {
                $table->string('verify_status', 20)->default('pending')->after('am_change_made')->index();
                $table->unsignedBigInteger('verified_by')->nullable()->after('verify_status');
                $table->timestamp('verified_at')->nullable()->after('verified_by');
            });

            // Vouchers made before verification existed count as verified
            $count = DB::table('production_vouchers')->update([
                'verify_status' => 'verified',
                'verified_at' => DB::raw('COALESCE(updated_at, created_at)'),
            ]);
            $this->say("production_vouchers: {$count} existing voucher(s) marked verified");
        }

        $guard = 'web';
        $production = Permission::where('name', 'production')->where('guard_name', $guard)->first();
        $pvParent = Permission::where('name', 'production-voucher')->where('guard_name', $guard)->first();

        foreach ($this->pvPermissions as $name => $description) {
            $perm = Permission::firstOrCreate(['name' => $name, 'guard_name' => $guard], [
                'parent_id' => $pvParent?->id,
                'description' => $description,
            ]);
            $this->say("permission {$name} (id {$perm->id})");
        }

        $mpsParent = Permission::firstOrCreate(['name' => 'production-machine-plan-setting', 'guard_name' => $guard], [
            'parent_id' => $production?->id,
            'description' => 'Machine Plan Setting (menu and list)',
        ]);
        $this->say("permission production-machine-plan-setting (id {$mpsParent->id})");
        foreach ($this->mpsPermissions as $name => $description) {
            $perm = Permission::firstOrCreate(['name' => $name, 'guard_name' => $guard], [
                'parent_id' => $mpsParent->id,
                'description' => $description,
            ]);
            $this->say("permission {$name} (id {$perm->id})");
        }

        // Roles that can open Production Voucher today keep creating / editing / viewing it
        if ($pvParent) {
            $give = Permission::whereIn('name', ['production-voucher-create', 'production-voucher-edit', 'production-voucher-view'])
                ->where('guard_name', $guard)->pluck('id');
            $roleIds = DB::table('role_has_permissions')->where('permission_id', $pvParent->id)->pluck('role_id')->unique();
            foreach ($roleIds as $roleId) {
                foreach ($give as $permissionId) {
                    DB::table('role_has_permissions')->insertOrIgnore(['permission_id' => $permissionId, 'role_id' => $roleId]);
                }
                $this->say('role "' . DB::table('roles')->where('id', $roleId)->value('name') . "\" (id {$roleId}): + production-voucher-create, -edit, -view");
            }
            if ($roleIds->isEmpty()) {
                $this->say('no role had production-voucher: nothing given');
            }
        }

        $this->flushPermissionCaches();
    }

    public function down(): void
    {
        Permission::whereIn('name', array_merge(
            array_keys($this->pvPermissions),
            array_keys($this->mpsPermissions)
        ))->get()->each->delete();
        // production-machine-plan-setting is left: it may have existed before this migration

        if (Schema::hasColumn('production_vouchers', 'verify_status')) {
            Schema::table('production_vouchers', function (Blueprint $table) {
                $table->dropIndex(['verify_status']);
                $table->dropColumn(['verify_status', 'verified_by', 'verified_at']);
            });
        }

        $this->flushPermissionCaches();
    }

    private function flushPermissionCaches(): void
    {
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        if (class_exists(\App\Services\PermissionService::class) && method_exists(\App\Services\PermissionService::class, 'flush')) {
            \App\Services\PermissionService::flush();
        }
    }

    private function say(string $line): void
    {
        if (app()->runningInConsole()) {
            fwrite(STDOUT, '  ' . $line . PHP_EOL);
        }
    }
};
