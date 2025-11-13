<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Role;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create or update an admin user
        $adminUser = User::updateOrCreate(
            [
                'email' => 'admin@example.com',
            ],
            [
                'nama_lengkap' => 'Administrator',
                'password' => 'password', // This will be hashed by the setPasswordAttribute method in the User model
                'is_active' => 1,
            ]
        );

        // Find the admin role and assign it to the admin user
        $adminRole = Role::where('name', 'admin')->first();
        
        if ($adminRole) {
            // Remove any existing roles for this user and assign only the admin role
            $adminUser->roles()->sync([$adminRole->id]);
        } else {
            // If admin role doesn't exist, warn the user
            echo "Warning: Admin role does not exist. Make sure PermissionSeeder is run first.\n";
        }

        echo "Admin user created/updated with email: admin@example.com and password: password\n";
    }
}