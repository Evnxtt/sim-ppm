<?php
require_once __DIR__ . '/scope.php';

function proposal_listing(PDO $pdo, array $opts = []): array
{
    // $opts: ['page'=>1,'per'=>25,'q'=>null,'status'=>null,'year'=>null,'prodi_id'=>null]
    $page = max(1, (int)($opts['page'] ?? 1));
    $per  = min(100, max(5, (int)($opts['per'] ?? 25)));
    $off  = ($page - 1) * $per;

    $sc = user_scope_clause($pdo, 'p');
    $w = ["1=1", $sc['clause']];
    $pr = $sc['params'];

    if ($q = trim((string)($opts['q'] ?? ''))) {
        $w[] = "(p.kode LIKE :q OR p.judul LIKE :q)";
        $pr[':q'] = "%$q%";
    }
    if ($st = ($opts['status'] ?? null)) {
        $w[] = "p.status = :st";
        $pr[':st'] = $st;
    }
    if ($yr = (int)($opts['year'] ?? 0)) {
        $w[] = "ky.tahun_anggaran = :yr";
        $pr[':yr'] = $yr;
    }
    if ($pd = (int)($opts['prodi_id'] ?? 0)) {
        $w[] = "p.prodi_id = :pd";
        $pr[':pd'] = $pd;
    }

    $sqlBase = "FROM proposal p
    JOIN skema_hibah sh ON sh.id=p.skema_hibah_id
    JOIN kegiatan ky ON ky.id=sh.kegiatan_id
    LEFT JOIN prodi pr ON pr.id=p.prodi_id
    LEFT JOIN jurusan j ON j.id=pr.jurusan_id
    WHERE " . implode(' AND ', $w);

    $total = (int)$pdo->prepare("SELECT COUNT(*) " . $sqlBase)->execute($pr) ?: 0;
    $stc = $pdo->prepare("SELECT COUNT(*) " . $sqlBase);
    $stc->execute($pr);
    $total = (int)$stc->fetchColumn();

    $sql = "SELECT p.*, sh.nama_skema, ky.tahun_anggaran, pr.nama AS prodi, j.nama AS jurusan " . $sqlBase . " ORDER BY p.id DESC LIMIT $per OFFSET $off";
    $stm = $pdo->prepare($sql);
    $stm->execute($pr);
    $rows = $stm->fetchAll();

    return ['rows' => $rows, 'total' => $total, 'page' => $page, 'per' => $per, 'pages' => max(1, (int)ceil($total / $per))];
}
