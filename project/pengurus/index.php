<?php
require __DIR__ . '/../config/db.php';

$divisiList = fetch_all_prepared($conn, 'SELECT ID_Divisi, Nama_Divisi FROM DIVISI ORDER BY ID_Divisi');
$validDivisi = array_map('intval', array_column($divisiList, 'ID_Divisi'));

$fDivisi = (isset($_GET['divisi']) && is_string($_GET['divisi'])) ? (int)$_GET['divisi'] : 0;
if (!in_array($fDivisi, $validDivisi, true)) {
    $fDivisi = 0;
}

$sql = 'SELECT p.Nama_Lengkap, p.Email, p.Jabatan, v.Nama_Divisi, p.Periode_Jabatan, p.Tugas
        FROM PENGURUS p
        JOIN DIVISI v ON p.ID_Divisi = v.ID_Divisi';
$types = '';
$params = [];
if ($fDivisi > 0) {
    $sql .= ' WHERE p.ID_Divisi = ?';
    $types = 'i';
    $params[] = $fDivisi;
}
$sql .= ' ORDER BY p.ID_Divisi, p.ID_Pengurus';
$rows = fetch_all_prepared($conn, $sql, $types, $params);

$base = '../';
$pageTitle = 'Daftar Pengurus';
$active = 'pengurus';
require __DIR__ . '/../layout/header.php';
?>

<h1 class="h3 mb-3">Daftar Pengurus</h1>

<form method="get" class="card card-body shadow-sm mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-5">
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
                <tr><th>Nama</th><th>Email</th><th>Jabatan</th><th>Divisi</th><th>Periode</th><th>Tugas</th></tr>
            </thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada pengurus.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $p): ?>
                <tr>
                    <td><?= e($p['Nama_Lengkap']) ?></td>
                    <td><?= e($p['Email']) ?></td>
                    <td><?= e($p['Jabatan']) ?></td>
                    <td><?= e($p['Nama_Divisi']) ?></td>
                    <td><?= e($p['Periode_Jabatan']) ?></td>
                    <td><?= e($p['Tugas']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<p class="text-muted small mt-2">Menampilkan <?= count($rows) ?> pengurus.</p>

<?php require __DIR__ . '/../layout/footer.php'; ?>
