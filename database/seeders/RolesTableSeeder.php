<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolesTableSeeder extends Seeder
{
    public function run()
    {
        $roles = [
            ['name' => 'admin'],
            ['name' => 'manajer_skema'],
            ['name' => 'verifikator'],
            ['name' => 'reviewer'],
            ['name' => 'pimpinan'],
            ['name' => 'keuangan'],
            ['name' => 'dosen'],
        ];

        foreach ($roles as $role) {
            DB::table('roles')->updateOrInsert(
                ['name' => $role['name']], // kondisi pencarian
                $role // data yang akan dimasukkan atau diperbarui
            );
        }
    }
}