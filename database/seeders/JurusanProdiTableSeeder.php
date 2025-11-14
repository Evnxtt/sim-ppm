<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class JurusanProdiTableSeeder extends Seeder
{
    public function run()
    {
        // Insert/update jurusan
        DB::table('jurusan')->updateOrInsert(
            ['kode' => 'TI'], // condition
            [
                'nama' => 'Teknik Informatika',
                'created_at' => now(),
            ]
        );

        DB::table('jurusan')->updateOrInsert(
            ['kode' => 'TM'], // condition
            [
                'nama' => 'Teknik Mesin',
                'created_at' => now(),
            ]
        );

        // Insert/update prodi
        DB::table('prodi')->updateOrInsert(
            ['kode' => 'TRIN'], // condition
            [
                'jurusan_id' => 1,
                'nama' => 'Teknologi Rekayasa Informatika Industri',
                'jenjang' => 'D4',
            ]
        );
    }
}