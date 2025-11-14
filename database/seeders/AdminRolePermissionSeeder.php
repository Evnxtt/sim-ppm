<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AdminRolePermissionSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get role ID for admin (assuming it's ID 1)
        $adminRoleId = 1;

        // Clear existing permissions for admin role to ensure clean assignment
        DB::table('role_permission')->where('role_id', $adminRoleId)->delete();

        // Get all permission IDs
        $allPermissionIds = DB::table('permissions')->pluck('id')->toArray();

        // Prepare data for batch insert
        $rolePermissionData = [];
        foreach($allPermissionIds as $permissionId) {
            $rolePermissionData[] = [
                'role_id' => $adminRoleId,
                'permission_id' => $permissionId,
                'created_at' => now(),
                'updated_at' => now()
            ];
        }

        // Insert all permissions for admin role at once
        if (!empty($rolePermissionData)) {
            DB::table('role_permission')->insert($rolePermissionData);
        }
    }
}
