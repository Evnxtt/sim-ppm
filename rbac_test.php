<?php

// Test script to verify the RBAC implementation
require_once __DIR__.'/vendor/autoload.php';

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\Role;
use App\Models\Permission;

// Create Laravel application instance
$app = require_once __DIR__.'/bootstrap/app.php';

// Create a test to verify admin user permissions
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Get the admin user
$adminUser = User::where('email', 'admin@example.com')->first();

if (!$adminUser) {
    echo "ERROR: Admin user not found!\n";
    exit(1);
}

echo "Testing RBAC implementation for admin user:\n";
echo "Email: " . $adminUser->email . "\n";
echo "Name: " . $adminUser->nama_lengkap . "\n";

// Check if the user has the admin role
$hasAdminRole = $adminUser->hasRole('admin');
echo "Has Admin Role: " . ($hasAdminRole ? 'YES' : 'NO') . "\n";

// Count user's permissions
$userPermissions = $adminUser->permissions()->count();
echo "Number of permissions: $userPermissions\n";

// Check some specific permissions that an admin should have
$permissionsToCheck = [
    'view_users', 'create_users', 'edit_users', 'delete_users',
    'view_permissions', 'create_permissions', 'edit_permissions',
    'view_roles', 'create_roles', 'edit_roles', 'delete_roles',
    'view_proposal', 'create_proposal', 'edit_proposal', 'delete_proposal'
];

echo "\nChecking specific admin permissions:\n";
foreach ($permissionsToCheck as $permission) {
    $hasPermission = $adminUser->hasPermission($permission);
    echo "  $permission: " . ($hasPermission ? 'YES' : 'NO') . "\n";
}

echo "\nRBAC setup verification completed.\n";
echo "Admin user should now have full access to all system features.\n";