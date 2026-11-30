<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration {
    private array $names = ['report-sales-report', 'report-sales-withhold-amount'];

    public function up(): void
    {
        $parentId = DB::table('permissions')->where('name', 'reports')->value('id');

        // report-sales-report is the "Sales" menu, the report itself sits under it
        foreach ($this->names as $name) {
            $id = DB::table('permissions')->where('name', $name)->value('id');
            $parentId = $id ?: DB::table('permissions')->insertGetId([
                'parent_id' => $parentId,
                'name' => $name,
                'guard_name' => 'web',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        DB::table('permissions')->whereIn('name', $this->names)->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
