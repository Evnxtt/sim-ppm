<?php
require_once __DIR__ . '/audit.php';

/**
 * Rekam audit dengan perbandingan field lama vs. baru.
 * $before/$after berupa array asosiatif (kolom => nilai).
 * $fields (opsional) untuk membatasi kolom yang diaudit.
 */
function audit_diff(PDO $pdo, string $action, string $table, $id, array $before, array $after, array $fields = null): void
{
    if ($fields) {
        $before = array_intersect_key($before, array_flip($fields));
        $after  = array_intersect_key($after, array_flip($fields));
    }
    $changes = [];
    $keys = array_unique(array_merge(array_keys($before), array_keys($after)));
    foreach ($keys as $k) {
        $b = $before[$k] ?? null;
        $a = $after[$k] ?? null;
        if ($b != $a) { // loose compare agar '10' vs 10 dianggap berubah
            $changes[$k] = ['from' => $b, 'to' => $a];
        }
    }
    audit_log($pdo, $action, $table, $id, $before, $after);
    // Opsi: simpan ringkasan changes saja—kita masukkan ke after_data
    if (!empty($changes)) {
        $pdo->prepare("UPDATE audit_log SET after_data=? WHERE id=LAST_INSERT_ID()")->execute([json_encode(['changes' => $changes], JSON_UNESCAPED_UNICODE)]);
    }
}
