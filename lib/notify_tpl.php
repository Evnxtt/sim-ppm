<?php
require_once __DIR__ . '/notify.php';

function tpl_render(string $tpl, array $vars): string
{
    return preg_replace_callback('/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/', function ($m) use ($vars) {
        $k = $m[1];
        return htmlspecialchars((string)($vars[$k] ?? ''), ENT_QUOTES, 'UTF-8');
    }, $tpl);
}

function notify_using_template(PDO $pdo, int $user_id, string $tpl_code, array $vars, string $link = null): void
{
    // baca preferensi user
    $pref = $pdo->prepare("SELECT inapp_enabled,email_enabled FROM user_pref_notify WHERE user_id=?");
    $pref->execute([$user_id]);
    $pf = $pref->fetch() ?: ['inapp_enabled' => 1, 'email_enabled' => 0];

    $t = $pdo->prepare("SELECT * FROM notification_template WHERE code=?");
    $t->execute([$tpl_code]);
    $tpl = $t->fetch();
    if (!$tpl) {
        // fallback jika template tidak ada
        $title = $vars['title'] ?? $tpl_code;
        $msg   = $vars['message'] ?? json_encode($vars, JSON_UNESCAPED_UNICODE);
        if ($pf['inapp_enabled']) notify_user($pdo, $user_id, $title, $msg, $link);
        return;
    }

    $subject = $tpl['subject_tpl'] ? tpl_render($tpl['subject_tpl'], $vars) : ($vars['title'] ?? $tpl_code);
    $body    = tpl_render($tpl['body_tpl'], $vars);

    if (in_array($tpl['channel'], ['inapp', 'both'], true) && (int)$pf['inapp_enabled'] === 1) {
        notify_user($pdo, $user_id, $subject, $body, $link);
    }
    if (in_array($tpl['channel'], ['email', 'both'], true) && (int)$pf['email_enabled'] === 1) {
        // ambil email user
        $u = $pdo->prepare("SELECT email FROM users WHERE id=?");
        $u->execute([$user_id]);
        $email = $u->fetchColumn();
        if ($email) queue_email($pdo, $email, $subject, strip_tags($body . "\n\nLink: " . $link));
    }
}
