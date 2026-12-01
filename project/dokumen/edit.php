<?php
require __DIR__ . '/../config/db.php';

$id = (int)($_GET['id'] ?? 0);

// Ambil data lama
$old = fetch_all_prepared(
    $conn,
    'SELECT Judul_Dokumen, Nomor_Surat, Tautan_GDrive, Status_Dokumen,
            ID_Kegiatan, ID_Divisi, ID_Jenis_Dokumen, ID_Pembuat
     FROM DOKUMEN WHERE ID_Dokumen = ?',
    'i',
    [$id]
);
if (!$old) {
    set_flash('danger', 'Dokumen tidak ditemukan.');
    header('Location: index.php');
    exit;
}
$old = $old[0];

$ref = load_ref($conn);
$errors = [];
$data = [
    'judul'    => $old['Judul_Dokumen'],
    'nomor'    => $old['Nomor_Surat'] ?? '',
    'tautan'   => $old['Tautan_GDrive'],
    'status'   => $old['Status_Dokumen'],
    'divisi'   => $old['ID_Divisi'],
    'kegiatan' => $old['ID_Kegiatan'],
    'jenis'    => $old['ID_Jenis_Dokumen'],
    'pembuat'  => $old['ID_Pembuat'],
    'editor'   => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$data, $errors] = validate_dokumen($_POST, $ref, true);

    if (!$errors) {
        try {
            $conn->begin_transaction();

            // 1. UPDATE DOKUMEN
            $nomor = ($data['nomor'] === '') ? null : $data['nomor'];
            $stmt = $conn->prepare(
                'UPDATE DOKUMEN
                 SET Judul_Dokumen = ?, Nomor_Surat = ?, Tautan_GDrive = ?, Status_Dokumen = ?,
                     ID_Kegiatan = ?, ID_Divisi = ?, ID_Jenis_Dokumen = ?, ID_Pembuat = ?
                 WHERE ID_Dokumen = ?'
            );
            $stmt->bind_param(
                'ssssiiiii',
                $data['judul'], $nomor, $data['tautan'], $data['status'],
                $data['kegiatan'], $data['divisi'], $data['jenis'], $data['pembuat'], $id
            );
            $stmt->execute();
            $stmt->close();

            // 2. Pesan auto-log dinamis
            $namaEditor = nama_pengurus($ref, $data['editor']);
            if ($data['status'] !== $old['Status_Dokumen']) {
                $pesan = 'Status diubah dari ' . $old['Status_Dokumen'] . ' ke ' . $data['status'] . ' oleh ' . $namaEditor;
            } else {
                $pesan = 'Dokumen diperbarui oleh ' . $namaEditor;
            }

            // 3. INSERT RIWAYAT_KEGIATAN
            $log = $conn->prepare(
                'INSERT INTO RIWAYAT_KEGIATAN (Tracker_Kegiatan, ID_Dokumen, ID_Pengurus) VALUES (?, ?, ?)'
            );
            $log->bind_param('sii', $pesan, $id, $data['editor']);
            $log->execute();
            $log->close();

            $conn->commit();

            set_flash('success', 'Dokumen "' . $data['judul'] . '" berhasil diperbarui.');
            header('Location: index.php');
            exit;
        } catch (mysqli_sql_exception $ex) {
            $conn->rollback();
            $errors[] = 'Gagal memperbarui dokumen: terjadi kesalahan pada database.';
        }
    }
}

$base = '../';
$pageTitle = 'Edit Dokumen';
$active = 'dokumen';
require __DIR__ . '/../layout/header.php';
?>

<h1 class="h3 mb-3">Edit Dokumen</h1>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <strong>Periksa kembali isian Anda:</strong>
        <ul class="mb-0">
            <?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" action="edit.php?id=<?= (int)$id ?>" class="card card-body shadow-sm" novalidate>
    <div class="row g-3">
        <div class="col-md-8">
            <label for="judul" class="form-label">Judul Dokumen <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="judul" name="judul" maxlength="150" required
                   value="<?= e($data['judul']) ?>">
        </div>
        <div class="col-md-4">
            <label for="nomor" class="form-label">Nomor Surat</label>
            <input type="text" class="form-control" id="nomor" name="nomor" maxlength="50"
                   value="<?= e($data['nomor']) ?>">
        </div>
        <div class="col-12">
            <label for="tautan" class="form-label">Tautan Google Drive <span class="text-danger">*</span></label>
            <input type="url" class="form-control" id="tautan" name="tautan" maxlength="500" required
                   value="<?= e($data['tautan']) ?>">
        </div>
        <div class="col-md-4">
            <label for="status" class="form-label">Status Dokumen <span class="text-danger">*</span></label>
            <select class="form-select" id="status" name="status" required>
                <option value="">-- Pilih status --</option>
                <?php foreach (STATUS_OPTIONS as $s): ?>
                    <option value="<?= e($s) ?>"<?= $data['status'] === $s ? ' selected' : '' ?>><?= e($s) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label for="divisi" class="form-label">Divisi <span class="text-danger">*</span></label>
            <select class="form-select" id="divisi" name="divisi" required>
                <option value="">-- Pilih divisi --</option>
                <?= render_options($ref['divisi'], 'ID_Divisi', fn($r) => $r['Nama_Divisi'], $data['divisi']) ?>
            </select>
        </div>
        <div class="col-md-4">
            <label for="kegiatan" class="form-label">Kegiatan <span class="text-danger">*</span></label>
            <select class="form-select" id="kegiatan" name="kegiatan" required>
                <option value="">-- Pilih kegiatan --</option>
                <?= render_options($ref['kegiatan'], 'ID_Kegiatan', fn($r) => $r['Nama_Kegiatan'], $data['kegiatan']) ?>
            </select>
        </div>
        <div class="col-md-4">
            <label for="jenis" class="form-label">Jenis Dokumen <span class="text-danger">*</span></label>
            <select class="form-select" id="jenis" name="jenis" required>
                <option value="">-- Pilih jenis --</option>
                <?= render_options($ref['jenis'], 'ID_Jenis_Dokumen', fn($r) => $r['Nama_Jenis'], $data['jenis']) ?>
            </select>
        </div>
        <div class="col-md-4">
            <label for="pembuat" class="form-label">Pembuat <span class="text-danger">*</span></label>
            <select class="form-select" id="pembuat" name="pembuat" required>
                <option value="">-- Pilih pembuat --</option>
                <?= render_options($ref['pengurus'], 'ID_Pengurus',
                    fn($r) => $r['Nama_Lengkap'] . ' (' . $r['Jabatan'] . ' - ' . $r['Nama_Divisi'] . ')', $data['pembuat']) ?>
            </select>
        </div>
        <div class="col-md-4">
            <label for="editor" class="form-label">Diubah oleh <span class="text-danger">*</span></label>
            <select class="form-select" id="editor" name="editor" required>
                <option value="">-- Pilih pengurus --</option>
                <?= render_options($ref['pengurus'], 'ID_Pengurus',
                    fn($r) => $r['Nama_Lengkap'] . ' (' . $r['Jabatan'] . ' - ' . $r['Nama_Divisi'] . ')', $data['editor']) ?>
            </select>
        </div>
    </div>
    <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        <a href="index.php" class="btn btn-outline-secondary">Batal</a>
    </div>
</form>

<?php require __DIR__ . '/../layout/footer.php'; ?>
