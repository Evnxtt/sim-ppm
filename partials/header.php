<?php
// partials/header.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../lib/flash.php';
require_once __DIR__ . '/../lib/helpers.php';
$user = $_SESSION['user'] ?? null;
?>
<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(APP_NAME) ?></title>
    <!-- Bootstrap 5 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="<?= e(BASE_URL) ?>/public/css/app.css" rel="stylesheet">
</head>

<body class="bg-light">
    <style>
        #pageLoader {
            position: fixed;
            inset: 0;
            background: rgba(255, 255, 255, .6);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 1050;
        }

        #pageLoader .spinner-border {
            width: 3rem;
            height: 3rem;
        }
    </style>
    <div id="pageLoader">
        <div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div>
    </div>
    <script>
        document.addEventListener('submit', function(e) {
            const f = e.target;
            if (f.matches('form')) document.getElementById('pageLoader').style.display = 'flex';
        });
    </script>