<?php
require_once __DIR__ . '/scope.php';

/**
 * Periksa akses terhadap sebuah proposal.
 * Mode: 'view' atau 'edit'
 */
function can_access_proposal(PDO $pdo, int $proposal_id, string $mode = 'view'): bool
{
    if (has_role('admin', 'manajer_skema', 'verifikator', 'pimpinan')) return true;
    $uid = (int)($_SESSION['user']['id'] ?? 0);
    if (!$uid) return false;

    // pemilik (ketua) selalu boleh view/edit sampai status terkunci
    $st = $pdo->prepare("SELECT dosen_ketua_id, prodi_id, status FROM proposal WHERE id=?");
    $st->execute([$proposal_id]);
    $p = $st->fetch();
    if (!$p) return false;

    if ((int)$p['dosen_ketua_id'] === $uid) {
        if ($mode === 'edit') {
            return in_array($p['status'], ['draft', 'revisi', 'submitted'], true);
        }
        return true;
    }

    // dosen satu prodi boleh VIEW (bukan edit) jika kebijakan kampus mengizinkan
    if ($mode === 'view') {
        $up = $pdo->prepare("SELECT prodi_id FROM users WHERE id=?");
        $up->execute([$uid]);
        if ((int)$up->fetchColumn() === (int)$p['prodi_id']) return true;
    }

    // reviewer yang ditugaskan → boleh view (dan input penilaian via modul khusus)
    if (has_role('reviewer') && $mode === 'view') {
        $rv = $pdo->prepare("SELECT COUNT(*) FROM penugasan_reviewer WHERE proposal_id=? AND reviewer_id=?");
        $rv->execute([$proposal_id, $uid]);
        if ((int)$rv->fetchColumn() > 0) return true;
    }

    return false;
}
