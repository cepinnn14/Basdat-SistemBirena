# Sistem Birena IPB

Aplikasi web CRUD untuk mengelola administrasi dokumen kegiatan **UKM Birena IPB**, dibangun dengan PHP native, MySQL, dan Bootstrap 5.

Proyek kelompok mata kuliah **Basis Data (KOM120F)**, mencakup perancangan konseptual, logis, fisik, dan implementasi aplikasi web (Fase 1–4).

## Anggota Kelompok
1. Refana Dwi Maulani M0401251023 
2. Muhammad Raihan Ramadhan M0401251048 
3. Amalia Habibatul Hasanah M0401251095

Paralel praktikum: P6

## Proses Bisnis Utama

Pengelolaan administrasi dokumen kegiatan: pencatatan dokumen (undangan, proposal, LPJ, notulensi, surat peminjaman tempat), pemantauan status dokumen, dan pelacakan riwayat perubahan oleh pengurus.

## Fitur

| Operasi | Halaman | Keterangan |
|---|---|---|
| Create | `dokumen/create.php` | Tambah dokumen dengan validasi. Riwayat tercatat otomatis |
| Read | `index.php`, `dokumen/index.php`, `dokumen/detail.php`, `pengurus/index.php` | Dashboard, daftar dokumen dengan filter status dan divisi, detail dengan timeline riwayat, daftar pengurus |
| Update | `dokumen/edit.php` | Ubah dokumen. Perubahan status tercatat otomatis |
| Delete | `dokumen/delete.php` | Hapus dengan konfirmasi, hanya lewat POST. Data terkait ikut terhapus (CASCADE) |

## Teknologi

- PHP native (MySQLi, prepared statement)
- MySQL (XAMPP), InnoDB, utf8mb4
- Bootstrap 5
- DBeaver dan phpMyAdmin untuk pengelolaan database

## Database

Database `SistemBirena` terdiri dari **9 tabel**: `DIVISI`, `PENGURUS`, `KEGIATAN`, `KEGIATAN_DIVISI`, `JENIS_DOKUMEN`, `DOKUMEN`, `RIWAYAT_KEGIATAN`, `ALUR_PERSETUJUAN`, `NOTIFIKASI`.

Rancangan awal berisi 18 tabel (termasuk subclass per divisi dan jabatan). Pada tahap implementasi, subclass tersebut dilebur menjadi satu tabel `PENGURUS` dengan kolom pembeda `Jabatan`, dan `HAK_AKSES` dilebur ke `DIVISI`. ERD sebelum dan sesudah revisi ada di laporan.


## Cara Menjalankan

1. Install **XAMPP**, lalu Start **Apache** dan **MySQL** di XAMPP Control Panel.
2. Buka `http://localhost/phpmyadmin`, pilih tab **Import**, lalu import `database/SistemBirena_Final.sql`. Database beserta data contoh akan terbentuk.
3. Salin folder `project` ke `C:\xampp\htdocs\`.
4. Cek `project/config/db.php`: host `localhost`, user `root`, password kosong, database `SistemBirena`. Sesuaikan jika berbeda.
5. Buka `http://localhost/project/` di browser.

Jika muncul "Koneksi database gagal", pastikan MySQL sudah Start dan file `.sql` sudah diimpor.


