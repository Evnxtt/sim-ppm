<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DokumenNotifikasiTableSeeder extends Seeder
{
    public function run()
    {
        // Insert dokumen
        DB::table('dokumen')->insert([
            'id' => 1,
            'owner_type' => 'proposal',
            'owner_id' => 1,
            'kategori' => 'proposal_pdf',
            'original_name' => 'proposal_AI_QC.pdf',
            'storage_uri' => '/files/proposal_AI_QC.pdf',
            'mime' => 'application/pdf',
            'size' => 123456,
            'hash' => 'hash123',
            'uploaded_by' => 2,
            'uploaded_at' => now(),
        ]);

        DB::table('dokumen')->insert([
            'id' => 2,
            'owner_type' => 'kontrak',
            'owner_id' => 1,
            'kategori' => 'kontrak_pdf',
            'original_name' => 'kontrak_123.pdf',
            'storage_uri' => '/files/kontrak_123.pdf',
            'mime' => 'application/pdf',
            'size' => 234567,
            'hash' => 'hash456',
            'uploaded_by' => 1,
            'uploaded_at' => now(),
        ]);

        DB::table('dokumen')->insert([
            'id' => 3,
            'owner_type' => 'spj',
            'owner_id' => 1,
            'kategori' => 'bukti_spj',
            'original_name' => 'bukti_t1.zip',
            'storage_uri' => '/files/bukti_t1.zip',
            'mime' => 'application/zip',
            'size' => 345678,
            'hash' => 'hash789',
            'uploaded_by' => 6,
            'uploaded_at' => now(),
        ]);

        // Insert notifikasi
        DB::table('notifikasi')->insert([
            'id' => 1,
            'user_id' => 2,
            'jenis' => 'review',
            'judul' => 'Status Proposal',
            'pesan' => 'Proposal Anda diteruskan ke reviewer.',
            'read_at' => null,
            'created_at' => now(),
        ]);

        DB::table('notifikasi')->insert([
            'id' => 2,
            'user_id' => 2,
            'jenis' => 'informasi',
            'judul' => 'Kontrak Disetujui',
            'pesan' => 'Silakan unduh kontrak dan tanda tangani.',
            'read_at' => null,
            'created_at' => now(),
        ]);

        DB::table('notifikasi')->insert([
            'id' => 3,
            'user_id' => 6,
            'jenis' => 'keuangan',
            'judul' => 'SPJ Masuk',
            'pesan' => 'SPJ termin 1 telah diajukan untuk verifikasi.',
            'read_at' => null,
            'created_at' => now(),
        ]);

        // Insert notification template
        DB::table('notification_template')->insert([
            'id' => 1,
            'code' => 'PROPOSAL_STATUS_CHANGED',
            'channel' => 'both',
            'subject_tpl' => '[PPM] Status {{kode}} -> {{status}}',
            'body_tpl' => 'Status proposal {{kode}} berubah menjadi {{status}} oleh {{petugas}}.',
        ]);

        DB::table('notification_template')->insert([
            'id' => 2,
            'code' => 'REVIEW_ASSIGNED',
            'channel' => 'both',
            'subject_tpl' => '[PPM] Tugas review: {{kode}}',
            'body_tpl' => 'Anda ditugaskan mereview {{kode}} — {{judul}}.',
        ]);
    }
}