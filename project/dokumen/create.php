<?php
require __DIR__ . '/../config/db.php';

$ref = load_ref($conn);
$errors = [];
$data = [
    'judul' => '', 'nomor' => '', 'tautan' => '', 'status' => '',
    'divisi' => '', 'kegiatan' => '', 'jenis' => '', 'pembuat' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$data, $errors] = validate_dokumen($_POST, $ref, false);

    if (!$errors) {
        try {
            $conn->begin_transaction();

            // 1. INSERT DOKUMEN
            $nomor = ($data['nomor'] === '') ? null : $data['nomor'];
            $stmt = $conn->prepare(
                'INSERT INTO DOKUMEN (Judul_Dokumen, Nomor_Surat, Tautan_GDrive, Status_Dokumen,
                                      ID_Kegiatan, ID_Divisi, ID_Jenis_Dokumen, ID_Pembuat)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->bind_param(
                'ssssiiii',
                $data['judul'], $nomor, $data['tautan'], $data['status'],
                $data['kegiatan'], $data['divisi'], $data['jenis'], $data['pembuat']
            );
            $stmt->execute();

            // 2. Ambil ID dokumen baru
            $newId = (int)$conn->insert_id;
            $stmt->close();

            // 3. Auto-log ke RIWAYAT_KEGIATAN
            $pesan = 'Dokumen dibuat oleh ' . nama_pengurus($ref, $data['pembuat']);
            $log = $conn->prepare(
                'INSERT INTO RIWAYAT_KEGIATAN (Tracker_Kegiatan, ID_Dokumen, ID_Pengurus) VALUES (?, ?, ?)'
            );
            $log->bind_param('sii', $pesan, $newId, $data['pembuat']);
            $log->execute();
            $log->close();

            $conn->commit();

            // 4. Flash + redirect
            set_flash('success', 'Dokumen "' . $data['judul'] . '" berhasil ditambahkan.');
            header('Location: index.php');
            exit;
        } catch (mysqli_sql_exception $ex) {
            $conn->rollback();
            $errors[] = 'Gagal menyimpan dokumen: terjadi kesalahan pada database.';
        }
    }
}

$base = '../';
$pageTitle = 'Tambah Dokumen';
$active = 'dokumen';
require __DIR__ . '/../layout/header.php';
?>

<h1 class="h3 mb-3">Tambah Dokumen</h1>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <strong>Periksa kembali isian Anda:</strong>
        <ul class="mb-0">
            <?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" action="create.php" class="card card-body shadow-sm" novalidate>
    <div class="row g-3">
        <div class="col-md-8">
            <label for="judul" class="form-label">Judul Dokumen <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="judul" name="judul" maxlength="150" required
                   value="<?= e($data['judul']) ?>">
        </div>
        <div class="col-md-4">
            <label for="nomor" class="form-label">Nomor Surat</label>
            <input type="text" class="form-control" id="nomor" name="nomor" maxlength="50"
                   placeholder="001/UND/BIRENA/2026" value="<?= e($data['nomor']) ?>">
        </div>
        <div class="col-12">
            <label for="tautan" class="form-label">Tautan Google Drive <span class="text-danger">*</span></label>
            <input type="url" class="form-control" id="tautan" name="tautan" maxlength="500" required
                   placeholder="https://drive.google.com/file/d/..." value="<?= e($data['tautan']) ?>">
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
        <div class="col-md-6">
            <label for="jenis" class="form-label">Jenis Dokumen <span class="text-danger">*</span></label>
            <select class="form-select" id="jenis" name="jenis" required>
                <option value="">-- Pilih jenis --</option>
                <?= render_options($ref['jenis'], 'ID_Jenis_Dokumen', fn($r) => $r['Nama_Jenis'], $data['jenis']) ?>
            </select>
        </div>
        <div class="col-md-6">
            <label for="pembuat" class="form-label">Pembuat <span class="text-danger">*</span></label>
            <select class="form-select" id="pembuat" name="pembuat" required>
                <option value="">-- Pilih pembuat --</option>
                <?= render_options($ref['pengurus'], 'ID_Pengurus',
                    fn($r) => $r['Nama_Lengkap'] . ' (' . $r['Jabatan'] . ' - ' . $r['Nama_Divisi'] . ')', $data['pembuat']) ?>
            </select>
        </div>
    </div>
    <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary">Simpan</button>
        <a href="index.php" class="btn btn-outline-secondary">Batal</a>
    </div>
</form>

<?php require __DIR__ . '/../layout/footer.php'; ?>
