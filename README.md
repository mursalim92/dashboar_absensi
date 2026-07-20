# Dashboard Absensi Karyawan

Dashboard web **super lengkap** untuk database `db_absensi` (PHP + MySQL/MariaDB + Chart.js).
Tanpa framework, tanpa Composer — cukup PHP dan MySQL.

## Isi Database yang Dianalisis
| Tabel | Keterangan |
|-------|-----------|
| `karyawan` | Master karyawan (NIK, nama, jabatan, departemen, lokasi, dll) |
| `absensi` | Fakta absensi harian per karyawan |
| `kode_absen` | Kamus kode absen (shift, kategori, jam kerja, dll) |
| `import_log` | Riwayat impor file Excel |

## Cara Menjalankan

### 1. Pastikan database sudah diimpor
Database yang dipakai: **`u140685763_db_absensi`** (dump `u140685763_db_absensi.sql`).

> ⚠️ Dump ini diekspor dari **MariaDB 11.8** (Hostinger) memakai collation `utf8mb4_uca1400_ai_ci`.
> Jika server lokal Anda **MariaDB < 11.4** (mis. XAMPP 10.4), collation itu belum didukung — ganti dulu
> sebelum impor:
> ```bash
> # buat salinan kompatibel lalu impor
> sed 's/utf8mb4_uca1400_ai_ci/utf8mb4_general_ci/g' u140685763_db_absensi.sql > _import.sql
> mysql -u root -e "CREATE DATABASE IF NOT EXISTS u140685763_db_absensi CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;"
> mysql -u root u140685763_db_absensi < _import.sql
> ```
> Di hosting Hostinger (MariaDB 11.8) cukup impor langsung lewat phpMyAdmin.

### 2. Atur kredensial
`config.php` **otomatis memilih environment** (lokal vs Hostinger) berdasarkan nama host server:
- **Lokal** → pakai blok `local` (XAMPP: `root` tanpa password). Tidak perlu diubah.
- **Hostinger** → pakai blok `production`. Isi `user` & `pass` dari **hPanel → Databases → Management**
  (username biasanya berformat `u140685763_xxxxx`).

Memaksa environment manual: set env var `APP_ENV=local` atau `APP_ENV=production`.

**Deploy ke Hostinger:** upload isi folder `dashboard-absensi/` ke `public_html/` (atau subfolder),
impor `u140685763_db_absensi.sql` lewat phpMyAdmin Hostinger, lalu isi blok `production` di `config.php`.
Karena dashboard & DB di server yang sama, `host` cukup `localhost`.

**Konek remote dari PC Anda** (host pakai alamat dari "Remote MySQL"): whitelist dulu IP Anda di
**hPanel → Databases → Remote MySQL**, baru ganti `host` di blok `production`.

### 3. Jalankan
**Opsi A — PHP built-in server (paling cepat):**
```bash
cd dashboard-absensi
php -S 127.0.0.1:8123
```
Buka http://127.0.0.1:8123/index.php

**Opsi B — XAMPP/Apache:**
Letakkan folder `dashboard-absensi` di dalam `htdocs`, lalu buka
http://localhost/dashboard-absensi/index.php

## Fitur
- **10 KPI**: total karyawan, record, % kehadiran, hadir, mangkir, sakit, cuti, hari off, total jam lembur, rata-rata jam kerja.
- **16 chart** (Chart.js): komposisi kategori, distribusi shift, status keterlambatan, kehadiran per departemen & lokasi, komposisi kategori per departemen (stacked), absenteeism (mangkir/sakit), top 10 jabatan, jam lembur per departemen, top 10 karyawan lembur, distribusi jam kerja, tren kehadiran harian, tren mangkir/sakit/cuti, kehadiran per hari, **kehadiran per tanggal kalender** (kolom baru `tanggal_ke`), riwayat impor.
- **Filter global**: rentang tanggal, departemen, lokasi, shift — semua chart ikut ter-filter.
- **Tabel drill-down** dengan pencarian nama/NIK.
- **Cari Karyawan → Statistik Personal**: ketik nama/NIK, klik hasil, muncul modal berisi profil,
  10 KPI (kehadiran, mangkir, sakit, cuti, telat, total jam kerja, lembur, dll), donut komposisi
  kategori, tren jam kerja & lembur, dan riwayat absensi. Modal punya **filter rentang tanggal sendiri**.
- Chart tren otomatis terisi begitu data periode lain diimpor (skema sudah multi-periode).

## Sistem Login (2 Level)
- **Wajib login** untuk semua halaman & API (`index.php`, `api.php` dilindungi via `auth.php`).
- **2 role**:
  - `user` → hanya bisa melihat dashboard.
  - `supervisor` → dashboard + halaman **Kelola User** (`users.php`): tambah / edit / hapus / **lihat username & password**.
- **Akun awal** (dari `auth_schema.sql`):
  - Supervisor → `supervisor` / `super123`
  - User → `user` / `user123`
- Setup: jalankan `auth_schema.sql` sekali di database (membuat tabel `app_user`):
  ```bash
  mysql -u root u140685763_db_absensi < auth_schema.sql
  ```
- File terkait: `auth.php` (session & guard), `login.php`, `logout.php`, `users.php`.

> 🔐 **Catatan keamanan:** password disimpan **plaintext** agar Supervisor bisa melihatnya (sesuai
> kebutuhan). Ini menurunkan keamanan. Bila "melihat password" tidak wajib, sebaiknya beralih ke
> hash `password_hash()`/`password_verify()` — Supervisor tetap bisa *reset* password tapi tidak
> melihatnya. CSRF token sudah dipasang pada form Kelola User.

## Struktur File
```
dashboard-absensi/
├── config.php        # kredensial DB
├── db.php            # koneksi PDO
├── api.php           # endpoint JSON (semua query agregasi)
├── index.php         # tampilan dashboard
├── assets/
│   ├── style.css     # tema gelap
│   └── dashboard.js  # fetch data + render Chart.js
└── README.md
```

## Perubahan Database (dump terbaru)
- Sumber: **`u140685763_db_absensi`** (sebelumnya `db_absensi`).
- Kolom baru `absensi.tanggal_ke` (tinyint) = nomor tanggal kalender. Dipakai chart "Kehadiran per Tanggal Kalender".
- Collation berubah ke `utf8mb4_uca1400_ai_ci` (MariaDB 11.4+); lihat catatan impor di atas untuk server lama.
- `import_log` kini berisi 2 baris riwayat impor.
- Struktur `karyawan`, `kode_absen`, `import_log` tidak berubah → seluruh chart lama tetap kompatibel.

## Catatan
- Dump saat ini hanya berisi 1 periode (2026-05-11). Chart tren akan menampilkan garis penuh setelah data hari/bulan lain ditambahkan.
- "Hadir" dihitung dari kategori: `Masuk Kerja`, `Dinas`, `Libur Nasional - Masuk Kerja`.
