<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PermissionTableSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Disable foreign key checks to safely clear and repopulate permissions
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        // Clear existing permissions to ensure clean state
        DB::table('permissions')->truncate();

        $permissions = [
            // Proposals
            'view_proposals',
            'create_proposals',
            'edit_proposals',
            'delete_proposals',
            'review_proposals',
            'approve_proposals',
            'view_all_proposals',
            'submit_proposals',
            'manage_proposal_members',
            'manage_proposal_mitra',
            'manage_proposal_rab',
            'manage_proposal_luaran',

            // Users
            'view_users',
            'create_users',
            'edit_users',
            'delete_users',

            // Roles
            'view_roles',
            'create_roles',
            'edit_roles',
            'delete_roles',

            // Permissions
            'view_permissions',
            'create_permissions',
            'edit_permissions',
            'delete_permissions',

            // Skema Hibah
            'view_skema_hibah',
            'create_skema_hibah',
            'edit_skema_hibah',
            'delete_skema_hibah',

            // Kegiatan
            'view_kegiatan',
            'create_kegiatan',
            'edit_kegiatan',
            'delete_kegiatan',

            // Jurusan
            'view_jurusan',
            'create_jurusan',
            'edit_jurusan',
            'delete_jurusan',

            // Prodi
            'view_prodi',
            'create_prodi',
            'edit_prodi',
            'delete_prodi',

            // Mitra
            'view_mitra',
            'create_mitra',
            'edit_mitra',
            'delete_mitra',

            // Kontrak
            'view_kontrak',
            'create_kontrak',
            'edit_kontrak',
            'delete_kontrak',

            // SPJ
            'view_spj',
            'create_spj',
            'edit_spj',
            'delete_spj',

            // Pencairan
            'view_pencairan',
            'create_pencairan',
            'edit_pencairan',
            'delete_pencairan',

            // Monev
            'view_monev',
            'create_monev',
            'edit_monev',
            'delete_monev',

            // Penilaian
            'view_penilaian',
            'create_penilaian',
            'edit_penilaian',
            'delete_penilaian',

            // Penugasan Reviewer
            'view_penugasan_reviewer',
            'create_penugasan_reviewer',
            'edit_penugasan_reviewer',
            'delete_penugasan_reviewer',

            // RAB Proposal
            'view_rab_proposal',
            'create_rab_proposal',
            'edit_rab_proposal',
            'delete_rab_proposal',

            // Anggota Proposal
            'view_proposal_anggota',
            'create_proposal_anggota',
            'edit_proposal_anggota',
            'delete_proposal_anggota',

            // Luaran Proposal
            'view_luaran_proposal',
            'create_luaran_proposal',
            'edit_luaran_proposal',
            'delete_luaran_proposal',

            // Laporan Monev
            'view_laporan_monev',
            'create_laporan_monev',
            'edit_laporan_monev',
            'delete_laporan_monev',

            // Reviewer Kepakaran
            'view_reviewer_kepakaran',
            'create_reviewer_kepakaran',
            'edit_reviewer_kepakaran',
            'delete_reviewer_kepakaran',

            // Komponen RAB
            'view_komponen_rab',
            'create_komponen_rab',
            'edit_komponen_rab',
            'delete_komponen_rab',

            // Skema Kuota
            'view_skema_kuota',
            'create_skema_kuota',
            'edit_skema_kuota',
            'delete_skema_kuota',

            // Skema RAB Rule
            'view_skema_rab_rule',
            'create_skema_rab_rule',
            'edit_skema_rab_rule',
            'delete_skema_rab_rule',

            // Kontrak Termin
            'view_kontrak_termin',
            'create_kontrak_termin',
            'edit_kontrak_termin',
            'delete_kontrak_termin',

            // SPJ Item
            'view_spj_item',
            'create_spj_item',
            'edit_spj_item',
            'delete_spj_item',

            // Laporan Monev Luaran
            'view_laporan_monev_luaran',
            'create_laporan_monev_luaran',
            'edit_laporan_monev_luaran',
            'delete_laporan_monev_luaran',

            // Audit Log
            'view_audit_log',

            // Notifikasi
            'view_notifikasi',
            'manage_notifikasi',

            // Dokumen
            'view_dokumen',
            'create_dokumen',
            'edit_dokumen',
            'delete_dokumen',

            // Proposal File
            'view_proposal_file',
            'create_proposal_file',
            'edit_proposal_file',
            'delete_proposal_file',

            // Proposal Status Log
            'view_proposal_status_log',
            'create_proposal_status_log',
            'edit_proposal_status_log',
            'delete_proposal_status_log',

            // Proposal Keputusan
            'view_proposal_keputusan',
            'create_proposal_keputusan',
            'edit_proposal_keputusan',
            'delete_proposal_keputusan',
        ];

        foreach($permissions as $permission) {
            DB::table('permissions')->insert([
                'name' => $permission,
                'display_name' => ucfirst(str_replace('_', ' ', $permission)),
                'created_at' => now(),
                'updated_at' => now()
            ]);
        }

        // Re-enable foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
    }
}
