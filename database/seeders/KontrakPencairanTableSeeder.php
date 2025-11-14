<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KontrakPencairanTableSeeder extends Seeder
{
    public function run()
    {
        // Insert kontrak
        DB::table('kontrak')->insert([
            'id' => 1,
            'proposal_id' => 1,
            'nomor' => '123/PPM/2025',
            'tanggal' => '2025-03-01',
            'nilai_disetujui' => 48000000.00,
            'dokumen_kontrak' => '/files/kontrak_123.pdf',
        ]);

        // Insert kontrak termin
        DB::table('kontrak_termin')->insert([
            'id' => 1,
            'kontrak_id' => 1,
            'termin_no' => 1,
            'persentase' => 40.00,
            'nilai' => 19200000.00,
            'target_tanggal' => '2025-03-10',
            'status' => 'dicairkan',
            'dicairkan_pada' => '2025-03-10 10:00:00',
            'dicairkan_oleh' => 6,
        ]);

        DB::table('kontrak_termin')->insert([
            'id' => 2,
            'kontrak_id' => 1,
            'termin_no' => 2,
            'persentase' => 60.00,
            'nilai' => 28800000.00,
            'target_tanggal' => '2025-06-10',
            'status' => 'siap_cair',
        ]);

        // Insert pencairan
        DB::table('pencairan')->insert([
            'id' => 1,
            'proposal_id' => 1,
            'termin_ke' => 1,
            'nilai_disetujui' => 19200000.00,
            'tgl_cair' => '2025-03-10',
            'bukti_transfer' => '/files/bukti_tf_t1.pdf',
            'status' => 'dicairkan',
            'created_at' => now(),
            'created_by' => 6,
        ]);

        DB::table('pencairan')->insert([
            'id' => 2,
            'proposal_id' => 1,
            'termin_ke' => 2,
            'nilai_disetujui' => 28800000.00,
            'tgl_cair' => null,
            'bukti_transfer' => null,
            'status' => 'diajukan',
            'created_at' => now(),
            'created_by' => 6,
        ]);

        // Insert SPJ
        DB::table('spj')->insert([
            'id' => 1,
            'proposal_id' => 1,
            'pencairan_id' => 1,
            'total_realisasi' => 18700000.00,
            'status_verifikasi' => 'verified',
            'verified_by' => 6,
            'verified_at' => now(),
        ]);

        // Insert SPJ items
        DB::table('spj_item')->insert([
            'id' => 1,
            'spj_id' => 1,
            'rab_proposal_id' => 1,
            'uraian' => 'Honor Peneliti',
            'qty' => 6.00,
            'harga_satuan' => 2000000.00,
            'bukti_uri' => '/files/bukti_item1.pdf',
        ]);

        DB::table('spj_item')->insert([
            'id' => 2,
            'spj_id' => 1,
            'rab_proposal_id' => 4,
            'uraian' => 'Kunjungan pabrik (transport)',
            'qty' => 4.00,
            'harga_satuan' => 1000000.00,
            'bukti_uri' => '/files/bukti_item1.pdf',
        ]);

        // Insert laporan monev
        DB::table('laporan_monev')->insert([
            'id' => 1,
            'proposal_id' => 1,
            'periode' => 'kemajuan',
            'persentase' => 70,
            'tanggal_lapor' => '2025-06-15',
            'status' => 'submitted',
            'catatan' => 'Progres sesuai rencana',
            'created_by' => 2,
            'created_at' => now(),
        ]);

        DB::table('laporan_monev')->insert([
            'id' => 2,
            'proposal_id' => 1,
            'periode' => 'akhir',
            'persentase' => 100,
            'tanggal_lapor' => '2025-11-30',
            'status' => 'submitted',
            'catatan' => 'Kegiatan selesai sesuai kontrak',
            'created_by' => 2,
            'created_at' => now(),
        ]);

        // Insert luaran proposal
        DB::table('luaran_proposal')->insert([
            'id' => 1,
            'proposal_id' => 1,
            'kanal' => 'jurnal',
            'judul' => 'Deteksi Cacat Visual untuk QC Produk',
            'level_mutu' => 'SINTA 2',
            'link_bukti' => 'https://doi.org/10.xxxx/abcd',
            'tanggal' => '2025-09-20',
            'created_at' => now(),
        ]);

        DB::table('luaran_proposal')->insert([
            'id' => 2,
            'proposal_id' => 1,
            'kanal' => 'produk',
            'judul' => 'Prototype Sistem QC Berbasis Kamera Industri',
            'level_mutu' => 'TRL 6',
            'link_bukti' => 'https://repo.polman.ac.id/prototype-qc',
            'tanggal' => '2025-09-25',
            'created_at' => now(),
        ]);

        // Insert laporan monev luaran
        DB::table('laporan_monev_luaran')->insert([
            'id' => 1,
            'laporan_monev_id' => 1,
            'luaran_proposal_id' => 1,
        ]);

        DB::table('laporan_monev_luaran')->insert([
            'id' => 2,
            'laporan_monev_id' => 1,
            'luaran_proposal_id' => 2,
        ]);

        // Insert reviewer kepakaran
        DB::table('reviewer_kepakaran')->insert([
            'id' => 1,
            'user_id' => 4,
            'kata_kunci' => 'AI',
        ]);

        DB::table('reviewer_kepakaran')->insert([
            'id' => 2,
            'user_id' => 4,
            'kata_kunci' => 'IoT',
        ]);

        DB::table('reviewer_kepakaran')->insert([
            'id' => 3,
            'user_id' => 5,
            'kata_kunci' => 'Manufaktur',
        ]);

        DB::table('reviewer_kepakaran')->insert([
            'id' => 4,
            'user_id' => 5,
            'kata_kunci' => 'Robotika',
        ]);
    }
}