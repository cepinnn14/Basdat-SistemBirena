CREATE DATABASE IF NOT EXISTS SistemBirena CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE SistemBirena;


CREATE TABLE DIVISI (
    ID_Divisi     INT         NOT NULL AUTO_INCREMENT,
    Nama_Divisi   VARCHAR(50) NOT NULL,
    Bisa_Baca     BOOLEAN     NOT NULL DEFAULT TRUE,
    Bisa_Komentar BOOLEAN     NOT NULL DEFAULT TRUE,
    Bisa_Edit     BOOLEAN     NOT NULL DEFAULT FALSE,
    CONSTRAINT pk_divisi PRIMARY KEY (ID_Divisi),
    CONSTRAINT uq_divisi_nama UNIQUE (Nama_Divisi)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE PENGURUS (
    ID_Pengurus     INT          NOT NULL AUTO_INCREMENT,
    Nama_Lengkap    VARCHAR(100) NOT NULL,
    Email           VARCHAR(100) NOT NULL,
    Jabatan         VARCHAR(30)  NOT NULL,
    Periode_Jabatan VARCHAR(20)  NOT NULL,
    Tugas           TEXT         NOT NULL,
    ID_Divisi       INT          NOT NULL,
    CONSTRAINT pk_pengurus PRIMARY KEY (ID_Pengurus),
    CONSTRAINT uq_pengurus_email UNIQUE (Email),
    CONSTRAINT ck_pengurus_jabatan CHECK (Jabatan IN ('Ketua Umum', 'Wakil Ketua Umum', 'Sekretaris Umum', 'Bendahara Umum',
                                                   'Ketua Divisi', 'Sekben', 'Anggota')),
    CONSTRAINT fk_pengurus_divisi FOREIGN KEY (ID_Divisi)
        REFERENCES DIVISI (ID_Divisi) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE KEGIATAN (
    ID_Kegiatan      INT          NOT NULL AUTO_INCREMENT,
    Nama_Kegiatan    VARCHAR(100) NOT NULL,
    Tanggal_Kegiatan DATE         NOT NULL,
    Lokasi_Kegiatan  VARCHAR(150) NOT NULL,
    CONSTRAINT pk_kegiatan PRIMARY KEY (ID_Kegiatan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE KEGIATAN_DIVISI (
    ID_Kegiatan INT NOT NULL,
    ID_Divisi   INT NOT NULL,
    CONSTRAINT pk_kegiatan_divisi PRIMARY KEY (ID_Kegiatan, ID_Divisi),
    CONSTRAINT fk_kd_kegiatan FOREIGN KEY (ID_Kegiatan)
        REFERENCES KEGIATAN (ID_Kegiatan) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_kd_divisi FOREIGN KEY (ID_Divisi)
        REFERENCES DIVISI (ID_Divisi) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE JENIS_DOKUMEN (
    ID_Jenis_Dokumen INT         NOT NULL AUTO_INCREMENT,
    Nama_Jenis       VARCHAR(50) NOT NULL,
    CONSTRAINT pk_jenis_dokumen PRIMARY KEY (ID_Jenis_Dokumen),
    CONSTRAINT uq_jenis_nama UNIQUE (Nama_Jenis)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE DOKUMEN (
    ID_Dokumen       INT          NOT NULL AUTO_INCREMENT,
    Judul_Dokumen    VARCHAR(150) NOT NULL,
    Nomor_Surat      VARCHAR(50)  NULL,
    Tautan_GDrive    VARCHAR(500) NOT NULL,
    Status_Dokumen   VARCHAR(30)  NOT NULL,
    ID_Kegiatan      INT          NOT NULL,
    ID_Divisi        INT          NOT NULL,
    ID_Jenis_Dokumen INT          NOT NULL,
    ID_Pembuat       INT          NOT NULL,
    CONSTRAINT pk_dokumen PRIMARY KEY (ID_Dokumen),
    CONSTRAINT ck_dokumen_status CHECK (Status_Dokumen IN ('Perlu dibuat', 'Sedang diproses', 'Telah diperiksa', 'Diarsipkan')),
    CONSTRAINT fk_dokumen_kegiatan FOREIGN KEY (ID_Kegiatan)
        REFERENCES KEGIATAN (ID_Kegiatan),
    CONSTRAINT fk_dokumen_divisi FOREIGN KEY (ID_Divisi)
        REFERENCES DIVISI (ID_Divisi),
    CONSTRAINT fk_dokumen_jenis FOREIGN KEY (ID_Jenis_Dokumen)
        REFERENCES JENIS_DOKUMEN (ID_Jenis_Dokumen),
    CONSTRAINT fk_dokumen_pembuat FOREIGN KEY (ID_Pembuat)
        REFERENCES PENGURUS (ID_Pengurus)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE RIWAYAT_KEGIATAN (
    ID_Riwayat_Kegiatan  INT          NOT NULL AUTO_INCREMENT,
    Tracker_Kegiatan     VARCHAR(150) NOT NULL,
    Waktu_Update_Tracker TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ID_Dokumen           INT          NOT NULL,
    ID_Pengurus          INT          NOT NULL,
    CONSTRAINT pk_riwayat PRIMARY KEY (ID_Riwayat_Kegiatan),
    CONSTRAINT fk_riwayat_dokumen FOREIGN KEY (ID_Dokumen)
        REFERENCES DOKUMEN (ID_Dokumen) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_riwayat_pengurus FOREIGN KEY (ID_Pengurus)
        REFERENCES PENGURUS (ID_Pengurus)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE ALUR_PERSETUJUAN (
    ID_Persetujuan     INT         NOT NULL AUTO_INCREMENT,
    Status_Persetujuan VARCHAR(30) NOT NULL,
    Catatan_Revisi     TEXT        NULL,
    Urutan_Revisi      INT         NOT NULL,
    ID_Dokumen         INT         NOT NULL,
    ID_Pengaju         INT         NOT NULL,
    ID_Penyetuju       INT         NOT NULL,
    CONSTRAINT pk_persetujuan PRIMARY KEY (ID_Persetujuan),
    CONSTRAINT ck_urutan_revisi CHECK (Urutan_Revisi >= 1),
    CONSTRAINT fk_persetujuan_dokumen FOREIGN KEY (ID_Dokumen)
        REFERENCES DOKUMEN (ID_Dokumen) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_persetujuan_pengaju FOREIGN KEY (ID_Pengaju)
        REFERENCES PENGURUS (ID_Pengurus),
    CONSTRAINT fk_persetujuan_penyetuju FOREIGN KEY (ID_Penyetuju)
        REFERENCES PENGURUS (ID_Pengurus)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE NOTIFIKASI (
    ID_Notifikasi INT       NOT NULL AUTO_INCREMENT,
    Pesan         TEXT      NOT NULL,
    Status_Baca   BOOLEAN   NOT NULL DEFAULT FALSE,
    Waktu_Kirim   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ID_Pengurus   INT       NOT NULL,
    ID_Dokumen    INT       NULL,
    CONSTRAINT pk_notifikasi PRIMARY KEY (ID_Notifikasi),
    CONSTRAINT fk_notif_pengurus FOREIGN KEY (ID_Pengurus)
        REFERENCES PENGURUS (ID_Pengurus),
    CONSTRAINT fk_notif_dokumen FOREIGN KEY (ID_Dokumen)
        REFERENCES DOKUMEN (ID_Dokumen) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE INDEX idx_dokumen_divisi   ON DOKUMEN (ID_Divisi);
CREATE INDEX idx_dokumen_kegiatan ON DOKUMEN (ID_Kegiatan);
CREATE INDEX idx_riwayat_dokumen  ON RIWAYAT_KEGIATAN (ID_Dokumen);


INSERT INTO DIVISI (ID_Divisi, Nama_Divisi, Bisa_Baca, Bisa_Komentar, Bisa_Edit) VALUES
(1, 'BPH',    1, 1, 1),
(2, 'FP',     1, 1, 0),
(3, 'MDD',    1, 1, 0),
(4, 'KKA',    1, 1, 0),
(5, 'RELASI', 1, 1, 0),
(6, 'KAREEM', 1, 1, 0),
(7, 'PSDM',   1, 1, 0);


INSERT INTO PENGURUS (ID_Pengurus, Nama_Lengkap, Email, Jabatan, Periode_Jabatan, Tugas, ID_Divisi) VALUES
(1,  'Ahmad Fauzi Ramadhan', 'ahmad.fauzi@birena.ipb.ac.id',     'Ketua Umum',   '2025/2026', 'Memimpin dan mengoordinasikan seluruh kegiatan organisasi', 1),
(2,  'Siti Nurhaliza',       'siti.nurhaliza@birena.ipb.ac.id',  'Sekretaris Umum','2025/2026', 'Mengelola administrasi, surat-menyurat, dan arsip organisasi', 1),
(3,  'Budi Santoso',         'budi.santoso@birena.ipb.ac.id',    'Ketua Divisi', '2025/2026', 'Memimpin perencanaan dan pengelolaan dana usaha', 2),
(4,  'Dewi Lestari',         'dewi.lestari@birena.ipb.ac.id',    'Ketua Divisi', '2025/2026', 'Memimpin pengelolaan media dan publikasi kegiatan', 3),
(5,  'Rizky Pratama',        'rizky.pratama@birena.ipb.ac.id',   'Ketua Divisi', '2025/2026', 'Memimpin penyusunan kajian dan konsep kegiatan', 4),
(6,  'Nadia Putri Utami',    'nadia.putri@birena.ipb.ac.id',     'Ketua Divisi', '2025/2026', 'Menjalin hubungan dengan mitra dan pihak eksternal', 5),
(7,  'Fajar Nugroho',        'fajar.nugroho@birena.ipb.ac.id',   'Ketua Divisi', '2025/2026', 'Memimpin pengelolaan kewirausahaan dan pendanaan mandiri', 6),
(8,  'Anisa Rahmawati',      'anisa.rahmawati@birena.ipb.ac.id', 'Ketua Divisi', '2025/2026', 'Memimpin pengembangan dan pembinaan anggota', 7),
(9,  'Indah Permatasari',    'indah.permatasari@birena.ipb.ac.id','Sekben',      '2025/2026', 'Mencatat pemasukan dan pengeluaran dana usaha serta menyusun laporan keuangan', 2),
(10, 'Muhammad Iqbal',       'muhammad.iqbal@birena.ipb.ac.id',  'Sekben',       '2025/2026', 'Mengelola surat undangan dan arsip dokumen media', 3),
(11, 'Putri Maharani',       'putri.maharani@birena.ipb.ac.id',  'Sekben',       '2025/2026', 'Menyusun proposal kegiatan dan notulensi rapat', 4),
(12, 'Dimas Aditya',         'dimas.aditya@birena.ipb.ac.id',    'Sekben',       '2025/2026', 'Mengelola surat kerja sama dan korespondensi mitra', 5),
(13, 'Laila Fitriani',       'laila.fitriani@birena.ipb.ac.id',  'Sekben',       '2025/2026', 'Mengarsipkan dokumen usaha dan laporan penjualan', 6),
(14, 'Yoga Prasetyo',        'yoga.prasetyo@birena.ipb.ac.id',   'Sekben',       '2025/2026', 'Mengelola surat peminjaman tempat dan data anggota', 7),
(15, 'Rina Kusumawati',      'rina.kusumawati@birena.ipb.ac.id', 'Anggota',      '2025/2026', 'Membantu pembuatan konten dan publikasi kegiatan', 3);


INSERT INTO KEGIATAN (ID_Kegiatan, Nama_Kegiatan, Tanggal_Kegiatan, Lokasi_Kegiatan) VALUES
(1, 'Rapat Kerja Tahunan',          '2026-01-15', 'Gedung CCR IPB Dramaga'),
(2, 'Pelatihan Dasar Anggota Baru', '2026-02-20', 'Aula Faperta IPB'),
(3, 'Bakti Sosial Desa Binaan',     '2026-03-28', 'Desa Cibanteng, Bogor'),
(4, 'Seminar Nasional Kewirausahaan','2026-05-10', 'Graha Widya Wisuda IPB'),
(5, 'Malam Keakraban Anggota',      '2026-06-14', 'Villa Puncak, Cisarua');


INSERT INTO KEGIATAN_DIVISI (ID_Kegiatan, ID_Divisi) VALUES
(1, 1), (2, 7), (3, 5), (4, 4), (5, 3);


INSERT INTO JENIS_DOKUMEN (ID_Jenis_Dokumen, Nama_Jenis) VALUES
(1, 'Surat Undangan'),
(2, 'Proposal Kegiatan'),
(3, 'Laporan Pertanggungjawaban'),
(4, 'Notulensi Rapat'),
(5, 'Surat Peminjaman Tempat');


INSERT INTO DOKUMEN (ID_Dokumen, Judul_Dokumen, Nomor_Surat, Tautan_GDrive, Status_Dokumen, ID_Kegiatan, ID_Divisi, ID_Jenis_Dokumen, ID_Pembuat) VALUES
(1,  'Undangan Rapat Kerja Tahunan',             '001/UND/BIRENA/2026',  'https://drive.google.com/file/d/contoh-001/view', 'Diarsipkan',      1, 1, 1, 15),
(2,  'Proposal Rapat Kerja Tahunan',             '002/PROP/BIRENA/2026', 'https://drive.google.com/file/d/contoh-002/view', 'Diarsipkan',      1, 1, 2, 2),
(3,  'Proposal Pelatihan Dasar Anggota Baru',    '003/PROP/BIRENA/2026', 'https://drive.google.com/file/d/contoh-003/view', 'Telah diperiksa', 2, 7, 2, 14),
(4,  'Undangan Pelatihan Dasar Anggota Baru',    '004/UND/BIRENA/2026',  'https://drive.google.com/file/d/contoh-004/view', 'Diarsipkan',      2, 7, 1, 14),
(5,  'Surat Peminjaman Aula Faperta',            '005/PINJ/BIRENA/2026', 'https://drive.google.com/file/d/contoh-005/view', 'Telah diperiksa', 2, 7, 5, 15),
(6,  'Proposal Bakti Sosial Desa Binaan',        '006/PROP/BIRENA/2026', 'https://drive.google.com/file/d/contoh-006/view', 'Sedang diproses', 3, 5, 2, 12),
(7,  'Notulensi Persiapan Seminar',              '007/NOTL/BIRENA/2026', 'https://drive.google.com/file/d/contoh-007/view', 'Sedang diproses', 4, 4, 4, 11),
(8,  'Surat Peminjaman Graha Widya Wisuda',      '008/PINJ/BIRENA/2026', 'https://drive.google.com/file/d/contoh-008/view', 'Sedang diproses', 4, 4, 5, 11),
(9,  'LPJ Bakti Sosial',                         '009/LPJ/BIRENA/2026',  'https://drive.google.com/file/d/contoh-009/view', 'Perlu dibuat',    3, 5, 3, 12),
(10, 'Proposal Malam Keakraban Anggota',         '010/PROP/BIRENA/2026', 'https://drive.google.com/file/d/contoh-010/view', 'Perlu dibuat',    5, 3, 2, 10);


INSERT INTO RIWAYAT_KEGIATAN (Tracker_Kegiatan, Waktu_Update_Tracker, ID_Dokumen, ID_Pengurus) VALUES
('Dokumen dibuat oleh Rina Kusumawati',                               '2026-01-05 09:15:00', 1, 15),
('Status diubah menjadi Diarsipkan oleh Ahmad Fauzi Ramadhan',        '2026-01-16 14:30:00', 1, 1),
('Dokumen dibuat oleh Siti Nurhaliza',                                '2026-01-03 10:05:00', 2, 2),
('Status diubah menjadi Diarsipkan oleh Ahmad Fauzi Ramadhan',        '2026-01-22 13:45:00', 2, 1),
('Dokumen dibuat oleh Yoga Prasetyo',                                 '2026-01-25 10:00:00', 3, 14),
('Status diubah menjadi Telah diperiksa oleh Anisa Rahmawati',        '2026-02-03 11:20:00', 3, 8),
('Dokumen dibuat oleh Yoga Prasetyo',                                 '2026-01-28 08:40:00', 4, 14),
('Status diubah menjadi Diarsipkan oleh Anisa Rahmawati',             '2026-02-22 15:10:00', 4, 8),
('Dokumen dibuat oleh Rina Kusumawati',                               '2026-02-05 09:30:00', 5, 15),
('Status diubah menjadi Telah diperiksa oleh Ahmad Fauzi Ramadhan',   '2026-02-12 16:00:00', 5, 1),
('Dokumen dibuat oleh Dimas Aditya',                                  '2026-02-18 13:20:00', 6, 12),
('Status diubah menjadi Sedang diproses oleh Nadia Putri Utami',      '2026-02-25 10:35:00', 6, 6),
('Dokumen dibuat oleh Putri Maharani',                                '2026-03-10 09:50:00', 7, 11),
('Status diubah menjadi Sedang diproses oleh Rizky Pratama',          '2026-03-15 14:15:00', 7, 5),
('Dokumen dibuat oleh Putri Maharani',                                '2026-03-18 11:00:00', 8, 11),
('Status diubah menjadi Sedang diproses oleh Rizky Pratama',          '2026-03-25 15:40:00', 8, 5),
('Dokumen dibuat oleh Dimas Aditya',                                  '2026-04-02 10:25:00', 9, 12),
('Status diubah menjadi Perlu dibuat oleh Nadia Putri Utami',         '2026-04-05 13:05:00', 9, 6),
('Dokumen dibuat oleh Muhammad Iqbal',                                '2026-05-04 08:55:00', 10, 10),
('Status diubah menjadi Perlu dibuat oleh Dewi Lestari',              '2026-05-06 09:45:00', 10, 4);


INSERT INTO ALUR_PERSETUJUAN (Status_Persetujuan, Catatan_Revisi, Urutan_Revisi, ID_Dokumen, ID_Pengaju, ID_Penyetuju) VALUES
('Disetujui', NULL,                                                      1, 1, 9,  3),
('Revisi',    'Rincian anggaran konsumsi perlu disusun ulang',           2, 2, 9,  3),
('Revisi',    'Susunan panitia dan jadwal acara perlu disesuaikan',      3, 3, 14, 8),
('Disetujui', NULL,                                                      1, 4, 14, 8),
('Menunggu',  NULL,                                                      2, 5, 14, 8);


INSERT INTO NOTIFIKASI (Pesan, Status_Baca, Waktu_Kirim, ID_Pengurus, ID_Dokumen) VALUES
('Dokumen Proposal Pelatihan Dasar Anggota Baru menunggu persetujuan', 0, '2026-02-03 11:30:00', 8,  3),
('Revisi dokumen Proposal Rapat Kerja Tahunan selesai',                1, '2026-01-21 09:00:00', 3,  2),
('Dokumen Surat Peminjaman Aula Faperta menunggu persetujuan',         0, '2026-02-12 16:10:00', 8,  5),
('Dokumen Undangan Pelatihan Dasar Anggota Baru telah disetujui',      1, '2026-02-20 10:00:00', 14, 4),
('Dokumen Undangan Rapat Kerja Tahunan telah diarsipkan',              1, '2026-01-16 14:40:00', 15, 1);
