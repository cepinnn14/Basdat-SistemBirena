<?php
/**
 * config/db.php
 * Koneksi database + fungsi bantu yang dipakai semua halaman.
 */
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_name('BIRENA_SESS'); // nama khusus agar tidak bentrok dengan project lain di localhost
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'SistemBirena';

try {
    $conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $ex) {
    http_response_code(500);
    die('<h3>Koneksi database gagal</h3><p>Pastikan MySQL di XAMPP sudah Start dan database <b>SistemBirena</b> sudah di-import.</p>');
}

const STATUS_OPTIONS = ['Perlu dibuat', 'Sedang diproses', 'Telah diperiksa', 'Diarsipkan'];

/** Escape output HTML. */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Hitung panjang karakter (UTF-8); tetap jalan walau ekstensi mbstring nonaktif. */
function str_len(string $s): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($s, 'UTF-8');
    }
    return (int)preg_match_all('/./us', $s);
}

/** Simpan flash message di session. $type: success | danger | warning | info */
function set_flash(string $type, string $msg): void
{
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

/** Ambil lalu hapus flash message. */
function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    if (!in_array($flash['type'], ['success', 'danger', 'warning', 'info'], true)) {
        $flash['type'] = 'info';
    }
    return $flash;
}

/** Jalankan prepared statement SELECT dan kembalikan semua baris. */
function fetch_all_prepared(mysqli $conn, string $sql, string $types = '', array $params = []): array
{
    $stmt = $conn->prepare($sql);
    if ($types !== '' && count($params) > 0) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

/** Badge Bootstrap sesuai status dokumen. */
function status_badge(string $status): string
{
    $map = [
        'Perlu dibuat'    => 'bg-danger',
        'Sedang diproses' => 'bg-warning text-dark',
        'Telah diperiksa' => 'bg-info text-dark',
        'Diarsipkan'      => 'bg-success',
    ];
    $cls = $map[$status] ?? 'bg-secondary';
    return '<span class="badge ' . $cls . '">' . e($status) . '</span>';
}

/** Format tanggal Indonesia, contoh: 15 Januari 2026 (opsional + jam). */
function tgl_indo(?string $date, bool $withTime = false): string
{
    if (!$date) {
        return '-';
    }
    $ts = strtotime($date);
    if ($ts === false) {
        return $date;
    }
    $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
              'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $out = date('j', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
    return $withTime ? $out . ', ' . date('H:i', $ts) : $out;
}

/** Data referensi untuk dropdown form dokumen. */
function load_ref(mysqli $conn): array
{
    return [
        'divisi'   => fetch_all_prepared($conn, 'SELECT ID_Divisi, Nama_Divisi FROM DIVISI ORDER BY ID_Divisi'),
        'kegiatan' => fetch_all_prepared($conn, 'SELECT ID_Kegiatan, Nama_Kegiatan FROM KEGIATAN ORDER BY Tanggal_Kegiatan'),
        'jenis'    => fetch_all_prepared($conn, 'SELECT ID_Jenis_Dokumen, Nama_Jenis FROM JENIS_DOKUMEN ORDER BY ID_Jenis_Dokumen'),
        'pengurus' => fetch_all_prepared($conn,
            'SELECT p.ID_Pengurus, p.Nama_Lengkap, p.Jabatan, v.Nama_Divisi
             FROM PENGURUS p JOIN DIVISI v ON p.ID_Divisi = v.ID_Divisi
             ORDER BY p.Nama_Lengkap'),
    ];
}

/** Cari nama pengurus dari data referensi. */
function nama_pengurus(array $ref, int $id): string
{
    foreach ($ref['pengurus'] as $p) {
        if ((int)$p['ID_Pengurus'] === $id) {
            return $p['Nama_Lengkap'];
        }
    }
    return '(tidak diketahui)';
}

/** Render <option> untuk dropdown. $label = fungsi baris -> teks. */
function render_options(array $rows, string $idCol, callable $label, $selected): string
{
    $html = '';
    foreach ($rows as $r) {
        $sel = ((string)$r[$idCol] === (string)$selected) ? ' selected' : '';
        $html .= '<option value="' . e($r[$idCol]) . '"' . $sel . '>' . e($label($r)) . '</option>';
    }
    return $html;
}

/**
 * Validasi input form dokumen (create & edit).
 * Mengembalikan [data_bersih, daftar_error].
 */
function validate_dokumen(array $in, array $ref, bool $withEditor = false): array
{
    $str = function (string $k) use ($in): string {
        return (isset($in[$k]) && is_string($in[$k])) ? trim($in[$k]) : '';
    };
    $int = function (string $k) use ($in): int {
        return (isset($in[$k]) && is_scalar($in[$k])) ? (int)$in[$k] : 0;
    };
    $ids = function (array $rows, string $col): array {
        return array_map('intval', array_column($rows, $col));
    };

    $d = [
        'judul'    => $str('judul'),
        'nomor'    => $str('nomor'),
        'tautan'   => $str('tautan'),
        'status'   => $str('status'),
        'divisi'   => $int('divisi'),
        'kegiatan' => $int('kegiatan'),
        'jenis'    => $int('jenis'),
        'pembuat'  => $int('pembuat'),
        'editor'   => $int('editor'),
    ];
    $err = [];

    if ($d['judul'] === '') {
        $err[] = 'Judul dokumen wajib diisi.';
    } elseif (str_len($d['judul']) > 150) {
        $err[] = 'Judul dokumen maksimal 150 karakter.';
    }

    if (str_len($d['nomor']) > 50) {
        $err[] = 'Nomor surat maksimal 50 karakter.';
    }

    if ($d['tautan'] === '') {
        $err[] = 'Tautan Google Drive wajib diisi.';
    } elseif (str_len($d['tautan']) > 500) {
        $err[] = 'Tautan Google Drive maksimal 500 karakter.';
    } else {
        $scheme = strtolower((string)parse_url($d['tautan'], PHP_URL_SCHEME));
        if (filter_var($d['tautan'], FILTER_VALIDATE_URL) === false || !in_array($scheme, ['http', 'https'], true)) {
            $err[] = 'Format tautan tidak valid (harus diawali http:// atau https://).';
        }
    }

    if (!in_array($d['status'], STATUS_OPTIONS, true)) {
        $err[] = 'Status dokumen harus salah satu dari: ' . implode(', ', STATUS_OPTIONS) . '.';
    }
    if (!in_array($d['divisi'], $ids($ref['divisi'], 'ID_Divisi'), true)) {
        $err[] = 'Divisi wajib dipilih.';
    }
    if (!in_array($d['kegiatan'], $ids($ref['kegiatan'], 'ID_Kegiatan'), true)) {
        $err[] = 'Kegiatan wajib dipilih.';
    }
    if (!in_array($d['jenis'], $ids($ref['jenis'], 'ID_Jenis_Dokumen'), true)) {
        $err[] = 'Jenis dokumen wajib dipilih.';
    }
    if (!in_array($d['pembuat'], $ids($ref['pengurus'], 'ID_Pengurus'), true)) {
        $err[] = 'Pembuat wajib dipilih.';
    }
    if ($withEditor && !in_array($d['editor'], $ids($ref['pengurus'], 'ID_Pengurus'), true)) {
        $err[] = 'Field "Diubah oleh" wajib dipilih.';
    }

    return [$d, $err];
}


// --- Autentikasi: semua halaman yang memuat db.php wajib login ---
// Pengecualian: halaman yang mendefinisikan AUTH_PUBLIC sebelum memuat file ini (login.php, logout.php).
require_once __DIR__ . '/auth.php';
if (PHP_SAPI !== 'cli' && !defined('AUTH_PUBLIC')) {
    wajib_login();
}