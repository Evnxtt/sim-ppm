<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Define default roles
        $roles = [
            ['name' => 'admin', 'display_name' => 'Administrator', 'description' => 'Super administrator role with all permissions'],
            ['name' => 'manajer_skema', 'display_name' => 'Manajer Skema', 'description' => 'Manager for grant schemes'],
            ['name' => 'verifikator', 'display_name' => 'Verifikator', 'description' => 'Verification staff'],
            ['name' => 'dosen', 'display_name' => 'Dosen', 'description' => 'Lecturer'],
            ['name' => 'keuangan', 'display_name' => 'Keuangan', 'description' => 'Finance staff'],
            ['name' => 'pimpinan', 'display_name' => 'Pimpinan', 'description' => 'Leadership'],
            ['name' => 'reviewer', 'display_name' => 'Reviewer', 'description' => 'Proposal reviewer'],
        ];

        // Create roles if they don't exist
        foreach ($roles as $roleData) {
            Role::firstOrCreate(
                ['name' => $roleData['name']],
                [
                    'display_name' => $roleData['display_name'],
                    'description' => $roleData['description'],
                ]
            );
        }
    }
}