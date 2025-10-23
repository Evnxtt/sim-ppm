<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/csrf.php';
require_once __DIR__ . '/../../lib/flash.php';
require_login();

$uid = $_SESSION['user']['id'];
$row = $pdo->prepare("SELECT * FROM user_pref_notify WHERE user_id=?");
$row->execute([$uid]);
$pref = $row->fetch();

$errors = [];
if (is_post()) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[] = 'CSRF token tidak valid.';
    $inapp  = (int)isset($_POST['inapp_enabled']);
    $email  = (int)isset($_POST['email_enabled']);
    $digest = (int)isset($_POST['digest_enabled']);
    $day    = $_POST['digest_day'] ?? 'Mon';
    $hour   = (int)($_POST['digest_hour'] ?? 8);
    if (!$errors) {
        if ($pref) {
            $pdo->prepare("UPDATE user_pref_notify SET inapp_enabled=?,email_enabled=?,digest_enabled=?,digest_day=?,digest_hour=? WHERE user_id=?")
                ->execute([$inapp, $email, $digest, $day, $hour, $uid]);
        } else {
            $pdo->prepare("INSERT INTO user_pref_notify (user_id,inapp_enabled,email_enabled,digest_enabled,digest_day,digest_hour) VALUES (?,?,?,?,?,?)")
                ->execute([$uid, $inapp, $email, $digest, $day, $hour]);
        }
        flash_set('app', 'Preferensi disimpan', 'success');
        header('Location: ' . BASE_URL . '/index.php?page=settings_notify');
        exit;
    }
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h6 class="mb-0">Preferensi Notifikasi</h6>
    </div>
    <div class="card-body">
        <?php if ($f = flash_get('app')): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endif; ?>
        <?php if ($errors): ?><div class="alert alert-danger">
                <ul class="mb-0"><?php foreach ($errors as $e) echo '<li>' . e($e) . '</li>'; ?></ul>
            </div><?php endif; ?>
        <form method="post">
            <?= csrf_field() ?>
            <div class="form-check"><input class="form-check-input" type="checkbox" name="inapp_enabled" id="a" <?= ($pref['inapp_enabled'] ?? 1) ? 'checked' : '' ?>><label class="form-check-label" for="a">In-App</label></div>
            <div class="form-check"><input class="form-check-input" type="checkbox" name="email_enabled" id="b" <?= ($pref['email_enabled'] ?? 0) ? 'checked' : '' ?>><label class="form-check-label" for="b">Email</label></div>
            <div class="form-check"><input class="form-check-input" type="checkbox" name="digest_enabled" id="c" <?= ($pref['digest_enabled'] ?? 0) ? 'checked' : '' ?>><label class="form-check-label" for="c">Ringkasan Mingguan</label></div>
            <div class="row g-2 mt-2">
                <div class="col-md-4">
                    <label class="form-label">Hari Digest</label>
                    <select name="digest_day" class="form-select">
                        <?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $d): ?>
                            <option value="<?= $d ?>" <?= (($pref['digest_day'] ?? 'Mon') === $d) ? 'selected' : '' ?>><?= $d ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Jam</label>
                    <input type="number" class="form-control" name="digest_hour" min="0" max="23" value="<?= e((string)($pref['digest_hour'] ?? 8)) ?>">
                </div>
            </div>
            <button class="btn btn-primary mt-3">Simpan</button>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>