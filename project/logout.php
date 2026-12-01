<?php
// Boleh dipanggil tanpa login (sesi mungkin sudah habis).
define('AUTH_PUBLIC', true);
require_once __DIR__ . '/config/db.php';

// Logout hanya lewat POST + token CSRF (mencegah logout paksa lewat link/gambar).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valid($_POST['csrf'] ?? null)) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $p['path'],
            'domain'   => $p['domain'],
            'secure'   => $p['secure'],
            'httponly' => $p['httponly'],
            'samesite' => $p['samesite'] ?: 'Lax',
        ]);
    }
    session_destroy();
    header('Location: login.php?keluar=1');
    exit;
}

header('Location: ' . (sudah_login() ? 'index.php' : 'login.php'));
exit;