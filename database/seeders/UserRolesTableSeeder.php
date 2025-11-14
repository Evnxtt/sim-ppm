<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UserRolesTableSeeder extends Seeder
{
    public function run()
    {
        $userRoles = [
            ['user_id' => 1, 'role_id' => 1],  // admin gets admin role
            ['user_id' => 1, 'role_id' => 2],  // admin also gets manajer_skema
            ['user_id' => 1, 'role_id' => 3],  // admin also gets verifikator
            ['user_id' => 2, 'role_id' => 7],  // ketua gets dosen role
            ['user_id' => 3, 'role_id' => 7],  // anggota gets dosen role
            ['user_id' => 4, 'role_id' => 4],  // review1 gets reviewer role
            ['user_id' => 5, 'role_id' => 4],  // review2 gets reviewer role
            ['user_id' => 6, 'role_id' => 6],  // keu gets keuangan role
            ['user_id' => 7, 'role_id' => 5],  // pimpinan gets pimpinan role
            ['user_id' => 8, 'role_id' => 7],  // mhs gets dosen role
        ];

        foreach ($userRoles as $userRole) {
            DB::table('user_role')->updateOrInsert(
                [
                    'user_id' => $userRole['user_id'],
                    'role_id' => $userRole['role_id'],
                ]
            );
        }
    }
}