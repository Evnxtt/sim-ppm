<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProposalTableSeeder extends Seeder
{
    public function run()
    {
        // Insert proposal
        DB::table('proposal')->insert([
            'id' => 1,
            'kode' => 'PEN-TR-001',
            'skema_hibah_id' => 1,
            'dosen_ketua_id' => 2,
            'judul' => 'Sistem Monitoring Kualitas Produk berbasis AI',
            'ringkasan' => 'Pengembangan sistem terapan untuk inspeksi kualitas di lini produksi menggunakan visi komputer.',
            'bidang' => 'AI-Manufaktur',
            'kata_kunci' => 'AI,Visi Komputer,QC',
            'tgl_usul' => '2025-02-01',
            'status' => 'selesai',
            'total_usulan' => 48000000.00,
            'mitra_required' => 1,
            'created_at' => now(),
            'updated_at' => now(),
            'created_by' => 2,
            'updated_by' => 1,
        ]);

        // Insert proposal anggota
        DB::table('proposal_anggota')->insert([
            'id' => 1,
            'proposal_id' => 1,
            'user_id' => 2,
            'peran' => 'anggota_dosen',
            'kontribusi_persen' => 60.00,
            'pbl_tefa_flag' => 0,
        ]);

        DB::table('proposal_anggota')->insert([
            'id' => 2,
            'proposal_id' => 1,
            'user_id' => 3,
            'peran' => 'anggota_dosen',
            'kontribusi_persen' => 20.00,
            'pbl_tefa_flag' => 0,
        ]);

        DB::table('proposal_anggota')->insert([
            'id' => 3,
            'proposal_id' => 1,
            'user_id' => 8,
            'peran' => 'mahasiswa',
            'kontribusi_persen' => 20.00,
            'pbl_tefa_flag' => 1,
        ]);

        // Insert proposal mitra
        DB::table('proposal_mitra')->insert([
            'id' => 1,
            'proposal_id' => 1,
            'mitra_id' => 1,
            'bentuk_kerjasama' => 'Validasi kebutuhan & uji coba di pabrik',
            'surat_pernyataan_doc' => '/files/surat_mitra_pti.pdf',
        ]);

        // Insert RAB items
        DB::table('rab_proposal')->insert([
            'id' => 1,
            'proposal_id' => 1,
            'komponen_rab_id' => 1,
            'uraian' => 'Honor Peneliti',
            'qty' => 6.00,
            'harga_satuan' => 2000000.00,
        ]);

        DB::table('rab_proposal')->insert([
            'id' => 2,
            'proposal_id' => 1,
            'komponen_rab_id' => 4,
            'uraian' => 'Bahan pendukung eksperimen',
            'qty' => 1.00,
            'harga_satuan' => 5000000.00,
        ]);

        DB::table('rab_proposal')->insert([
            'id' => 3,
            'proposal_id' => 1,
            'komponen_rab_id' => 3,
            'uraian' => 'Camera industrial + lighting',
            'qty' => 1.00,
            'harga_satuan' => 18000000.00,
        ]);

        DB::table('rab_proposal')->insert([
            'id' => 4,
            'proposal_id' => 1,
            'komponen_rab_id' => 2,
            'uraian' => 'Kunjungan pabrik (transport)',
            'qty' => 4.00,
            'harga_satuan' => 1000000.00,
        ]);

        DB::table('rab_proposal')->insert([
            'id' => 5,
            'proposal_id' => 1,
            'komponen_rab_id' => 5,
            'uraian' => 'Jasa cloud compute',
            'qty' => 6.00,
            'harga_satuan' => 1500000.00,
        ]);

        // Insert status log
        DB::table('proposal_status_log')->insert([
            'id' => 1,
            'proposal_id' => 1,
            'status' => 'submitted',
            'noted_by' => 1,
            'noted_at' => now(),
            'reason' => 'Pengajuan awal',
        ]);

        DB::table('proposal_status_log')->insert([
            'id' => 2,
            'proposal_id' => 1,
            'status' => 'lolos_adm',
            'noted_by' => 1,
            'noted_at' => now(),
            'reason' => 'Administrasi lengkap',
        ]);

        DB::table('proposal_status_log')->insert([
            'id' => 3,
            'proposal_id' => 1,
            'status' => 'dinilai',
            'noted_by' => 1,
            'noted_at' => now(),
            'reason' => 'Diteruskan untuk review',
        ]);

        DB::table('proposal_status_log')->insert([
            'id' => 4,
            'proposal_id' => 1,
            'status' => 'diterima',
            'noted_by' => 1,
            'noted_at' => now(),
            'reason' => 'Rapat pleno',
        ]);

        DB::table('proposal_status_log')->insert([
            'id' => 5,
            'proposal_id' => 1,
            'status' => 'dikontrak',
            'noted_by' => 1,
            'noted_at' => now(),
            'reason' => 'Kontrak ditandatangani',
        ]);

        DB::table('proposal_status_log')->insert([
            'id' => 6,
            'proposal_id' => 1,
            'status' => 'berjalan',
            'noted_by' => 1,
            'noted_at' => now(),
            'reason' => 'Mulai pelaksanaan',
        ]);

        DB::table('proposal_status_log')->insert([
            'id' => 7,
            'proposal_id' => 1,
            'status' => 'selesai',
            'noted_by' => 1,
            'noted_at' => now(),
            'reason' => 'Laporan akhir diterima',
        ]);

        // Insert proposal keputusan
        DB::table('proposal_keputusan')->insert([
            'id' => 1,
            'proposal_id' => 1,
            'final_score' => 83.80,
            'rekomendasi' => 'diterima',
            'decided_by' => 1,
            'decided_at' => now(),
            'catatan' => 'Disetujui dengan plafon 48 juta',
        ]);

        // Insert reviewer assignments
        DB::table('penugasan_reviewer')->insert([
            'id' => 1,
            'proposal_id' => 1,
            'reviewer_id' => 4,
            'assigned_by' => 1,
            'assigned_at' => now(),
        ]);

        DB::table('penugasan_reviewer')->insert([
            'id' => 2,
            'proposal_id' => 1,
            'reviewer_id' => 5,
            'assigned_by' => 1,
            'assigned_at' => now(),
        ]);

        // Insert nilai
        DB::table('penilaian')->insert([
            'id' => 1,
            'penugasan_id' => 1,
            'total_skor' => 85.00,
            'rekomendasi' => 'diterima',
            'catatan' => 'Metode kuat, dampak industri jelas',
            'dinilai_at' => now(),
        ]);

        DB::table('penilaian')->insert([
            'id' => 2,
            'penugasan_id' => 2,
            'total_skor' => 82.50,
            'rekomendasi' => 'diterima',
            'catatan' => 'Layak didanai, mohon penajaman jadwal',
            'dinilai_at' => now(),
        ]);
    }
}