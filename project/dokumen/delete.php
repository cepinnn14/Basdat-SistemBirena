<?php
require __DIR__ . '/../config/db.php';

// Hanya menerima POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    set_flash('danger', 'Penghapusan hanya dapat dilakukan melalui tombol Hapus (metode POST).');
    header('Location: index.php');
    exit;
}

$id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
if ($id <= 0) {
    set_flash('danger', 'ID dokumen tidak valid.');
    header('Location: index.php');
    exit;
}

try {
    // CASCADE otomatis menghapus RIWAYAT_KEGIATAN, ALUR_PERSETUJUAN, dan NOTIFIKASI terkait
    $stmt = $conn->prepare('DELETE FROM DOKUMEN WHERE ID_Dokumen = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $deleted = $stmt->affected_rows;
    $stmt->close();

    if ($deleted > 0) {
        set_flash('success', 'Dokumen berhasil dihapus.');
    } else {
        set_flash('warning', 'Dokumen tidak ditemukan atau sudah dihapus.');
    }
} catch (mysqli_sql_exception $ex) {
    set_flash('danger', 'Gagal menghapus dokumen: terjadi kesalahan pada database.');
}

header('Location: index.php');
exit;
