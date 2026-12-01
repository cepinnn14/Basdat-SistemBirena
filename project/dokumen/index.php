<?php
require __DIR__ . '/../config/db.php';

// --- Filter (whitelist) ---
$divisiList = fetch_all_prepared($conn, 'SELECT ID_Divisi, Nama_Divisi FROM DIVISI ORDER BY ID_Divisi');
$validDivisi = array_map('intval', array_column($divisiList, 'ID_Divisi'));

$fStatus = (isset($_GET['status']) && is_string($_GET['status'])) ? $_GET['status'] : '';
if (!in_array($fStatus, STATUS_OPTIONS, true)) {
    $fStatus = '';
}
$fDivisi = (isset($_GET['divisi']) && is_string($_GET['divisi'])) ? (int)$_GET['divisi'] : 0;
if (!in_array($fDivisi, $validDivisi, true)) {
    $fDivisi = 0;
}

// --- Query dinamis (JOIN 5 tabel) ---
$sql = 'SELECT d.ID_Dokumen, d.Judul_Dokumen, d.Nomor_Surat, d.Tautan_GDrive, d.Status_Dokumen,
               j.Nama_Jenis, k.Nama_Kegiatan, v.Nama_Divisi, p.Nama_Lengkap
        FROM DOKUMEN d
        JOIN JENIS_DOKUMEN j ON d.ID_Jenis_Dokumen = j.ID_Jenis_Dokumen
        JOIN KEGIATAN k      ON d.ID_Kegiatan = k.ID_Kegiatan
        JOIN DIVISI v        ON d.ID_Divisi = v.ID_Divisi
        JOIN PENGURUS p      ON d.ID_Pembuat = p.ID_Pengurus
        WHERE 1 = 1';
$types = '';
$params = [];
if ($fStatus !== '') {
    $sql .= ' AND d.Status_Dokumen = ?';
    $types .= 's';
    $params[] = $fStatus;
}
if ($fDivisi > 0) {
    $sql .= ' AND d.ID_Divisi = ?';
    $types .= 'i';
    $params[] = $fDivisi;
}
$sql .= ' ORDER BY d.ID_Dokumen DESC';
$rows = fetch_all_prepared($conn, $sql, $types, $params);

$base = '../';
$pageTitle = 'Daftar Dokumen';
$active = 'dokumen';
require __DIR__ . '/../layout/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Daftar Dokumen</h1>
    <a href="create.php" class="btn btn-primary">+ Tambah Dokumen</a>
</div>

<form method="get" class="card card-body shadow-sm mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label for="status" class="form-label mb-1">Status</label>
            <select name="status" id="status" class="form-select">
                <option value="">Semua</option>
                <?php foreach (STATUS_OPTIONS as $s): ?>
                    <option value="<?= e($s) ?>"<?= $fStatus === $s ? ' selected' : '' ?>><?= e($s) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label for="divisi" class="form-label mb-1">Divisi</label>
            <select name="divisi" id="divisi" class="form-select">
                <option value="">Semua</option>
                <?= render_options($divisiList, 'ID_Divisi', fn($r) => $r['Nama_Divisi'], $fDivisi ?: '') ?>
            </select>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="index.php" class="btn btn-outline-secondary">Reset</a>
        </div>
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Judul</th><th>Nomor Surat</th><th>Jenis</th><th>Kegiatan</th>
                    <th>Divisi</th><th>Pembuat</th><th>Status</th><th>Tautan</th><th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$rows): ?>
                                <tr>
                    <td colspan="9">
                        <div class="empty-state">
                            <div class="birena-char char-boy">
                                <img src="<?= $base ?>assets/img/karakter-baju-biru.png" alt="Karakter Birena berbaju biru">
                            </div>
                            <p>Belum ada dokumen di sini. Yuk, tambahkan dokumen pertamamu!</p>
                        </div>
                    </td>
                </tr>
            <?php endif; ?>
            <?php foreach ($rows as $d): ?>
                <tr>
                    <td><a href="detail.php?id=<?= (int)$d['ID_Dokumen'] ?>"><?= e($d['Judul_Dokumen']) ?></a></td>
                    <td><?= e($d['Nomor_Surat'] ?? '-') ?></td>
                    <td><?= e($d['Nama_Jenis']) ?></td>
                    <td><?= e($d['Nama_Kegiatan']) ?></td>
                    <td><?= e($d['Nama_Divisi']) ?></td>
                    <td><?= e($d['Nama_Lengkap']) ?></td>
                    <td><?= status_badge($d['Status_Dokumen']) ?></td>
                    <td><a href="<?= e($d['Tautan_GDrive']) ?>" target="_blank" rel="noopener noreferrer">Buka</a></td>
                    <td class="text-nowrap">
                        <a href="edit.php?id=<?= (int)$d['ID_Dokumen'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                        <form method="post" action="delete.php?id=<?= (int)$d['ID_Dokumen'] ?>" class="d-inline"
                              onsubmit="return confirm('Yakin ingin menghapus dokumen ini beserta riwayat dan alur persetujuannya?');">
                            <input type="hidden" name="id" value="<?= (int)$d['ID_Dokumen'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<p class="text-muted small mt-2">Menampilkan <?= count($rows) ?> dokumen.</p>

<?php require __DIR__ . '/../layout/footer.php'; ?>
