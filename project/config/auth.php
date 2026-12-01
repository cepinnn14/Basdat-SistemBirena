<?php
/**
 * config/auth.php
 * Fungsi bantu autentikasi (session, CSRF, proteksi halaman).
 * Di-include otomatis oleh config/db.php.
 */

/** URL dasar project di browser, contoh: "/project/". Dihitung otomatis. */
function app_base_url(): string
{
    $root   = realpath(__DIR__ . '/..');
    $script = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
    $name   = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');

    if ($root !== false && $script !== false) {
        $root   = str_replace('\\', '/', $root);
        $script = str_replace('\\', '/', $script);
        if (strpos($script, $root) === 0) {
            $rel = substr($script, strlen($root)); // contoh: "/dokumen/index.php"
            if ($rel !== '' && substr($name, -strlen($rel)) === $rel) {
                return rtrim(substr($name, 0, -strlen($rel)), '/') . '/';
            }
        }
    }
    return '/project/'; // cadangan jika perhitungan di atas gagal
}

/** Apakah pengguna sudah login. */
function sudah_login(): bool
{
    return isset($_SESSION['auth']['id']) && (int)$_SESSION['auth']['id'] > 0;
}

/** Data akun yang sedang login (atau array kosong). */
function akun_login(): array
{
    return sudah_login() ? $_SESSION['auth'] : [];
}

/** Wajibkan login; jika belum, arahkan ke login.php. */
function wajib_login(): void
{
    if (!sudah_login()) {
        header('Location: ' . app_base_url() . 'login.php');
        exit;
    }
    // Cegah browser menampilkan halaman terproteksi dari cache setelah logout.
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
}

/** Token CSRF per-session. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Validasi token CSRF dari form. */
function csrf_valid($token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf'])
        && is_string($_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], $token);
}