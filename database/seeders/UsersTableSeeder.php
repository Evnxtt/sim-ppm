<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UsersTableSeeder extends Seeder
{
    public function run()
    {
        $users = [
            [
                'email' => 'admin@polman.ac.id',
                'password_raw' => 'admin', // Raw password for hashing
                'nama_lengkap' => 'Admin P3M',
                'npp' => 'P3M-001',
                'homebase_jurusan_id' => 1,
                'is_active' => 1,
            ],
            [
                'email' => 'ketua@polman.ac.id',
                'password_raw' => 'password', // Standard default password
                'nama_lengkap' => 'Dr. Andi Ketua',
                'nidn' => '0123456789',
                'npp' => 'D-001',
                'homebase_jurusan_id' => 1,
                'is_active' => 1,
            ],
            [
                'email' => 'anggota@polman.ac.id',
                'password_raw' => 'password', // Standard default password
                'nama_lengkap' => 'Ir. Budi Anggota',
                'nidn' => '9876543210',
                'npp' => 'D-002',
                'homebase_jurusan_id' => 1,
                'is_active' => 1,
            ],
            [
                'email' => 'review1@polman.ac.id',
                'password_raw' => 'password', // Standard default password
                'nama_lengkap' => 'Dr. Citra Reviewer',
                'npp' => 'R-001',
                'homebase_jurusan_id' => 1,
                'is_active' => 1,
            ],
            [
                'email' => 'review2@polman.ac.id',
                'password_raw' => 'password', // Standard default password
                'nama_lengkap' => 'Dr. Dedi Reviewer',
                'npp' => 'R-002',
                'homebase_jurusan_id' => 1,
                'is_active' => 1,
            ],
            [
                'email' => 'keu@polman.ac.id',
                'password_raw' => 'password', // Standard default password
                'nama_lengkap' => 'Sari Keuangan',
                'npp' => 'K-001',
                'homebase_jurusan_id' => 1,
                'is_active' => 1,
            ],
            [
                'email' => 'pimpinan@polman.ac.id',
                'password_raw' => 'password', // Standard default password
                'nama_lengkap' => 'Wadir I',
                'npp' => 'P-001',
                'homebase_jurusan_id' => 1,
                'is_active' => 1,
            ],
            [
                'email' => 'mhs@polman.ac.id',
                'password_raw' => 'password', // Standard default password
                'nama_lengkap' => 'Mahasiswa TRIN',
                'npp' => 'M-001',
                'homebase_jurusan_id' => 1,
                'is_active' => 1,
            ],
        ];

        foreach ($users as $userData) {
            // Create hash for both password fields
            $passwordHash = Hash::make($userData['password_raw']);

            DB::table('users')->updateOrInsert(
                ['email' => $userData['email']], // condition
                [
                    'password' => $passwordHash,          // Laravel's standard password field
                    'password_hash' => $passwordHash,     // Legacy password field
                    'nama_lengkap' => $userData['nama_lengkap'],
                    'npp' => $userData['npp'],
                    'nidn' => $userData['nidn'] ?? null,
                    'homebase_jurusan_id' => $userData['homebase_jurusan_id'],
                    'is_active' => $userData['is_active'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }
}