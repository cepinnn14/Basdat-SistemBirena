<?php
require_once __DIR__ . '/config/db.php';
$base = '';
$page_title = 'Dashboard';
require __DIR__ . '/layout/header.php';
?>

<!-- Selamat Datang + karakter Birena -->
<div class="welcome-row">
    <div>
        <h2 style="font-size: 2.2rem; margin-bottom: 5px;">Selamat Datang</h2>
        <p style="color: var(--text-muted); margin-bottom: 0;">Sistem Manajemen Administrasi UKM Birena IPB</p>
    </div>
    <div class="welcome-char">
        <div class="speech-bubble">Halo! Yuk, kelola dokumen Birena hari ini!</div>
        <div class="birena-char char-hijab">
            <img src="<?= $base ?>assets/img/karakter-hijab-oranye.png" alt="Karakter Birena berhijab oranye">
        </div>
    </div>
</div>

<!-- Kartu Statistik -->
<div class="row g-3 mb-5">
    <div class="col-md-4">
        <div class="kpi-card">
            <div class="kpi-icon kpi-beige"><i class="bi bi-files"></i></div>
            <div>
                <div class="kpi-label">Total Dokumen</div>
                <div class="kpi-value">
                    <?php
                        $res = $conn->query("SELECT COUNT(*) FROM DOKUMEN");
                        echo $res ? $res->fetch_row()[0] : '0';
                    ?>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="kpi-card">
            <div class="kpi-icon kpi-blush"><i class="bi bi-archive"></i></div>
            <div>
                <div class="kpi-label">Belum Diarsipkan</div>
                <div class="kpi-value">
                    <?php
                        $res = $conn->query("SELECT COUNT(*) FROM DOKUMEN WHERE Status_Dokumen != 'Diarsipkan'");
                        echo $res ? $res->fetch_row()[0] : '0';
                    ?>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="kpi-card">
            <div class="kpi-icon kpi-sand"><i class="bi bi-people"></i></div>
            <div>
                <div class="kpi-label">Total Pengurus</div>
                <div class="kpi-value">
                    <?php
                        $res = $conn->query("SELECT COUNT(*) FROM PENGURUS");
                        echo $res ? $res->fetch_row()[0] : '0';
                    ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Tabel Dokumen Terbaru (Fokus Utama) -->
    <div class="col-md-8">
        <h3 style="font-size: 1.5rem; margin-bottom: 20px;">Dokumen Terbaru</h3>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Judul</th>
                        <th>Divisi</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $recent_res = $conn->query("
                        SELECT d.Judul_Dokumen, d.Status_Dokumen, v.Nama_Divisi 
                        FROM DOKUMEN d
                        JOIN DIVISI v ON d.ID_Divisi = v.ID_Divisi
                        ORDER BY d.ID_Dokumen DESC LIMIT 5
                    ");
                    $recent = $recent_res ? $recent_res->fetch_all(MYSQLI_ASSOC) : [];
                    
                    foreach ($recent as $d): 
                        $badge = 'bg-secondary';
                        if ($d['Status_Dokumen'] == 'Perlu dibuat') $badge = 'bg-danger';
                        if ($d['Status_Dokumen'] == 'Sedang diproses') $badge = 'bg-warning';
                        if ($d['Status_Dokumen'] == 'Telah diperiksa') $badge = 'bg-info';
                        if ($d['Status_Dokumen'] == 'Diarsipkan') $badge = 'bg-success';
                    ?>
                    <tr>
                        <td><strong><?= e($d['Judul_Dokumen']) ?></strong></td>
                        <td><?= e($d['Nama_Divisi']) ?></td>
                        <td><span class="badge <?= $badge ?>"><?= e($d['Status_Dokumen']) ?></span></td>
                    </tr>
                                        <?php endforeach; ?>
                    <?php if (!$recent): ?>
                    <tr>
                        <td colspan="3">
                            <div class="empty-state">
                                <div class="birena-char char-boy">
                                    <img src="<?= $base ?>assets/img/karakter-baju-biru.png" alt="Karakter Birena berbaju biru">
                                </div>
                                <p>Belum ada dokumen di sini. Yuk, tambahkan dokumen pertamamu!</p>
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="mt-4">
            <a href="dokumen/index.php" class="btn btn-primary">Buka Semua Dokumen</a>
        </div>
    </div>

    <!-- Panel Aktivitas (Kanan) -->
    <div class="col-md-4">
        <h3 style="font-size: 1.5rem; margin-bottom: 20px;">Aktivitas Terbaru</h3>
        <div class="card p-3">
            <?php
            $act_res = $conn->query("
                SELECT r.Tracker_Kegiatan, r.Waktu_Update_Tracker, p.Nama_Lengkap 
                FROM RIWAYAT_KEGIATAN r
                JOIN PENGURUS p ON r.ID_Pengurus = p.ID_Pengurus
                ORDER BY r.Waktu_Update_Tracker DESC LIMIT 4
            ");
            $act = $act_res ? $act_res->fetch_all(MYSQLI_ASSOC) : [];
            
            foreach ($act as $a): ?>
                <div class="mb-3 pb-3" style="border-bottom: 1px solid #f0e9df;">
                    <div style="font-size: 0.9rem; font-weight: 600; color: var(--dark-wine);"><?= e($a['Nama_Lengkap']) ?></div>
                    <div style="font-size: 0.85rem; color: var(--text-muted); margin-top: 4px;"><?= e($a['Tracker_Kegiatan']) ?></div>
                    <div style="font-size: 0.75rem; color: #a0a0a0; margin-top: 5px;"><?= date('d M Y, H:i', strtotime($a['Waktu_Update_Tracker'])) ?></div>
                </div>
            <?php endforeach; ?>
            <?php if(!$act): ?>
                <div class="text-muted text-center py-3">Belum ada aktivitas.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>