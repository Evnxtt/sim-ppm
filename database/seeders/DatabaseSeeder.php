<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            PermissionTableSeeder::class,      // Create all permissions first
            RolesTableSeeder::class,           // Create roles second
            PermissionSeeder::class,           // Assign default permissions to roles (except admin)
            AdminRolePermissionSeeder::class,  // Assign ALL permissions specifically to admin role (override)
            JurusanProdiTableSeeder::class,    // Create master data: departments and programs
            KomponenRabTableSeeder::class,     // Create RAB components
            KegiatanSkemaTableSeeder::class,   // Create activities and schemes
            MitraTableSeeder::class,           // Create partner organizations
            UsersTableSeeder::class,           // Create users (with proper password handling)
            UserRolesTableSeeder::class,       // Assign roles to users
            UpdateUserPasswordSeeder::class,   // Ensure all users have proper passwords in both fields
        ]);
    }
}
