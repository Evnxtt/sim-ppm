<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/helpers.php';
require_once __DIR__ . '/../lib/flash.php';
require_once __DIR__ . '/../lib/csrf.php';
require_once __DIR__ . '/../lib/auth.php';

// Jika sudah login, langsung ke dashboard
if (!empty($_SESSION['user'])) {
    redirect('index.php?page=dashboard');
}

$error = null;
if (is_post()) {
    $email = trim($_POST['email'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    $token = $_POST['csrf_token'] ?? '';

    if (!csrf_verify($token)) {
        $error = 'Invalid CSRF token.';
    } else {
        if (auth_attempt($email, $password)) {
            flash_set('app', 'Login berhasil', 'success');
            redirect('index.php?page=dashboard');
        } else {
            $error = 'Email atau password salah.';
        }
    }
}

include __DIR__ . '/../partials/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0">Login</h5>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= e($error) ?></div>
                <?php endif; ?>
                <form method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input name="email" type="email" class="form-control" required value="<?= e($_POST['email'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input name="password" type="password" class="form-control" required>
                        <div class="form-text">Untuk demo seed, bisa pakai password: <code>admin</code></div>
                    </div>
                    <button class="btn btn-primary w-100" type="submit">Masuk</button>
                    <?php if (SSO_ENABLED): ?>
                        <a class="btn btn-outline-dark w-100 mt-2" href="<?= e(BASE_URL) ?>/index.php?page=sso_login">Masuk via SSO (Stub)</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
        <p class="text-muted mt-3 small">Prototype: <?= e(APP_NAME) ?></p>
    </div>
</div>
<?php include __DIR__ . '/../partials/footer.php'; ?>