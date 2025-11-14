<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KomponenRabTableSeeder extends Seeder
{
    public function run()
    {
        $komponenData = [
            ['kode' => 'HNR', 'nama' => 'Honorarium', 'kategori' => 'honor'],
            ['kode' => 'PRJ', 'nama' => 'Perjalanan', 'kategori' => 'perjalanan'],
            ['kode' => 'PRL', 'nama' => 'Peralatan', 'kategori' => 'peralatan'],
            ['kode' => 'BHN', 'nama' => 'Bahan', 'kategori' => 'bahan'],
            ['kode' => 'JSJ', 'nama' => 'Jasa', 'kategori' => 'jasa'],
        ];

        foreach ($komponenData as $komponen) {
            DB::table('komponen_rab')->updateOrInsert(
                ['kode' => $komponen['kode']], // condition
                [
                    'nama' => $komponen['nama'],
                    'kategori' => $komponen['kategori'],
                ]
            );
        }
    }
}