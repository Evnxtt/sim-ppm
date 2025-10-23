<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/flash.php';
require_login();
require_any_role(['admin']);

$type = $_POST['type'] ?? '';
if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    flash_set('app', 'File tidak valid', 'danger');
    header('Location: ' . BASE_URL . '/index.php?page=master_index');
    exit;
}
$rows = file($_FILES['file']['tmp_name'], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
$ins = 0;
$skip = 0;
$pdo->beginTransaction();
try {
    if ($type === 'jurusan') {
        $st = $pdo->prepare("INSERT IGNORE INTO jurusan (nama) VALUES (?)");
        foreach ($rows as $line) {
            $c = str_getcsv($line);
            $nm = trim($c[0] ?? '');
            if (!$nm) {
                $skip++;
                continue;
            }
            $st->execute([$nm]);
            $ins += $st->rowCount();
        }
    } elseif ($type === 'prodi') {
        $stj = $pdo->prepare("SELECT id FROM jurusan WHERE nama=?");
        $sti = $pdo->prepare("INSERT IGNORE INTO prodi (jurusan_id,nama) VALUES (?,?)");
        foreach ($rows as $line) {
            $c = str_getcsv($line);
            $jur = trim($c[0] ?? '');
            $nm = trim($c[1] ?? '');
            if (!$jur || !$nm) {
                $skip++;
                continue;
            }
            $stj->execute([$jur]);
            $jid = (int)$stj->fetchColumn();
            if (!$jid) {
                $skip++;
                continue;
            }
            $sti->execute([$jid, $nm]);
            $ins += $sti->rowCount();
        }
    } else { // skema
        // catatan: untuk kesederhanaan, jika tahun_anggaran belum ada, buat kegiatan baru
        $stk = $pdo->prepare("SELECT id FROM kegiatan WHERE tahun_anggaran=?");
        $insK = $pdo->prepare("INSERT INTO kegiatan (tahun_anggaran,nama_kegiatan) VALUES (?,?)");
        $insS = $pdo->prepare("INSERT IGNORE INTO skema_hibah (kegiatan_id,nama_skema,pendana) VALUES (?,?,?)");
        foreach ($rows as $line) {
            $c = str_getcsv($line);
            $nm = trim($c[0] ?? '');
            $th = (int)trim($c[1] ?? '0');
            $pd = trim($c[2] ?? 'internal');
            if (!$nm || $th <= 0) {
                $skip++;
                continue;
            }
            $stk->execute([$th]);
            $kid = (int)$stk->fetchColumn();
            if (!$kid) {
                $insK->execute([$th, 'Kegiatan TA ' . $th]);
                $kid = (int)$pdo->lastInsertId();
            }
            $insS->execute([$kid, $nm, $pd]);
            $ins += $insS->rowCount();
        }
    }
    $pdo->commit();
    flash_set('app', "Impor $type selesai. Tambah: $ins, lewati: $skip", 'success');
} catch (Throwable $e) {
    $pdo->rollBack();
    flash_set('app', 'Gagal impor: ' . $e->getMessage(), 'danger');
}
header('Location: ' . BASE_URL . '/index.php?page=master_index');
