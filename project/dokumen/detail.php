<?php
require __DIR__ . '/../config/db.php';

$id = (int)($_GET['id'] ?? 0);

$rows = fetch_all_prepared(
    $conn,
    'SELECT d.ID_Dokumen, d.Judul_Dokumen, d.Nomor_Surat, d.Tautan_GDrive, d.Status_Dokumen,
            j.Nama_Jenis, k.Nama_Kegiatan, k.Tanggal_Kegiatan, k.Lokasi_Kegiatan,
            v.Nama_Divisi, p.Nama_Lengkap AS Pembuat, p.Jabatan AS Jabatan_Pembuat
     FROM DOKUMEN d
     JOIN JENIS_DOKUMEN j ON d.ID_Jenis_Dokumen = j.ID_Jenis_Dokumen
     JOIN KEGIATAN k      ON d.ID_Kegiatan = k.ID_Kegiatan
     JOIN DIVISI v        ON d.ID_Divisi = v.ID_Divisi
     JOIN PENGURUS p      ON d.ID_Pembuat = p.ID_Pengurus
     WHERE d.ID_Dokumen = ?',
    'i',
    [$id]
);

if (!$rows) {
    set_flash('danger', 'Dokumen tidak ditemukan.');
    header('Location: index.php');
    exit;
}
$doc = $rows[0];

$riwayat = fetch_all_prepared(
    $conn,
    'SELECT r.Tracker_Kegiatan, r.Waktu_Update_Tracker, p.Nama_Lengkap AS Pengurus, p.Jabatan
     FROM RIWAYAT_KEGIATAN r
     JOIN PENGURUS p ON r.ID_Pengurus = p.ID_Pengurus
     WHERE r.ID_Dokumen = ?
     ORDER BY r.Waktu_Update_Tracker DESC, r.ID_Riwayat_Kegiatan DESC',
    'i',
    [$id]
);

$base = '../';
$pageTitle = 'Detail Dokumen';
$active = 'dokumen';
require __DIR__ . '/../layout/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h1 class="h3 mb-0">Detail Dokumen</h1>
    <div class="d-flex gap-2">
        <a href="edit.php?id=<?= (int)$doc['ID_Dokumen'] ?>" class="btn btn-primary">Edit</a>
        <form method="post" action="delete.php?id=<?= (int)$doc['ID_Dokumen'] ?>" class="d-inline"
              onsubmit="return confirm('Yakin ingin menghapus dokumen ini beserta riwayat dan alur persetujuannya?');">
            <input type="hidden" name="id" value="<?= (int)$doc['ID_Dokumen'] ?>">
            <button type="submit" class="btn btn-danger">Hapus</button>
        </form>
        <a href="index.php" class="btn btn-outline-secondary">Kembali</a>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header"><strong>Info Dokumen</strong></div>
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-3">Judul</dt>
            <dd class="col-sm-9"><?= e($doc['Judul_Dokumen']) ?></dd>

            <dt class="col-sm-3">Nomor Surat</dt>
            <dd class="col-sm-9"><?= e($doc['Nomor_Surat'] ?? '-') ?></dd>

            <dt class="col-sm-3">Jenis Dokumen</dt>
            <dd class="col-sm-9"><?= e($doc['Nama_Jenis']) ?></dd>

            <dt class="col-sm-3">Kegiatan</dt>
            <dd class="col-sm-9">
                <?= e($doc['Nama_Kegiatan']) ?><br>
                <span class="text-muted small">
                    <?= e(tgl_indo($doc['Tanggal_Kegiatan'])) ?> &middot; <?= e($doc['Lokasi_Kegiatan']) ?>
                </span>
            </dd>

            <dt class="col-sm-3">Divisi</dt>
            <dd class="col-sm-9"><?= e($doc['Nama_Divisi']) ?></dd>

            <dt class="col-sm-3">Status</dt>
            <dd class="col-sm-9"><?= status_badge($doc['Status_Dokumen']) ?></dd>

            <dt class="col-sm-3">Tautan Google Drive</dt>
            <dd class="col-sm-9">
                <a href="<?= e($doc['Tautan_GDrive']) ?>" target="_blank" rel="noopener noreferrer"><?= e($doc['Tautan_GDrive']) ?></a>
            </dd>

            <dt class="col-sm-3">Pembuat</dt>
            <dd class="col-sm-9"><?= e($doc['Pembuat']) ?> (<?= e($doc['Jabatan_Pembuat']) ?>)</dd>
        </dl>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header"><strong>Riwayat Perubahan</strong></div>
    <div class="card-body">
        <?php if (!$riwayat): ?>
            <p class="text-muted mb-0">Belum ada riwayat.</p>
        <?php endif; ?>
        <?php foreach ($riwayat as $r): ?>
            <div class="border-start border-primary border-3 ps-3 mb-3">
                <div class="fw-semibold">&#9679; <?= e($r['Tracker_Kegiatan']) ?></div>
                <div class="text-muted small">
                    oleh <?= e($r['Pengurus']) ?> (<?= e($r['Jabatan']) ?>) &middot; <?= e(tgl_indo($r['Waktu_Update_Tracker'], true)) ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
