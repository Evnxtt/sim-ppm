<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../lib/helpers.php';
require_once __DIR__ . '/../lib/csrf.php'; // Include CSRF library

// Di sistem nyata, ini redirect ke IdP. Di stub, kita tampilkan form "ticket" + email.
?>
<?php 
include __DIR__ . '/../partials/header.php';
include __DIR__ . '/../partials/navbar.php'; 
?>
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h6 class="mb-0">SSO Stub</h6>
    </div>
    <div class="card-body">
        <form method="post" action="<?= e(BASE_URL) ?>/index.php?page=sso_callback">
            <div class="mb-2"><label class="form-label">Email Institusi</label><input name="email" type="email" class="form-control" required></div>
            <div class="mb-2"><label class="form-label">Nama</label><input name="nama" class="form-control" required></div>
            <div class="mb-2"><label class="form-label">Ticket</label><input name="ticket" class="form-control" placeholder="isi apa saja untuk prototipe" required></div>
            <input type="hidden" name="sig" value="<?= hash('sha256', SSO_FAKE_SHARED_SECRET) ?>">
            <?= csrf_field() ?> <!-- Add CSRF field -->
            <button class="btn btn-primary">Lanjut</button>
        </form>
    </div>
</div>
<?php 
include __DIR__ . '/../partials/footer.php'; 
?>