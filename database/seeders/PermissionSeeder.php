<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Permission;
use App\Models\Role;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Define permissions
        $permissions = [
            // User management permissions
            ['name' => 'view_users', 'display_name' => 'View Users', 'description' => 'View list of users'],
            ['name' => 'create_users', 'display_name' => 'Create Users', 'description' => 'Create new users'],
            ['name' => 'edit_users', 'display_name' => 'Edit Users', 'description' => 'Edit existing users'],
            ['name' => 'delete_users', 'display_name' => 'Delete Users', 'description' => 'Delete users'],
            
            // Role and Permission management permissions
            ['name' => 'view_permissions', 'display_name' => 'View Permissions', 'description' => 'View list of permissions'],
            ['name' => 'create_permissions', 'display_name' => 'Create Permissions', 'description' => 'Create new permissions'],
            ['name' => 'edit_permissions', 'display_name' => 'Edit Permissions', 'description' => 'Edit existing permissions'],
            ['name' => 'delete_permissions', 'display_name' => 'Delete Permissions', 'description' => 'Delete permissions'],
            
            // Master data permissions
            ['name' => 'view_jurusan', 'display_name' => 'View Jurusan', 'description' => 'View list of departments'],
            ['name' => 'create_jurusan', 'display_name' => 'Create Jurusan', 'description' => 'Create new departments'],
            ['name' => 'edit_jurusan', 'display_name' => 'Edit Jurusan', 'description' => 'Edit existing departments'],
            ['name' => 'delete_jurusan', 'display_name' => 'Delete Jurusan', 'description' => 'Delete departments'],
            
            ['name' => 'view_prodi', 'display_name' => 'View Prodi', 'description' => 'View list of study programs'],
            ['name' => 'create_prodi', 'display_name' => 'Create Prodi', 'description' => 'Create new study programs'],
            ['name' => 'edit_prodi', 'display_name' => 'Edit Prodi', 'description' => 'Edit existing study programs'],
            ['name' => 'delete_prodi', 'display_name' => 'Delete Prodi', 'description' => 'Delete study programs'],
            
            ['name' => 'view_kegiatan', 'display_name' => 'View Kegiatan', 'description' => 'View list of activities'],
            ['name' => 'create_kegiatan', 'display_name' => 'Create Kegiatan', 'description' => 'Create new activities'],
            ['name' => 'edit_kegiatan', 'display_name' => 'Edit Kegiatan', 'description' => 'Edit existing activities'],
            ['name' => 'delete_kegiatan', 'display_name' => 'Delete Kegiatan', 'description' => 'Delete activities'],
            
            ['name' => 'view_skema', 'display_name' => 'View Skema', 'description' => 'View list of scheme'],
            ['name' => 'create_skema', 'display_name' => 'Create Skema', 'description' => 'Create new scheme'],
            ['name' => 'edit_skema', 'display_name' => 'Edit Skema', 'description' => 'Edit existing scheme'],
            ['name' => 'delete_skema', 'display_name' => 'Delete Skema', 'description' => 'Delete scheme'],
            ['name' => 'view_skema_kuota', 'display_name' => 'View Skema Kuota', 'description' => 'View scheme quotas'],
            
            // Proposal management permissions
            ['name' => 'view_proposal', 'display_name' => 'View Proposal', 'description' => 'View list of proposals'],
            ['name' => 'create_proposal', 'display_name' => 'Create Proposal', 'description' => 'Create new proposals'],
            ['name' => 'edit_proposal', 'display_name' => 'Edit Proposal', 'description' => 'Edit existing proposals'],
            ['name' => 'delete_proposal', 'display_name' => 'Delete Proposal', 'description' => 'Delete proposals'],
            ['name' => 'submit_proposal', 'display_name' => 'Submit Proposal', 'description' => 'Submit proposals for review'],
            
            // Proposal specific permissions
            ['name' => 'manage_proposal_members', 'display_name' => 'Manage Proposal Members', 'description' => 'Add or remove team members from proposals'],
            ['name' => 'manage_proposal_mitra', 'display_name' => 'Manage Proposal Mitra', 'description' => 'Add or remove partners from proposals'],
            ['name' => 'manage_proposal_rab', 'display_name' => 'Manage Proposal RAB', 'description' => 'Manage proposal budgets'],
            ['name' => 'view_proposal_output', 'display_name' => 'View Proposal Output', 'description' => 'View planned outputs of proposals'],
            
            // Selection and review permissions
            ['name' => 'administrative_verification', 'display_name' => 'Administrative Verification', 'description' => 'Perform administrative verification of proposals'],
            ['name' => 'assign_reviewers', 'display_name' => 'Assign Reviewers', 'description' => 'Assign reviewers to proposals'],
            ['name' => 'review_proposals', 'display_name' => 'Review Proposals', 'description' => 'Review and rate proposals'],
            ['name' => 'pleno_decisions', 'display_name' => 'Pleno Decisions', 'description' => 'Make final decisions on proposals'],
            
            // Contract management permissions
            ['name' => 'view_kontrak', 'display_name' => 'View Contract', 'description' => 'View list of contracts'],
            ['name' => 'create_kontrak', 'display_name' => 'Create Contract', 'description' => 'Create new contracts'],
            ['name' => 'edit_kontrak', 'display_name' => 'Edit Contract', 'description' => 'Edit existing contracts'],
            ['name' => 'delete_kontrak', 'display_name' => 'Delete Contract', 'description' => 'Delete contracts'],
            ['name' => 'disburse_kontrak', 'display_name' => 'Disburse Contract', 'description' => 'Process contract disbursements'],
            
            // SPJ management permissions
            ['name' => 'view_spj', 'display_name' => 'View SPJ', 'description' => 'View list of SPJs'],
            ['name' => 'create_spj', 'display_name' => 'Create SPJ', 'description' => 'Create new SPJs'],
            ['name' => 'edit_spj', 'display_name' => 'Edit SPJ', 'description' => 'Edit existing SPJs'],
            ['name' => 'delete_spj', 'display_name' => 'Delete SPJ', 'description' => 'Delete SPJs'],
            ['name' => 'submit_spj', 'display_name' => 'Submit SPJ', 'description' => 'Submit SPJs for validation'],
            ['name' => 'validate_spj', 'display_name' => 'Validate SPJ', 'description' => 'Validate SPJs'],
            
            // Monitoring and evaluation permissions
            ['name' => 'view_monev', 'display_name' => 'View Monev', 'description' => 'View monitoring and evaluation data'],
            ['name' => 'manage_logbook', 'display_name' => 'Manage Logbook', 'description' => 'Manage activity logbooks'],
            ['name' => 'manage_laporan', 'display_name' => 'Manage Reports', 'description' => 'Manage monitoring reports'],
            
            // Output management permissions
            ['name' => 'view_luaran', 'display_name' => 'View Output', 'description' => 'View list of outputs'],
            ['name' => 'create_luaran', 'display_name' => 'Create Output', 'description' => 'Create new outputs'],
            ['name' => 'edit_luaran', 'display_name' => 'Edit Output', 'description' => 'Edit existing outputs'],
            ['name' => 'delete_luaran', 'display_name' => 'Delete Output', 'description' => 'Delete outputs'],
            ['name' => 'verify_luaran', 'display_name' => 'Verify Output', 'description' => 'Verify outputs'],
            
            // Report permissions
            ['name' => 'view_reports', 'display_name' => 'View Reports', 'description' => 'View system reports'],
        ];

        // Create permissions
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(
                ['name' => $permission['name']],
                [
                    'display_name' => $permission['display_name'],
                    'description' => $permission['description'],
                ]
            );
        }

        // Define role-permission assignments
        $rolePermissions = [
            'admin' => [
                'view_users', 'create_users', 'edit_users', 'delete_users',
                'view_permissions', 'create_permissions', 'edit_permissions', 'delete_permissions',
                'view_jurusan', 'create_jurusan', 'edit_jurusan', 'delete_jurusan',
                'view_prodi', 'create_prodi', 'edit_prodi', 'delete_prodi',
                'view_kegiatan', 'create_kegiatan', 'edit_kegiatan', 'delete_kegiatan',
                'view_skema', 'create_skema', 'edit_skema', 'delete_skema', 'view_skema_kuota',
                'view_proposal', 'create_proposal', 'edit_proposal', 'delete_proposal',
                'manage_proposal_members', 'manage_proposal_mitra', 'manage_proposal_rab', 'view_proposal_output',
                'administrative_verification', 'assign_reviewers', 'review_proposals', 'pleno_decisions',
                'view_kontrak', 'create_kontrak', 'edit_kontrak', 'delete_kontrak', 'disburse_kontrak',
                'view_spj', 'create_spj', 'edit_spj', 'delete_spj', 'submit_spj', 'validate_spj',
                'view_monev', 'manage_logbook', 'manage_laporan',
                'view_luaran', 'create_luaran', 'edit_luaran', 'delete_luaran', 'verify_luaran',
                'view_reports', 'submit_proposal',
            ],
            'manajer_skema' => [
                'view_jurusan', 'view_prodi',
                'view_kegiatan', 'create_kegiatan', 'edit_kegiatan', 'delete_kegiatan',
                'view_skema', 'create_skema', 'edit_skema', 'delete_skema', 'view_skema_kuota',
                'view_proposal', 'create_proposal', 'edit_proposal', 'delete_proposal', 'submit_proposal',
                'manage_proposal_members', 'manage_proposal_mitra', 'manage_proposal_rab', 'view_proposal_output',
                'assign_reviewers', 'review_proposals',
                'view_kontrak', 'create_kontrak', 'edit_kontrak', 'delete_kontrak', 'disburse_kontrak',
                'view_spj', 'create_spj', 'edit_spj', 'delete_spj', 'submit_spj', 'validate_spj',
                'view_monev', 'manage_logbook', 'manage_laporan',
                'view_luaran', 'create_luaran', 'edit_luaran', 'delete_luaran', 'verify_luaran',
            ],
            'verifikator' => [
                'view_jurusan', 'view_prodi',
                'view_kegiatan', 'view_skema',
                'view_proposal', 'administrative_verification', 'pleno_decisions',
                'view_kontrak',
            ],
            'dosen' => [
                'view_proposal', 'create_proposal', 'edit_proposal', 'submit_proposal',
                'manage_proposal_members', 'manage_proposal_mitra', 'manage_proposal_rab', 'view_proposal_output',
                'view_kontrak', 'view_spj', 'create_spj', 'edit_spj', 'submit_spj',
                'view_monev', 'manage_logbook', 'manage_laporan',
                'view_luaran', 'create_luaran', 'edit_luaran', 'verify_luaran',
            ],
            'keuangan' => [
                'view_proposal', 'view_kontrak', 'disburse_kontrak',
                'view_spj', 'validate_spj',
                'view_reports',
            ],
            'pimpinan' => [
                'view_proposal', 'view_kontrak', 
                'view_spj', 'view_monev',
                'view_luaran', 'view_reports',
            ],
            'reviewer' => [
                'view_proposal', 'review_proposals',
                'view_monev', 'view_luaran',
            ],
        ];

        // Assign permissions to existing roles
        foreach ($rolePermissions as $roleName => $permissionNames) {
            $role = Role::where('name', $roleName)->first();
            if ($role) {
                $permissions = Permission::whereIn('name', $permissionNames)->get();
                $role->permissions()->sync($permissions);
            } else {
                echo "Warning: Role '$roleName' does not exist. Make sure RoleSeeder is run first.\n";
            }
        }
    }
}
