<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MitraTableSeeder extends Seeder
{
    public function run()
    {
        DB::table('mitra')->updateOrInsert(
            ['nama' => 'PT Inovasi Industri'], // condition
            [
                'jenis' => 'industri',
                'kontak' => '021-123456',
                'alamat' => 'Jl. Industri No.1, Kota',
                'created_at' => now(),
            ]
        );
    }
}