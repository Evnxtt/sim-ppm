<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class UpdateUserPasswordSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Update any users that might have empty passwords or need password reset
        $users = DB::table('users')
            ->where(function($query) {
                $query->whereNull('password')
                      ->orWhere('password', '')
                      ->orWhereNull('password_hash')
                      ->orWhere('password_hash', '');
            })
            ->get();

        foreach ($users as $user) {
            $defaultPassword = 'password'; // Default password for users
            $hashedPassword = Hash::make($defaultPassword);
            
            DB::table('users')
                ->where('id', $user->id)
                ->update([
                    'password' => $hashedPassword,
                    'password_hash' => $hashedPassword,
                    'updated_at' => now(),
                ]);
                
            echo "Updated password for user: {$user->email} (ID: {$user->id})\n";
        }
        
        if ($users->isEmpty()) {
            echo "No users with empty passwords found.\n";
        } else {
            echo "Updated " . $users->count() . " users with empty passwords.\n";
        }
    }
}