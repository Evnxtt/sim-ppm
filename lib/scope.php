<?php
function user_scope_clause(PDO $pdo, string $table_alias_proposal = 'p'): array
{
    // Admin/manajer/verifikator/pimpinan melihat semua
    if (has_role('admin', 'manajer_skema', 'verifikator', 'pimpinan')) return ['clause' => '1=1', 'params' => []];
    // Reviewer melihat penugasan yang terkait (sudah di-filter di modul review)
    // Dosen: hanya proposal miliknya atau satu prodi
    $uid = $_SESSION['user']['id'];
    $prodi = $pdo->prepare("SELECT prodi_id FROM users WHERE id=?");
    $prodi->execute([$uid]);
    $pid = (int)$prodi->fetchColumn();
    if ($pid > 0) {
        return [
            'clause' => "$table_alias_proposal.prodi_id=:sp_prodi OR $table_alias_proposal.dosen_ketua_id=:sp_user",
            'params' => [':sp_prodi' => $pid, ':sp_user' => $uid]
        ];
    }
    return ['clause' => "$table_alias_proposal.dosen_ketua_id=:sp_user", 'params' => [':sp_user' => $uid]];
}
