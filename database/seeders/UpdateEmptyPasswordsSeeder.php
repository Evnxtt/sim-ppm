<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UpdateEmptyPasswordsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Update users who have empty or NULL password_hash with a default password
        $users = DB::table('users')
            ->where(function($query) {
                $query->whereNull('password_hash')
                      ->orWhere('password_hash', '')
                      ->orWhereNull('password')  // Also check the password column
                      ->orWhere('password', '');
            })
            ->get();

        foreach ($users as $user) {
            // Generate a default hashed password (we'll use 'password' as default)
            $defaultPasswordHash = Hash::make('password');

            // Update both password and password_hash columns to ensure compatibility
            DB::table('users')
                ->where('id', $user->id)
                ->update([
                    'password' => $defaultPasswordHash,
                    'password_hash' => $defaultPasswordHash,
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
