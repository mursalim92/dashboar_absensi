# MASTER PROMPT — Rekonstruksi Sistem Absensi PT Jhonlin Baratama
> Dokumen ini berisi prompt lengkap untuk merekonstruksi dua aplikasi yang saling terhubung dari nol.
> Simpan dokumen ini di tempat aman. Dengan prompt ini, Claude (atau AI lain) dapat membangun ulang sistem secara identik.

---

## KONTEKS SISTEM

Buat dua aplikasi terintegrasi untuk manajemen absensi karyawan PT Jhonlin Baratama:

1. **Aplikasi A — Loader App** (`Loader APP/aplikasi_absensi.py`): Aplikasi desktop Python (Tkinter) yang berjalan di komputer HRD. Fungsinya: download template Excel, validasi file, dan upload/import data absensi ke MySQL.

2. **Aplikasi B — Web Dashboard** (`dashboard-absensi/`): Dashboard web PHP + MySQL + Chart.js yang menampilkan analitik absensi dari data yang diimport oleh Aplikasi A.

Keduanya terhubung via database MySQL yang sama: **`u140685763_db_absensi`**.

---

## BAGIAN 1 — SKEMA DATABASE

### Database: `u140685763_db_absensi`

Dibuat di MySQL/MariaDB. Collation: `utf8mb4_general_ci` (untuk kompatibilitas lokal) atau `utf8mb4_uca1400_ai_ci` (Hostinger MariaDB 11.8+).

#### Tabel `karyawan` (master data karyawan — di database `u140685763_master`)
```sql
CREATE TABLE karyawan (
    nik          BIGINT PRIMARY KEY,
    nik_sap      INT,
    nama         VARCHAR(150),
    jabatan      VARCHAR(150),
    departemen   VARCHAR(100),
    sub_area     VARCHAR(100),
    lokasi       VARCHAR(100),
    su           VARCHAR(50),
    hr_site      VARCHAR(50),
    tmk          DATE NULL,               -- tanggal mulai kerja (untuk hitung cuti)
    tipe_karyawan ENUM('Lokal','Non-Lokal') DEFAULT NULL,
    sistem_cuti  ENUM('CT','FB') DEFAULT NULL,
    updated_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```
> **PENTING:** Tabel `karyawan` berada di database terpisah: `u140685763_master`. Dashboard terhubung ke dua database sekaligus — `u140685763_db_absensi` (data absensi) dan `u140685763_master` (master karyawan).

#### Tabel `kode_absen`
```sql
CREATE TABLE kode_absen (
    kode         VARCHAR(20) PRIMARY KEY,
    shift        VARCHAR(20),
    deskripsi    TEXT,
    kategori     VARCHAR(60),
    jam_kerja    TINYINT UNSIGNED NULL,
    keterlambatan VARCHAR(60) NULL,
    jam_lembur   TINYINT UNSIGNED NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

#### Tabel `absensi` (fakta harian)
```sql
CREATE TABLE absensi (
    id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nik           BIGINT NOT NULL,
    tanggal       DATE NOT NULL,
    hari          VARCHAR(10),
    tanggal_ke    TINYINT UNSIGNED NULL,   -- nomor tanggal kalender (1-31)
    bulan         TINYINT UNSIGNED,
    tahun         SMALLINT UNSIGNED,
    kode_absen    VARCHAR(20),
    shift         VARCHAR(20),
    deskripsi_absen TEXT,
    kategori_absen  VARCHAR(60),
    jam_kerja     TINYINT UNSIGNED NULL,
    keterlambatan VARCHAR(60) NULL,
    jam_lembur    DECIMAL(5,2) NULL,
    imported_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_nik_tanggal (nik, tanggal),
    INDEX idx_tanggal (tanggal),
    INDEX idx_nik (nik),
    INDEX idx_bulan_tahun (tahun, bulan),
    INDEX idx_kategori (kategori_absen)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

#### Tabel `import_log`
```sql
CREATE TABLE import_log (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    file_name    VARCHAR(255),
    periode_dari DATE,
    periode_sd   DATE,
    total_baris  INT,
    durasi_detik FLOAT,
    imported_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

#### Tabel `app_user` (login dashboard web)
```sql
CREATE TABLE app_user (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username   VARCHAR(50) NOT NULL,
    password   VARCHAR(255) NOT NULL,   -- PLAINTEXT (by design, agar supervisor bisa lihat)
    nama       VARCHAR(100) DEFAULT NULL,
    role       ENUM('user','supervisor') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Akun default
INSERT INTO app_user (username, password, nama, role) VALUES
('supervisor', 'super123', 'Supervisor Utama', 'supervisor'),
('user', 'user123', 'User Biasa', 'user');
```

---

## BAGIAN 2 — DEFINISI KODE ABSEN (120 KODE)

Berikut seluruh kode absen yang digunakan. Format: `(KODE, SHIFT, DESKRIPSI, JAM_KERJA, KETERLAMBATAN, JAM_LEMBUR)`. JAM_LEMBUR `None` = tidak ada lembur dihitung.

### Kelompok Shift Siang 12 Jam (06.00–18.00)
| Kode | Shift | Deskripsi | JK | Ket | JL |
|------|-------|-----------|-----|-----|-----|
| S | Siang | 12 Jam ONTIME | 12 | OnTime | None |
| S11 | Siang | 12 Jam TELAT<1 Jam | 11 | Telat < 1 Jam | None |
| S10 | Siang | 12 Jam TELAT<2 Jam | 10 | Telat < 2 Jam | None |
| S9 | Siang | 12 Jam TELAT<3 Jam | 9 | Telat < 3 Jam | None |
| S8 | Siang | 12 Jam TELAT>4 Jam/FINGERPRINT 1X | 8 | Telat > 4 Jam / Fingerprint 1x | None |
| ES | Siang | 12 Jam DAY 6 ONTIME | 12 | OnTime | 12 |
| ES11 | Siang | 12 Jam DAY 6 TELAT<1 Jam | 11 | Telat < 1 Jam | 11 |
| ES10 | Siang | 12 Jam DAY 6 TELAT<2 Jam | 10 | Telat < 2 Jam | 10 |
| ES9 | Siang | 12 Jam DAY 6 TELAT<3 Jam | 9 | Telat < 3 Jam | 9 |
| SPC | Siang | 12 Jam PULANG CEPAT <1 JAM | 11 | Pulang Cepat < 1 Jam | None |
| ESPC | Siang | 12 Jam DAY 6 PULANG CEPAT <1 JAM | 11 | Pulang Cepat < 1 Jam | 11 |

### Kelompok Shift Malam 12 Jam (18.00–06.00)
| Kode | JK | Ket | JL |
|------|-----|-----|-----|
| M | 12 | OnTime | None |
| M11 | 11 | Telat < 1 Jam | None |
| M10 | 10 | Telat < 2 Jam | None |
| M9 | 9 | Telat < 3 Jam | None |
| M8 | 8 | Telat > 4 Jam / Fingerprint 1x | None |
| EM | 12 | OnTime | 12 |
| EM11 | 11 | Telat < 1 Jam | 11 |
| EM10 | 10 | Telat < 2 Jam | 10 |
| EM9 | 9 | Telat < 3 Jam | 9 |
| MPC | 11 | Pulang Cepat < 1 Jam | None |
| EMPC | 11 | Pulang Cepat < 1 Jam | 11 |

### Kelompok Shift Siang 11 Jam (07.00–18.00)
| Kode | JK | Ket | JL |
|------|-----|-----|-----|
| SB | 11 | OnTime | None |
| SB10 | 10 | Telat < 1 Jam | None |
| SB9 | 9 | Telat < 2 Jam | None |
| ESB | 11 | OnTime | 11 |
| ESB10 | 10 | Telat < 1 Jam | 10 |
| ESB9 | 9 | Telat < 2 Jam | 9 |
| SBPC | 10 | Pulang Cepat < 1 Jam | None |
| ESBPC | 10 | Pulang Cepat < 1 Jam | 10 |

### Kelompok Shift Malam 11 Jam (18.00–05.00)
| Kode | JK | Ket | JL |
|------|-----|-----|-----|
| MB | 11 | OnTime | None |
| MB11 | 11 | Telat < 1 Jam (dihitung penuh) | None |
| MB10 | 10 | Telat < 1 Jam | None |
| MB9 | 9 | Telat < 2 Jam | None |
| EMB | 11 | OnTime | 11 |
| EMB11 | 11 | Telat < 1 Jam (dihitung penuh) | 11 |
| EMB10 | 10 | Telat < 1 Jam | 10 |
| EMB9 | 9 | Telat < 2 Jam | 9 |
| MBPC | 10 | Pulang Cepat < 1 Jam | None |
| EMBPC | 10 | Pulang Cepat < 1 Jam | 10 |

### Kelompok Ramadhan Siang 11 Jam (06.00–17.00)
PS(11,OnTime,None), PS10(10,Telat<1,None), PS9(9,Telat<2,None), EPS(11,OnTime,11), EPS10(10,Telat<1,10), EPS9(9,Telat<2,9), CPS(10,PulangCepat<1,None), SLP(11,OnTime,None), ESLP(11,OnTime,14)

### Kelompok Ramadhan Malam 10 Jam (20.00–06.00)
PM(10,OnTime,None), PM9(9,Telat<1,None), EPM(10,OnTime,10), EPM9(9,Telat<1,9), CPM(9,PulangCepat<1,None)

### Kelompok Lembur Day Off Siang 12 Jam
OS(12,OnTime,12), OS11(11,Telat<1,11), OS10(10,Telat<2,10), OS9(9,Telat<3,9)

### Kelompok Lembur Day Off Malam 12 Jam
OM(12,OnTime,12), OM11(11,Telat<1,11), OM10(10,Telat<2,10), OM9(9,Telat<3,9)

### Kelompok Lembur Day Off Siang 11 Jam
OSB(11,OnTime,11), OSB11(11,TelatPenuh,11), OSB10(10,Telat<1,10), OSB9(9,Telat<2,9)

### Kelompok Lembur Day Off Malam 11 Jam
OMB(11,OnTime,11), OMB11(11,TelatPenuh,11), OMB10(10,Telat<1,10), OMB9(9,Telat<2,9)

### Kelompok Libur Nasional Siang 12 Jam
HLS(12,OnTime,12), HLS11(11,Telat<1,11), HLS10(10,Telat<2,10), HLS9(9,Telat<3,9), HLSPC(11,PulangCepat<1,11)

### Kelompok Libur Nasional Malam 12 Jam
HLM(12,OnTime,12), HLM11(11,Telat<1,11), HLM10(10,Telat<2,10), HLM9(9,Telat<3,9), HLMPC(11,PulangCepat<1,11)

### Kelompok Libur Nasional Siang 11 Jam
HLSB(11,OnTime,11), HLSB10(10,Telat<1,10), HLSB9(9,Telat<2,9), HLSBPC(10,PulangCepat<1,10)

### Kelompok Libur Nasional Malam 11 Jam
HLMB(11,OnTime,11), HLMB10(10,Telat<1,10), HLMB9(9,Telat<2,9), HLMBPC(10,PulangCepat<1,10)

### Kelompok Ramadhan Libur Nasional Malam 10 Jam
HLPM(10,OnTime,10), HLPM9(9,Telat<1,9), HLPM8(8,Telat<2,8)

### Kelompok Dinas
DS(Siang,12,None,None), EDS(Siang,12,None,12), DM(Malam,12,None,None), EDM(Malam,12,None,12), DSB(Siang,11,None,None), EDSB(Siang,11,None,11), DMB(Malam,11,None,None), EDMB(Malam,11,None,11), DPM(Malam,10,None,None), EDPM(Malam,10,None,10), DHO(Siang,9,None,None), DSR(ALL,None,None,None), DOFF(ALL,None,None,None)

### Kelompok Head Office / Khusus
SHO(Siang, 9 Jam 08.00–17.00, None, None)

### Kelompok Status Non-Kerja
| Kode | Deskripsi |
|------|-----------|
| A | Mangkir Tanpa Keterangan |
| Out | Keluar/Resign/PHK |
| In | Belum Menjadi Karyawan |
| O | Mutasi |
| L | Libur Perusahaan/Nasional |
| R | Skorsing |
| Off | Hari Off Karyawan |
| FB | Field Break |
| CT | Cuti Tahunan |
| IC | Ijin Potong Cuti |
| ID | Ijin Dispensasi |
| SJ | Sakit Rawat Jalan |
| SI | Sakit Rawat Inap |
| SC | Sakit Control Penyakit Berkepanjangan |
| SR | Dirumahkan / Efisiensi |

---

## BAGIAN 3 — LOGIKA KATEGORI ABSEN

Fungsi `get_kategori(kode)` yang mengkonversi kode absen → kategori:

```python
def get_kategori(ku):
    ku = ku.upper()
    if ku == 'OFF':  return 'Hari Off'
    if ku == 'FB':   return 'Field Break'
    if ku == 'CT':   return 'Cuti Tahunan'
    if ku == 'IC':   return 'Ijin Potong Cuti'
    if ku == 'ID':   return 'Ijin Dispensasi'
    if ku in ('SJ','SI','SC'): return 'Sakit'
    if ku == 'A':    return 'Mangkir'
    if ku == 'L':    return 'Libur Nasional'
    if ku == 'R':    return 'Skorsing'
    if ku == 'SR':   return 'Dirumahkan'
    if ku in ('OUT','IN','O'): return 'Status Khusus'
    if ku in ('DSR','DOFF'):   return 'Standby/Dirumahkan Dinas'
    if ku.startswith('D'):     return 'Dinas'
    if ku.startswith('HL'):    return 'Libur Nasional - Masuk Kerja'
    if ku.startswith('OS') or ku.startswith('OM'): return 'Lembur Day Off'
    if ku == 'SHO':  return 'Head Office'
    if not ku:       return '-'
    return 'Masuk Kerja'
```

Kategori yang dihitung sebagai **"Hadir"** di dashboard:
`('Masuk Kerja', 'Dinas', 'Libur Nasional - Masuk Kerja', 'Head Office')`

---

## BAGIAN 4 — APLIKASI A: LOADER APP (Python Desktop)

### Stack
- Python 3.x + Tkinter (GUI)
- openpyxl (baca/tulis Excel)
- mysql-connector-python (koneksi MySQL)
- File config: `db_config.json` (disimpan di folder yang sama dengan .py)

### Instalasi
File `INSTALL_DAN_JALANKAN.bat` berisi:
```batch
pip install openpyxl mysql-connector-python
python aplikasi_absensi.py
```

### Struktur UI (4 Panel Vertikal)

#### Panel 1 — Koneksi MySQL
Field: Host, Port, Database, Username, Password (semua Entry)
Tombol: "Test Koneksi" (hijau) → uji koneksi, buat tabel jika belum ada via `SQL_TABLES` dan jalankan `SQL_MIGRATE`
Config disimpan/diload otomatis dari `db_config.json`

#### Panel 2 — File Excel Absensi
Sub-bar biru muda (bg `#EFF6FF`) berisi:
- Label info "Belum punya template? Download template kosong..."
- **Input Dari** (Entry, lebar 11, format DD/MM/YYYY) — default = tanggal 11 bulan lalu
- Label "s/d"
- **Input s/d** (Entry, lebar 11, format DD/MM/YYYY) — default = tanggal 10 bulan ini
- Label kecil "(DD/MM/YYYY)"
- Tombol "⬇️ Download Template" (warna amber/orange)

Tombol pilih file `.xlsx` → validasi otomatis saat file dipilih
Label status validasi (hijau = valid, merah = tidak valid)

#### Panel 3 — Import ke MySQL
Tombol "▶ Mulai Import" (biru) + Progress bar + label persen

#### Panel 4 — Log
ScrolledText read-only dengan color tag: ok=hijau, warn=kuning, err=merah, info=abu
Tombol "Bersihkan Log"

### Fungsi `generate_template(save_path, date_start, date_end)`

Membuat file Excel `.xlsx` dengan 2 sheet:

**Sheet "DATA ABSEN":**
- Row 1: Header 10 kolom info karyawan (biru gelap `1E3A5F`) + kolom tanggal per hari dalam range (biru terang `2563EB`, sabtu/minggu biru pucat `DBEAFE`) + separator kolom "OT (JAM)" (hijau gelap `065F46`) + kolom overtime per hari (hijau `10B981`, sabtu/minggu hijau muda `A7F3D0`)
- Row 2: Baris contoh data (kuning muda `FEF9C3`, italic abu)
- Row 3: Merge full-width — teks petunjuk (kuning `FEF3C7`), mencantumkan tanggal range dan jumlah hari
- Row 4: Tanda panah "→ Mulai isi data karyawan dari baris ini ke bawah"

10 kolom header karyawan: `["No", "NIK", "NIK SAP", "Nama", "Jabatan", "Departemen", "Sub Area", "Lokasi", "SU", "HR Site"]`

**Sheet "DEFENISI KODE":**
Tabel semua 120 kode absen: KODE, SHIFT, DESKRIPSI, JAM KERJA, KETERLAMBATAN, JAM LEMBUR
Header biru gelap, baris alternating putih/biru pucat `F0F4FF`

Tab warna: DATA ABSEN = `1E3A5F` (biru), DEFENISI KODE = `059669` (hijau)

### Fungsi `validate_template(filepath)`
Return: `(ok:bool, errors:list, warnings:list, info:dict)`

Validasi:
1. Sheet "DATA ABSEN" harus ada (error jika tidak)
2. Sheet "DEFENISI KODE" harus ada (warning jika tidak)
3. 10 kolom header karyawan harus sesuai persis
4. Kolom K (kolom 11) baris 1 harus berisi tanggal (date)
5. Scan header untuk hitung jumlah hari (`scan_attendance_header`)
6. Info yang dikembalikan: `tgl_awal`, `n_days`, `ot_col`, `has_overtime`, `karyawan`, `estimasi`, `periode`

### Fungsi `scan_attendance_header(ws)`
Membaca kolom 11 ke kanan di row 1. Selama tanggal berikutnya berurutan → hitung sebagai kolom absen. Jika tanggal awal muncul lagi → itu awal section overtime. Return: `(n_days, ot_col)`.

### Security Validasi Saat Upload (di `_start()` sebelum import)

**Setelah validasi format file:**

1. **BLOCK — data masa depan:**
   Jika `tgl_akhir_file > today` → tampilkan `messagebox.showerror` dengan pesan "Import Ditolak — Tanggal Masa Depan", jelaskan berapa hari ke depan, batalkan import (return).

2. **WARNING — data terlalu lama (> 45 hari):**
   Jika `tgl_akhir_file < today - timedelta(days=45)` → tampilkan `messagebox.askyesno` dengan popup keras berjudul "PERINGATAN — Data Sangat Lama". Tampilkan periode data, selisih hari, daftar kemungkinan penyebab. Jika user pilih "Tidak" → batalkan. Jika "Ya" → lanjut import.

### Proses Import (`_do_import`)

Berjalan di thread terpisah (`threading.Thread`).

Urutan:
1. Baca file Excel dengan `openpyxl` (data_only=True)
2. Baca sheet "DEFENISI KODE" → buat `kode_map` (dict kode → shift/deskripsi/jam_kerja/keterlambatan/jam_lembur)
3. Baca header tanggal dari sheet "DATA ABSEN" mulai kolom 11
4. Untuk setiap baris karyawan (mulai row 2, skip jika kolom Nama kosong):
   - Ambil NIK, NIK SAP, Nama, Jabatan, Departemen, Sub Area, Lokasi, SU, HR Site
   - Untuk setiap tanggal/kolom:
     - Kode absen dari kolom absen
     - Nilai overtime dari kolom OT (jika ada)
     - Cari kode di `kode_map`; fallback ke `get_kategori(kode)` jika tidak ditemukan
     - Hitung: hari (nama hari Indonesia), bulan, tahun, tanggal_ke (day of month)
     - Buat record untuk tabel `absensi`
5. Upsert ke MySQL dengan `INSERT ... ON DUPLICATE KEY UPDATE` (unique key: nik+tanggal)
6. Upsert karyawan ke tabel `karyawan`
7. Upsert semua kode ke tabel `kode_absen`
8. Insert ke `import_log`
9. Update progress bar secara real-time

Batch size: 500 record per batch insert.

---

## BAGIAN 5 — APLIKASI B: WEB DASHBOARD (PHP + MySQL)

### Stack
- PHP 8.x (tanpa framework, tanpa Composer)
- MySQL/MariaDB
- Chart.js 4.x (CDN)
- FontAwesome 6.5 (CDN)
- Google Fonts — Inter
- Tema gelap custom (CSS variables)

### File Utama

#### `config.php`
Auto-deteksi environment lokal vs production berdasarkan `$_SERVER['SERVER_NAME']`:
- Lokal: host=127.0.0.1, port=3306, db=u140685763_db_absensi, user=root, pass=''
- Production: isi sesuai Hostinger. Bisa di-override via env var `APP_ENV`

#### `db.php`
Dua fungsi koneksi PDO:
- `db()` → koneksi ke `u140685763_db_absensi` (data absensi)
- `db_master()` → koneksi ke `u140685763_master` (master karyawan). Di lokal pakai root, di production pakai credential terpisah. Auto-fallback `localhost` → IP jika production.

#### `auth.php`
Session-based authentication:
- `require_login()` → redirect ke `login.php` jika belum login
- `require_login_api()` → return 401 JSON jika belum login
- `current_user()` → return array user dari session
- Guard role: `supervisor` bisa akses `users.php`, `user` tidak

#### `login.php`
Form login (username + password), validasi plaintext ke tabel `app_user`, set `$_SESSION`.

#### `users.php` (khusus supervisor)
CRUD user: tambah, edit (nama/password/role), hapus, **tampilkan password plaintext** (fitur by design). CSRF token pada semua form POST.

#### `api.php`
Endpoint JSON tunggal: `api.php?action=<nama>&from=YYYY-MM-DD&to=YYYY-MM-DD&dept=...&lokasi=...&shift=...`

Filter global via `buildFilter()` → klausa WHERE dengan parameter PDO.

**Daftar action lengkap:**

| Action | Deskripsi |
|--------|-----------|
| `meta` | Opsi filter: list departemen, lokasi, shift, rentang tanggal min/max |
| `kelengkapan_data` | Group by tahun+bulan, count record, min/max tanggal |
| `kpi` | 8 KPI agregat + total_karyawan dari master + persen_kehadiran |
| `by_kategori` | Donut: count per kategori_absen |
| `by_shift` | Pie: count per shift |
| `by_keterlambatan` | Bar: count per status keterlambatan |
| `attendance_by_dept` | Bar: % kehadiran per departemen |
| `kategori_by_dept` | Stacked bar: komposisi kategori per departemen |
| `absenteeism_by_dept` | Bar: mangkir+sakit per departemen |
| `by_lokasi` | Bar: kehadiran per lokasi |
| `top_jabatan` | Bar: top 10 jabatan berdasarkan record |
| `lembur_by_dept` | Bar: total jam lembur per departemen |
| `top_jamkerja` | Bar: top 10 karyawan jam kerja tertinggi |
| `top_lembur` | Bar: top 10 karyawan jam lembur tertinggi |
| `jamkerja_hist` | Histogram: distribusi jam kerja |
| `trend_kehadiran` | Line: % kehadiran harian |
| `trend_absen` | Line: mangkir+sakit+cuti harian |
| `by_hari` | Bar: kehadiran per hari dalam minggu (urutan Senin–Minggu) |
| `by_tanggal_ke` | Bar: kehadiran per tanggal kalender (1–31) |
| `top_karyawan_terbaik` | Ranking: skor bersih (OnTime×1 - Alfa×10 - Ijin×3 - Telat×1 - Sakit×0.5) |
| `top_absensi_terburuk` | Ranking: skor pelanggaran (Alfa×10 + Ijin×3 + Telat×1 + Sakit×0.5), Ijin Dispensasi dikecualikan |
| `cek_record_multi` | Cek multi-NIK: summary + detail record alpa/ijin/sakit/telat/off/cuti, maks 300 NIK |
| `import_log` | Riwayat 50 import terakhir |
| `list_alfa` | List karyawan mangkir + tanggal-tanggalnya |
| `list_telat` | List karyawan terlambat + tanggal-tanggalnya |
| `detail` | Tabel drill-down dengan search nama/NIK, limit maks 500 |
| `search_karyawan` | Autocomplete: cari nama/NIK dari master, max 20 hasil |
| `karyawan_stats` | Statistik lengkap 1 karyawan: profil, 10 KPI, komposisi kategori, timeline |
| `ct_history` | Riwayat penggunaan kode CT per NIK per periode |
| `sisa_cuti` | Hitung sisa cuti CT: anniversary period, jatah (Lokal=12, Non-Lokal=16), terpakai, expired |
| `tipe_karyawan_list` | List karyawan dengan tipe (Lokal/Non-Lokal) dan sistem_cuti (CT/FB) |
| `tipe_karyawan_save` | POST: batch update tipe_karyawan + sistem_cuti per NIK |
| `tipe_karyawan_default_all` | POST: set semua karyawan → Lokal + FB |
| `migrate_tipe_karyawan` | Tambah kolom tipe_karyawan + sistem_cuti jika belum ada |

#### `index.php`
Halaman utama dashboard. Struktur HTML:
1. **Topbar**: logo PT Jhonlin Baratama, nama user, tombol logout, link ke halaman lain
2. **Filter bar**: DatePicker Dari–Sampai, dropdown Departemen, Lokasi, Shift, tombol Terapkan + Reset
3. **Quick Filter**: Tahun Ini, Periode Ini (11–10), Bulan Terakhir
4. **Search bar**: cari karyawan by nama/NIK → klik → modal statistik personal
5. **KPI Cards** (10 card): Total Karyawan, Record Absensi, % Kehadiran, Hadir/Masuk, Mangkir, Sakit, Cuti, Hari Off, Total Jam Lembur, Rata² Jam Kerja
6. **Card Kelengkapan Data Absensi**: grid 12 bulan terakhir (rolling), tiap bulan menampilkan status upload (✅ hijau + jumlah record + range tanggal, atau ❌ merah "Belum diupload")
7. **Section Charts** (16 chart dalam grid):
   - Donut: Komposisi Kategori Absen
   - Pie: Distribusi Shift
   - Bar horizontal: Status Keterlambatan
   - Bar: Kehadiran per Departemen (% + count)
   - Bar: Kehadiran per Lokasi
   - Stacked Bar: Komposisi per Departemen
   - Bar: Absenteeism per Departemen (mangkir+sakit)
   - Bar: Top 10 Jabatan
   - Bar: Jam Lembur per Departemen
   - Bar horizontal: Top 10 Jam Kerja Tertinggi
   - Bar horizontal: Top 10 Jam Lembur Tertinggi
   - Bar: Distribusi Jam Kerja (histogram)
   - Line: Tren % Kehadiran Harian
   - Line: Tren Mangkir/Sakit/Cuti Harian
   - Bar: Kehadiran per Hari dalam Minggu
   - Bar: Kehadiran per Tanggal Kalender (1–31)
8. **Section Ranking** (2 tabel):
   - Top 10 Karyawan Terbaik (skor bersih, rank badge emas/perak/perunggu)
   - Top 10 Absensi Terburuk (skor pelanggaran)
9. **Tabel Detail**: data absensi individual dengan search, sortable columns
10. **Footer**

**Modal Statistik Karyawan** (muncul saat klik nama dari search atau tabel):
- Profil: foto placeholder, nama, NIK, jabatan, departemen, lokasi
- Filter rentang tanggal sendiri (terpisah dari filter global)
- 10 KPI personal: hadir, mangkir, sakit, cuti, off, telat, total jam kerja, total lembur, % kehadiran, rata jam kerja
- Donut komposisi kategori
- Line chart: jam kerja + lembur per hari (timeline)
- Tabel riwayat absensi lengkap

#### `cek-record.php`
Halaman khusus cek record multi-NIK. Input: textarea NIK (bisa dipisah newline/koma/spasi/titikdua), filter tanggal, pilih kategori (alpa/ijin/sakit/telat/off/cuti). Tampilkan summary per karyawan + tabel detail record.

#### `sisa-cuti.php`
Halaman hitung sisa cuti CT. Input NIK (multi). Tampilkan: nama, masa kerja, periode anniversary, jatah (12/16), terpakai, sisa, status expired.

Logika perhitungan cuti (PT Jhonlin Baratama):
- Hanya untuk karyawan sistem_cuti = 'CT'
- Masa kerja minimal 12 bulan (dihitung dari `tmk`)
- Periode = anniversary year: dari tanggal anniversary terakhir yang sudah lewat, sampai satu tahun kemudian minus 1 hari
- Grace period expired: 3 bulan setelah periode berakhir
- Jatah: Lokal = 12 hari, Non-Lokal = 16 hari
- Terpakai: COUNT kode_absen = 'CT' dalam periode anniversary

#### `kelola-tipe-karyawan.php`
Halaman kelola tipe karyawan (Lokal/Non-Lokal) dan sistem cuti (CT/FB). Filter by departemen + search nama/NIK. Statistik bar: total, lokal, non-lokal, CT, FB, kosong. Edit inline, save batch via POST ke `api.php?action=tipe_karyawan_save`.

#### `pelanggaran.php` + `pelanggaran_api.php` + `pelanggaran_input.php`
Modul Surat Peringatan (SP). Buat SP, cetak SP, catat pelanggaran, riwayat SP per karyawan.

#### `sp_cetak.php` + `sp_cetak_panggilan.php`
Cetak Surat Peringatan dan Surat Panggilan ke format printable (PHP generate HTML → browser print).

#### `log.php`
Riwayat activity log sistem.

### CSS Theme (Dark Mode)
File `assets/style.css`. Variabel CSS utama:
```css
:root {
  --bg: #0F172A;        /* background halaman */
  --card: #1E293B;      /* background card */
  --line: #334155;      /* border/garis */
  --txt: #F1F5F9;       /* teks utama */
  --muted: #94A3B8;     /* teks sekunder */
  --pri: #6366F1;       /* warna primer (indigo) */
  --radius: 12px;
}
```

### JavaScript Dashboard (`assets/dashboard.js`)
- Satu file besar, semua logic di sini
- Fungsi `api(action, extraParams)` → fetch ke `api.php?action=...` + filter global aktif
- Semua chart diinisialisasi dengan Chart.js, di-update setiap filter berubah
- `loadKelengkapan()` → generate 12 card rolling 12 bulan dari hari ini, map data dari API
- Search karyawan: debounce 300ms, tampilkan dropdown hasil, klik → buka modal
- Modal karyawan: punya state sendiri (filter tanggal terpisah)

---

## BAGIAN 6 — HUBUNGAN ANTAR APLIKASI

```
[HRD mengisi Excel menggunakan template]
         ↓
[Loader App (Python) validasi + import Excel ke MySQL]
         ↓
[Tabel: absensi, karyawan, kode_absen, import_log]
         ↓
[Web Dashboard (PHP) baca dari MySQL → tampilkan analitik]
```

Data flow rinci:
1. HRD download template via Loader App (pilih range tanggal periode tutup buku)
2. HRD isi kode absen per karyawan per hari di Excel
3. HRD upload file ke Loader App → validasi → import ke MySQL
4. Dashboard langsung memperbarui semua chart dan KPI dari data MySQL terbaru

**Periode tutup buku**: tanggal 11 bulan sebelumnya sampai tanggal 10 bulan ini (contoh: 11 Mei – 10 Juni 2026).

---

## BAGIAN 7 — KONFIGURASI & DEPLOYMENT

### Lokal (XAMPP)
1. Install XAMPP, nyalakan Apache + MySQL
2. Letakkan folder `dashboard-absensi` di `htdocs`
3. Import SQL ke MySQL: buat database `u140685763_db_absensi` dan `u140685763_master`
4. Jalankan `auth_schema.sql` di database `u140685763_db_absensi`
5. Buka: `http://localhost/dashboard-absensi/index.php`

### Hosting (Hostinger)
1. Upload isi folder `dashboard-absensi` ke `public_html`
2. Import SQL via phpMyAdmin
3. Edit blok `production` di `config.php` dengan credential Hostinger
4. Pastikan IP di-whitelist di Remote MySQL jika akses dari luar

### Loader App
```
Loader APP/
├── aplikasi_absensi.py    # file utama
├── requirements.txt       # openpyxl, mysql-connector-python
├── INSTALL_DAN_JALANKAN.bat
└── db_config.json         # auto-dibuat saat pertama dijalankan
```

Jalankan: `python aplikasi_absensi.py` atau double-click `.bat`

---

## BAGIAN 8 — CATATAN PENTING & EDGE CASES

1. **Duplikat data**: Import menggunakan `INSERT ... ON DUPLICATE KEY UPDATE` pada unique key `(nik, tanggal)`. Import ulang periode yang sama akan overwrite data.

2. **Kode tidak dikenal**: Jika kode absen tidak ada di sheet DEFENISI KODE, sistem fallback ke `get_kategori()` built-in. Jam kerja, keterlambatan, lembur akan None.

3. **Ijin Dispensasi dikecualikan** dari perhitungan pelanggaran di ranking (top_absensi_terburuk dan top_karyawan_terbaik). Kode: ID.

4. **Dua database**: Dashboard terhubung ke DUA database berbeda. `db()` untuk data absensi, `db_master()` untuk master karyawan. Ini penting saat setup — kedua database harus dibuat dan dikonfigurasi.

5. **Kolom tanggal_ke**: Nomor tanggal kalender (1–31), diisi saat import. Digunakan untuk chart "Kehadiran per Tanggal Kalender". Berbeda dari `tanggal` (DATE penuh).

6. **Sisa cuti CT**: Periode dihitung per anniversary year (bukan tahun kalender). Grace period 3 bulan setelah periode selesai. Jatah berbeda: Lokal=12, Non-Lokal=16.

7. **Password plaintext**: Desain disengaja agar supervisor bisa melihat password user. Jika tidak diperlukan, ganti ke `password_hash()`.

8. **Collation**: Jika MariaDB < 11.4, ganti collation dari `utf8mb4_uca1400_ai_ci` ke `utf8mb4_general_ci` sebelum import SQL.

9. **Security upload**: Template range tanggal bisa lintas bulan (misal 11 Des – 10 Jan). Validasi: blok jika ada tanggal > hari ini, peringatan jika data > 45 hari ke belakang.

10. **Quick Filter "Periode Ini (11–10)"**: Filter otomatis ke tanggal 11 bulan lalu sampai 10 bulan ini, sesuai siklus tutup buku perusahaan.
