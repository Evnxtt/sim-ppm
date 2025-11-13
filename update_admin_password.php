<?php

// Script to update the password for admin@polman.ac.id to 'admin'
require_once __DIR__.'/vendor/autoload.php';

use App\Models\User;

// Create Laravel application instance
$app = require_once __DIR__.'/bootstrap/app.php';

// Bootstrap the kernel
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Find the user with email admin@polman.ac.id
$user = User::where('email', 'admin@polman.ac.id')->first();

if ($user) {
    // Update the password to 'admin' (this will be hashed by the User model's setPasswordAttribute method)
    $user->password = 'admin';
    $user->save();
    
    echo "Password for admin@polman.ac.id has been updated to 'admin'.\n";
} else {
    echo "User with email admin@polman.ac.id not found in the database.\n";
}