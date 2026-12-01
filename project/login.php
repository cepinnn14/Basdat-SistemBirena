<?php
// Halaman ini boleh diakses tanpa login.
define('AUTH_PUBLIC', true);
require_once __DIR__ . '/config/db.php';

// Jika sudah login, langsung ke dashboard.
if (sudah_login()) {
    header('Location: index.php');
    exit;
}

const LOGIN_MAKS_GAGAL   = 5; // jumlah gagal sebelum akun dikunci sementara
const LOGIN_KUNCI_MENIT  = 5; // lama kunci (menit)
// Hash palsu: dipakai agar waktu respons sama walau akun tidak ditemukan.
const LOGIN_HASH_PALSU   = '$2y$10$Oxw6szDvySgN/8.vETgQXus7hdhXhziP2DOJ4bNAS0dTi1g1Lv2iu';

$error    = '';
$info     = isset($_GET['keluar']) ? 'Anda telah keluar dari sistem.' : '';
$identitas = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identitas = isset($_POST['identitas']) && is_string($_POST['identitas']) ? trim($_POST['identitas']) : '';
    $password  = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';

    if (!csrf_valid($_POST['csrf'] ?? null)) {
        $error = 'Sesi formulir kedaluwarsa. Silakan coba lagi.';
    } elseif ($identitas === '' || $password === '') {
        $error = 'Username/email dan password wajib diisi.';
    } elseif (str_len($identitas) > 100 || strlen($password) > 200) {
        $error = 'Username/email atau password salah.';
    } else {
        $stmt = $conn->prepare(
            'SELECT ID_Akun, Username, Nama_Tampilan, Password_Hash,
                    (Terkunci_Sampai IS NOT NULL AND Terkunci_Sampai > NOW()) AS Terkunci
             FROM AKUN_ADMIN
             WHERE Username = ? OR Email = ?
             LIMIT 1'
        );
        $stmt->bind_param('ss', $identitas, $identitas);
        $stmt->execute();
        $akun = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($akun && (int)$akun['Terkunci'] === 1) {
            $error = 'Terlalu banyak percobaan gagal. Coba lagi dalam ' . LOGIN_KUNCI_MENIT . ' menit.';
        } else {
            $hash  = $akun ? $akun['Password_Hash'] : LOGIN_HASH_PALSU;
            $valid = password_verify($password, $hash) && $akun;

            if ($valid) {
                // Perbarui hash jika algoritma default PHP berubah.
                if (password_needs_rehash($akun['Password_Hash'], PASSWORD_DEFAULT)) {
                    $newHash = password_hash($password, PASSWORD_DEFAULT);
                    $up = $conn->prepare('UPDATE AKUN_ADMIN SET Password_Hash = ? WHERE ID_Akun = ?');
                    $id = (int)$akun['ID_Akun'];
                    $up->bind_param('si', $newHash, $id);
                    $up->execute();
                    $up->close();
                }

                $id = (int)$akun['ID_Akun'];
                $up = $conn->prepare('UPDATE AKUN_ADMIN SET Gagal_Login = 0, Terkunci_Sampai = NULL, Login_Terakhir = NOW() WHERE ID_Akun = ?');
                $up->bind_param('i', $id);
                $up->execute();
                $up->close();

                session_regenerate_id(true);
                $_SESSION['auth'] = [
                    'id'       => $id,
                    'username' => $akun['Username'],
                    'nama'     => $akun['Nama_Tampilan'],
                ];
                unset($_SESSION['csrf']);

                header('Location: index.php');
                exit;
            }

            if ($akun) {
                $id   = (int)$akun['ID_Akun'];
                $maks = LOGIN_MAKS_GAGAL;
                $mnt  = LOGIN_KUNCI_MENIT;
                $up = $conn->prepare(
                    'UPDATE AKUN_ADMIN SET
                        Terkunci_Sampai = IF(Gagal_Login + 1 >= ?, NOW() + INTERVAL ? MINUTE, Terkunci_Sampai),
                        Gagal_Login     = IF(Gagal_Login + 1 >= ?, 0, Gagal_Login + 1)
                     WHERE ID_Akun = ?'
                );
                $up->bind_param('iiii', $maks, $mnt, $maks, $id);
                $up->execute();
                $up->close();
            }
            $error = 'Username/email atau password salah.';
        }
    }
}

$base = '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - Sistem Birena IPB</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= $base ?>assets/css/style.css">
    <link rel="stylesheet" href="<?= $base ?>assets/css/login.css">
</head>
<body class="login-page">

<main class="login-wrap">
    <div class="login-card">
        <img src="<?= $base ?>assets/img/logo-birena.png" alt="Logo Birena - Bimbingan Remaja dan Anak-anak" class="login-logo">

        <h1 class="login-title">Masuk</h1>
        <p class="login-subtitle">Sistem Manajemen Administrasi UKM Birena IPB</p>

        <?php if ($error): ?>
            <div class="alert alert-danger login-alert" role="alert">
                <i class="bi bi-exclamation-circle"></i> <span><?= e($error) ?></span>
            </div>
        <?php elseif ($info): ?>
            <div class="alert alert-success login-alert" role="status">
                <i class="bi bi-check-circle"></i> <span><?= e($info) ?></span>
            </div>
        <?php endif; ?>

        <form method="post" action="login.php" autocomplete="on" novalidate>
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

            <div class="mb-3">
                <label for="identitas" class="form-label">Username atau Email</label>
                <input type="text" class="form-control" id="identitas" name="identitas"
                       value="<?= e($identitas) ?>" maxlength="100" required autofocus
                       autocomplete="username" autocapitalize="none" spellcheck="false">
            </div>

            <div class="mb-4">
                <label for="password" class="form-label">Password</label>
                <div class="password-group">
                    <input type="password" class="form-control" id="password" name="password"
                           maxlength="200" required autocomplete="current-password">
                    <button type="button" class="password-toggle" id="togglePassword"
                            aria-label="Tampilkan password" aria-pressed="false" title="Tampilkan password">
                        <i class="bi bi-eye" id="togglePasswordIcon"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100">Masuk</button>
        </form>
    </div>
    <p class="login-footer">&copy; <?= date('Y') ?> UKM Birena IPB</p>
</main>

<script>
    (function () {
        var input = document.getElementById('password');
        var btn   = document.getElementById('togglePassword');
        var icon  = document.getElementById('togglePasswordIcon');
        btn.addEventListener('click', function () {
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
            var label = show ? 'Sembunyikan password' : 'Tampilkan password';
            btn.setAttribute('aria-label', label);
            btn.setAttribute('title', label);
            input.focus();
        });
    })();
</script>
</body>
</html>