<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KegiatanSkemaTableSeeder extends Seeder
{
    public function run()
    {
        // Insert/update kegiatan
        $kegiatan = DB::table('kegiatan')->updateOrInsert(
            ['nama' => 'PPM Internal 2025'],
            [
                'tahun_anggaran' => '2025',
                'tanggal_mulai' => '2025-01-15',
                'tanggal_selesai' => '2025-12-15',
                'status' => 'dibuka',
                'created_at' => now(),
            ]
        );

        // Get kegiatan_id (either existing or newly created)
        $kegiatanId = DB::table('kegiatan')->where('nama', 'PPM Internal 2025')->value('id');

        // Insert/update skema hibah
        $skema1 = DB::table('skema_hibah')->updateOrInsert(
            ['nama_skema' => 'Penelitian Terapan Unggulan'],
            [
                'kegiatan_id' => $kegiatanId,
                'jenis' => 'penelitian',
                'pagu_total' => 200000000.00,
                'plafon_maks' => 50000000.00,
                'min_anggota' => 2,
                'max_anggota' => 5,
                'status' => 'aktif',
                'created_at' => now(),
            ]
        );

        $skema2 = DB::table('skema_hibah')->updateOrInsert(
            ['nama_skema' => 'Pengabdian Kemitraan Industri'],
            [
                'kegiatan_id' => $kegiatanId,
                'jenis' => 'pengabdian',
                'pagu_total' => 150000000.00,
                'plafon_maks' => 30000000.00,
                'min_anggota' => 2,
                'max_anggota' => 5,
                'status' => 'aktif',
                'created_at' => now(),
            ]
        );

        // Get or create prodi if it doesn't exist (assuming it exists with id 1)
        $prodiId = 1; // Assuming Teknologi Rekayasa Informatika Industri exists

        // Get skema IDs for inserting kuota and rules
        $skema1Id = DB::table('skema_hibah')->where('nama_skema', 'Penelitian Terapan Unggulan')->value('id');
        $skema2Id = DB::table('skema_hibah')->where('nama_skema', 'Pengabdian Kemitraan Industri')->value('id');

        // Insert/update skema kuota
        DB::table('skema_kuota')->updateOrInsert(
            ['skema_id' => $skema1Id, 'prodi_id' => $prodiId],
            [
                'kuota' => 10,
                'max_plafon_per_proposal' => 50000000.00,
            ]
        );

        DB::table('skema_kuota')->updateOrInsert(
            ['skema_id' => $skema2Id, 'prodi_id' => $prodiId],
            [
                'kuota' => 10,
                'max_plafon_per_proposal' => 30000000.00,
            ]
        );

        // Insert/update skema RAB rules
        DB::table('skema_rab_rule')->updateOrInsert(
            ['skema_hibah_id' => $skema1Id],
            [
                'cap_total' => 50000000.00,
                'cap_honor' => 20000000.00,
                'cap_perjalanan' => 10000000.00,
                'pct_honor_max' => 40.00,
                'pct_perjalanan_max' => 20.00,
                'updated_at' => now(),
            ]
        );

        DB::table('skema_rab_rule')->updateOrInsert(
            ['skema_hibah_id' => $skema2Id],
            [
                'cap_total' => 50000000.00,
                'cap_honor' => 20000000.00,
                'cap_perjalanan' => 10000000.00,
                'pct_honor_max' => 40.00,
                'pct_perjalanan_max' => 20.00,
                'updated_at' => now(),
            ]
        );
    }
}