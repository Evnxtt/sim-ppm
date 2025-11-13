<?php

// Test script to verify that the can() method works with custom permissions
require_once __DIR__.'/vendor/autoload.php';

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Auth;

// Create Laravel application instance
$app = require_once __DIR__.'/bootstrap/app.php';

// Bootstrap the kernel
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Get the admin user
$adminUser = User::where('email', 'admin@polman.ac.id')->first();

if (!$adminUser) {
    echo "ERROR: Admin user not found!\n";
    exit(1);
}

echo "Testing Laravel's can() method with custom permissions for admin user:\n";
echo "Email: " . $adminUser->email . "\n";
echo "Name: " . $adminUser->nama_lengkap . "\n";

// Test some specific permissions using Laravel's Gate system
$permissionsToTest = [
    'view_users',
    'create_users', 
    'edit_users',
    'delete_users',
    'view_permissions',
    'view_jurusan',
    'create_jurusan',
    'view_prodi',
    'view_kegiatan',
    'view_skema',
    'view_proposal',
    'view_kontrak',
    'view_spj',
    'view_monev',
    'view_luaran',
    'view_reports'
];

echo "\nTesting permissions with auth()->user()->can():\n";
foreach ($permissionsToTest as $permission) {
    // Create a fake authenticated user context to test
    Auth::setUser($adminUser);
    $canResult = $adminUser->can($permission);
    echo "  $permission: " . ($canResult ? 'YES' : 'NO') . "\n";
}

echo "\nTesting completed. The 'can()' method should now properly work with custom permissions.\n";