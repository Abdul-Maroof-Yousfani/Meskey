<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Combined (safe to re-run):
 * 1. Export menu permissions
 * 2. Proforma show / edit / delete / create permissions
 * 3. Loading program split: old children moved up, new manage / pending children
 * 4. delivery_challan_data.qty stored with 3 decimals
 */
return new class extends Migration {
    /** Parent permission name => child permission names. Order matters (export-module before its children). */
    private array $tree = [
        'export-sales' => [
            'export-filing',
            'export-module',
            'export-delivery-challan',
            'export-order-addendum',
            'export-bill-of-lading',
            'export-commercial-invoice',
            'export-packing-list',
            'export-shipment-advise',
        ],
        'export-loading-program' => [
            'export-loading-program-dispatch-qc',
            'export-loading-program-second-weighbridge',
        ],
        // Export setup submenu
        'export-module' => [
            'modeofterms',
            'modeoftransport',
            'currency',
            'incoterm',
            'shipmentcompany-list',
            'gafta-list',
            'shipmentcountry-list',
            'workingday-list',
            'documentlist-list',
        ],
        // Proforma list buttons and create page
        'export-proforma' => [
            'proforma-show',
            'proforma-edit',
            'proforma-delete',
            'create-proforma',
        ],
    ];

    private string $loadingParent = 'export-loading-program';

    /** Old children of export-loading-program, moved up next to it (under export-sales). */
    private array $movedChildren = [
        'export-loading-program-qc',
        'export-loading-program-first-weighbridge',
        'export-loading-program-loading-slip',
        'export-loading-program-outer-items',
        'export-loading-program-dispatch-qc',
        'export-loading-program-second-weighbridge',
    ];

    /** New children: Manage Loading Program / Pending Loading Program pages. */
    private array $loadingPages = [
        'export-loading-program-manage',
        'export-loading-program-pending',
    ];

    public function up(): void
    {
        // 1 + 2: menu and proforma permissions
        foreach ($this->tree as $parent => $children) {
            $parentId = DB::table('permissions')->where('name', $parent)->value('id');

            foreach ($children as $name) {
                $this->createPermission($name, $parentId);
            }
        }

        // 3: loading program split
        $parent = DB::table('permissions')->where('name', $this->loadingParent)->first();
        if ($parent) {
            DB::table('permissions')
                ->whereIn('name', $this->movedChildren)
                ->update(['parent_id' => $parent->parent_id, 'updated_at' => now()]);

            // Roles that already have the parent keep both pages (only when the page permission is new)
            $roleIds = DB::table('role_has_permissions')->where('permission_id', $parent->id)->pluck('role_id');

            foreach ($this->loadingPages as $name) {
                $id = $this->createPermission($name, $parent->id);
                if (!$id) {
                    continue;
                }
                foreach ($roleIds as $roleId) {
                    DB::table('role_has_permissions')->insertOrIgnore([
                        'permission_id' => $id,
                        'role_id' => $roleId,
                    ]);
                }
            }
        }

        // 4: qty with 3 decimals (MT), it was rounding to 2
        if (Schema::hasColumn('delivery_challan_data', 'qty')) {
            DB::statement('ALTER TABLE `delivery_challan_data` MODIFY `qty` DECIMAL(15,3) NOT NULL');
        }

        $this->flushPermissionCaches();
    }

    public function down(): void
    {
        if (Schema::hasColumn('delivery_challan_data', 'qty')) {
            DB::statement('ALTER TABLE `delivery_challan_data` MODIFY `qty` DOUBLE(8,2) NOT NULL');
        }

        // Move old children back under export-loading-program
        $loadingParentId = DB::table('permissions')->where('name', $this->loadingParent)->value('id');
        if ($loadingParentId) {
            DB::table('permissions')
                ->whereIn('name', $this->movedChildren)
                ->update(['parent_id' => $loadingParentId, 'updated_at' => now()]);
        }

        $names = array_merge($this->loadingPages, ...array_values($this->tree));
        $ids = DB::table('permissions')->whereIn('name', $names)->pluck('id');

        DB::table('role_has_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('model_has_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();

        $this->flushPermissionCaches();
    }

    /** Creates the permission if missing; returns the new id, or null if it already existed. */
    private function createPermission(string $name, $parentId): ?int
    {
        if (DB::table('permissions')->where('name', $name)->exists()) {
            return null;
        }

        return DB::table('permissions')->insertGetId([
            'name' => $name,
            'guard_name' => 'web',
            'parent_id' => $parentId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function flushPermissionCaches(): void
    {
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        if (class_exists(\App\Services\PermissionService::class) && method_exists(\App\Services\PermissionService::class, 'flush')) {
            \App\Services\PermissionService::flush();
        }
    }
};
