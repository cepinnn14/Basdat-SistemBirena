<?php
/**
 * tools/buat_admin.php
 * Membuat akun administrator PERTAMA. Hanya bisa dijalankan dari terminal (CLI),
 * tidak bisa dibuka lewat browser. Password di-hash dengan password_hash().
 *
 * Jalankan (Windows/XAMPP):
 *   C:\xampp\php\php.exe C:\xampp\htdocs\project\tools\buat_admin.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden');
}

define('AUTH_PUBLIC', true);
require __DIR__ . '/../config/db.php';

function tanya(string $label, bool $rahasia = false): string
{
    echo $label;
    $hidden = false;
    if ($rahasia && DIRECTORY_SEPARATOR === '/' && function_exists('posix_isatty') && posix_isatty(STDIN)) {
        shell_exec('stty -echo');
        $hidden = true;
    }
    $line = fgets(STDIN);
    if ($hidden) {
        shell_exec('stty echo');
        echo PHP_EOL;
    }
    return $line === false ? '' : rtrim($line, "\r\n");
}

$jumlah = (int)$conn->query('SELECT COUNT(*) FROM AKUN_ADMIN')->fetch_row()[0];
if ($jumlah > 0) {
    exit("Sudah ada akun di tabel AKUN_ADMIN. Script ini hanya untuk membuat akun pertama.\n");
}

echo "=== Buat akun administrator pertama ===\n";
$username = tanya('Username (3-50 karakter: huruf, angka, titik, garis bawah, strip): ');
$email    = tanya('Email: ');
$nama     = tanya('Nama tampilan: ');
echo "Catatan: di Windows, password yang diketik akan terlihat di layar. Tutup terminal setelah selesai.\n";
$pass1    = tanya('Password (minimal 10 karakter): ', true);
$pass2    = tanya('Ulangi password: ', true);

$err = [];
if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
    $err[] = 'Username tidak valid.';
}
if (strlen($email) > 100 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    $err[] = 'Email tidak valid.';
}
if ($nama === '' || str_len($nama) > 100) {
    $err[] = 'Nama tampilan wajib diisi (maksimal 100 karakter).';
}
if (strlen($pass1) < 10) {
    $err[] = 'Password minimal 10 karakter.';
}
if ($pass1 !== $pass2) {
    $err[] = 'Konfirmasi password tidak sama.';
}
if ($err) {
    exit("Gagal:\n- " . implode("\n- ", $err) . "\n");
}

$hash = password_hash($pass1, PASSWORD_DEFAULT);
$stmt = $conn->prepare('INSERT INTO AKUN_ADMIN (Username, Email, Nama_Tampilan, Password_Hash) VALUES (?, ?, ?, ?)');
$stmt->bind_param('ssss', $username, $email, $nama, $hash);
$stmt->execute();
$stmt->close();

echo "Berhasil. Akun '$username' dibuat. Silakan login di http://localhost/project/login.php\n";