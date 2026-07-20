# LAPORAN ANALISIS SISTEM: LOGIKA, KEPATUHAN & SKALABILITAS
### Dashboard Absensi Karyawan — Analisis untuk Manajemen HRD (Kapasitas > 2.000 Karyawan)

---

## 1. Ringkasan Eksekutif

Aplikasi **Dashboard Absensi Karyawan** ini dibangun menggunakan arsitektur *Native PHP* dengan database *MySQL/MariaDB*. Aplikasi ini melayani kebutuhan pencatatan absensi, pengelolaan tipe karyawan (Lokal/Non-Lokal), pemantauan sisa cuti tahunan (CT), pencatatan pelanggaran/Surat Peringatan (SP), serta kalkulator pesangon berdasarkan regulasi ketenagakerjaan.

Namun, untuk perusahaan dengan kapasitas **lebih dari 2.000 karyawan**, sistem ini memiliki **celah kritis** baik dari sudut pandang **hukum ketenagakerjaan (legal risk)**, **keamanan informasi (security risk)**, maupun **stabilitas sistem (performance bottleneck)**. Di bawah ini adalah analisis mendalam mengenai logika aplikasi yang perlu segera dievaluasi oleh HRD dan tim IT.

---

## 2. Analisis Logika & Kepatuhan Hukum Ketenagakerjaan (Legal & Compliance)

Bagian ini menelaah kesesuaian formula perhitungan pada aplikasi dengan peraturan perundang-undangan Republik Indonesia (khususnya **PP No. 35 Tahun 2021** tentang PKWT, Alih Daya, Waktu Kerja dan Waktu Istirahat, dan PHK).

### A. Komponen Uang Penggantian Hak (UPH) 15% di Kalkulator Pesangon
> [!WARNING]
> **Resiko Kebocoran Anggaran Perusahaan (Financial Leakage)**

*   **Logika pada Kode ([pesangon.php L1218-1220](file:///z:/DANGER%20PROJECT/dashboard-absensi/pesangon.php#L1218-L1220)):**
    ```javascript
    const uphPerumahan = (phk.uph && (phk.multUp > 0 || phk.multUpmk > 0))
      ? 0.15 * (UP_final + UPMK_final)
      : 0;
    ```
    Aplikasi secara otomatis menambahkan 15% dari total uang pesangon (UP) dan Uang Penghargaan Masa Kerja (UPMK) untuk komponen penggantian perumahan serta pengobatan/perawatan (UPH Perumahan & Pengobatan).
*   **Analisis Hukum:**
    *   Komponen 15% tersebut adalah aturan lama di **UU No. 13 Tahun 2003 (Pasal 156 ayat 4 huruf c)**.
    *   Di bawah **PP No. 35 Tahun 2021 (Pasal 40 ayat 4)**, komponen 15% perumahan dan pengobatan **telah dihapus**. UPH saat ini hanya mencakup sisa cuti, ongkos pulang karyawan/keluarga, dan hal-hal lain yang diperjanjikan di Perjanjian Kerja (PK), Peraturan Perusahaan (PP), atau Perjanjian Kerja Bersama (PKB).
*   **Dampak bagi HRD (> 2.000 Karyawan):**
    Jika PP/PKB perusahaan Anda tidak mewajibkan komponen 15% ini, aplikasi ini akan membuat perusahaan **membayar pesangon 15% lebih mahal** dari kewajiban regulasi. Pada skala 2.000 karyawan dengan tingkat turn-over normal, ini dapat mengakibatkan pemborosan anggaran hingga ratusan juta rupiah per tahun.

### B. Pembulatan Masa Kerja Harian Menjadi Bulanan
> [!IMPORTANT]
> **Ketidaksesuaian Akumulasi Masa Kerja (Tenure Bracket)**

*   **Logika pada Kode ([pesangon.php L1152](file:///z:/DANGER%20PROJECT/dashboard-absensi/pesangon.php#L1152)):**
    ```javascript
    const totalBulan = y * 12 + m + (d >= 15 ? 1 : 0); // pembulatan: ≥15 hari = 1 bulan
    ```
    Jika sisa hari kerja karyawan mencapai 15 hari atau lebih, maka masa kerja dibulatkan ke atas sebesar 1 bulan penuh.
*   **Analisis Hukum & HR:**
    *   Dalam regulasi PP 35/2021, braket uang pesangon dan UPMK ditentukan berdasarkan tahun kerja yang genap (misalnya: "*3 tahun atau lebih tetapi kurang dari 6 tahun*").
    *   Pembulatan ke atas secara harian tidak diatur secara baku untuk perhitungan pesangon PKWTT (berbeda dengan perhitungan kompensasi PKWT yang bersifat *pro-rata*).
    *   **Contoh Kasus:** Seorang karyawan dengan masa kerja 2 tahun 11 bulan 15 hari akan dihitung memiliki masa kerja **36 bulan (3 tahun)** oleh aplikasi. Akibatnya, ia langsung berhak atas UPMK sebesar **2 bulan upah** ([pesangon.php L1195-1196](file:///z:/DANGER%20PROJECT/dashboard-absensi/pesangon.php#L1195-L1196)), padahal secara hukum ia belum genap bekerja 3 tahun.

### C. Logika Kedaluwarsa & Akumulasi Sisa Cuti Tahunan (CT)
> [!CAUTION]
> **Resiko Perselisihan Hubungan Industrial (Industrial Dispute)**

*   **Logika pada Kode ([api.php L774-785](file:///z:/DANGER%20PROJECT/dashboard-absensi/api.php#L774-L785)):**
    ```php
    // Hitung CT terpakai dalam periode anniversary
    $pDari = $anniv->format('Y-m-d');
    $pSD   = $periodeSD->format('Y-m-d');
    $ctRow = q($pdo, "SELECT COUNT(*) AS jml FROM absensi WHERE nik = :nik AND kode_absen = 'CT' AND tanggal BETWEEN :dari AND :sd", ...);
    ```
*   **Analisis Celah Logika:**
    1.  **Pengabaian Sisa Cuti Periode Sebelumnya:** Sistem hanya menghitung cuti yang diambil di periode tahun berjalan (*current anniversary period*). Cuti dari periode tahun lalu yang belum kedaluwarsa sepenuhnya diabaikan.
    2.  **Periode Tenggang (Grace Period) Terpotong:** Misalkan tanggal masuk kerja (TMK) karyawan adalah **15 Mei 2020**. Pada **16 Juli 2026**, ia berada di periode anniversary berjalan (15 Mei 2026 - 14 Mei 2027). Sisa cuti dari periode sebelumnya (15 Mei 2025 - 14 Mei 2026) secara hukum memiliki masa tenggang 3 bulan sebelum hangus (hingga **14 Agustus 2026**). Namun, pada tanggal 16 Juli 2026, sistem langsung mendeteksi jatah baru dan **menghapus sisa cuti tahun lalu** dari tampilan visual karena query hanya membatasi pencarian pada tanggal berjalan.
    3.  **Pendekatan Pembagian Bulan Kasar:** Masa kerja dalam bulan dihitung dengan rumus `$masaBulan = (int)($masaKerja / 30);` ([api.php L743](file:///z:/DANGER%20PROJECT/dashboard-absensi/api.php#L743)). Rumus pembagian dengan angka statis `30` ini tidak presisi karena tidak memperhitungkan variasi jumlah hari dalam kalender (28, 29, 31 hari), yang lambat laun akan menyebabkan pergeseran tanggal anniversary riil karyawan.

---

## 3. Keamanan Data & Privasi (Security & Data Protection)

Dengan diberlakukannya **UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi (UU PDP)**, data HRD (gaji, NIK, riwayat absensi, riwayat pelanggaran) dikategorikan sebagai data pribadi yang wajib dilindungi dengan enkripsi dan hak akses yang ketat.

### A. Penyimpanan Password Berformat Plaintext (Tanpa Enkripsi)
> [!CAUTION]
> **Pelanggaran Kritis Keamanan Informasi (High-Risk Vulnerability)**

*   **Temuan pada Kode ([auth.php L30-31](file:///z:/DANGER%20PROJECT/dashboard-absensi/auth.php#L30-L31)):**
    ```php
    // Password disimpan plaintext (agar bisa dilihat Supervisor).
    if ($row && hash_equals((string) $row['password'], $password)) {
    ```
    Serta di menu pengelolaan user ([users.php L121](file:///z:/DANGER%20PROJECT/dashboard-absensi/users.php#L121)), password seluruh pengguna ditampilkan secara transparan di tabel:
    ```html
    <td><code class="pwd-cell"><?= htmlspecialchars($u['password']) ?></code></td>
    ```
*   **Risiko HR:**
    *   Siapa pun yang memiliki hak akses level `supervisor` dapat melihat password plaintext milik administrator lain.
    *   Jika database mengalami kebocoran (leak/dump), kredensial login admin akan terekspos secara instan.
    *   Ini melanggar prinsip dasar kepatuhan keamanan digital dan berisiko memicu sanksi hukum di bawah UU PDP jika terjadi kebocoran data karyawan.

### B. Segmentasi Hak Akses (Authorization Role) yang Terlalu Sederhana
*   **Temuan:**
    Sistem hanya membagi akses menjadi 2 level: `user` (view dashboard) dan `supervisor` (akses penuh termasuk kelola user, edit pelanggaran, kalkulasi pesangon).
*   **Masalah pada Perusahaan > 2.000 Karyawan:**
    *   Di perusahaan besar, divisi HR biasanya terbagi menjadi beberapa sub-tim: *Operations/Payroll* (mengelola absensi), *Industrial Relations* (mengelola pelanggaran/SP), dan *Compensation & Benefit* (mengelola pesangon).
    *   Pada aplikasi ini, seorang staf administrasi biasa yang diberikan akun `supervisor` otomatis dapat mengintip dan mengubah data SP rahasia, melihat password pimpinan, bahkan menghapus user lain. Tidak ada fitur pembagian peran halus (*Role-Based Access Control* / RBAC).

---

## 4. Analisis Kinerja & Skalabilitas Database (Performance & Bottlenecks)

Untuk kapasitas **> 2.000 karyawan**, tabel absensi harian akan tumbuh minimal **60.000 baris baru per bulan**, atau sekitar **720.000 baris per tahun**. Logika pemrograman di aplikasi ini memiliki beberapa kelemahan arsitektur yang dapat menyebabkan server *crash* atau *hang* (timeout) saat memproses data dalam volume tersebut.

```mermaid
graph TD
    A[HR Admin Upload Excel Pelanggaran/Absen] --> B{Looping Baris Excel}
    B -->|Baris 1| C[Koneksi DB & SELECT Cek Duplikat]
    B -->|Baris 2| D[Koneksi DB & SELECT Cek Duplikat]
    B -->|...| E[Koneksi DB & SELECT Cek Duplikat]
    B -->|Baris N| F[Koneksi DB & SELECT Cek Duplikat]
    C --> G[Insert Baris 1]
    D --> H[Insert Baris 2]
    E --> I[Insert Baris ...]
    F --> J[Insert Baris N]
    style B fill:#f9f,stroke:#333,stroke-width:2px
    style G fill:#f99,stroke:#333
    style J fill:#f99,stroke:#333
```

### A. Masalah Query di Dalam Loop (N+1 Query Problem) pada Impor Data
*   **Temuan pada Kode ([pelanggaran_api.php L742-764](file:///z:/DANGER%20PROJECT/dashboard-absensi/pelanggaran_api.php#L742-L764)):**
    Saat HR melakukan impor massal data Surat Peringatan (SP) dari file Excel, aplikasi membaca data baris demi baris dan mengeksekusi query database individual untuk mendeteksi duplikasi:
    ```php
    foreach ($rows as $i => $b) {
        ...
        $r = qp($pdo, "SELECT id FROM pelanggaran WHERE no_surat=:ns LIMIT 1", ...);
        $r = qp($pdo, "SELECT id FROM pelanggaran WHERE nik=:nik AND tanggal_pelanggaran=:tgl AND level_sp=:lv LIMIT 1", ...);
        ...
        $st->execute(...);
    }
    ```
*   **Dampak Skala Besar:**
    Jika HR mengimpor 1.000 data sekaligus, sistem akan melakukan **2.000 query SELECT** dan **1.000 query INSERT** secara berurutan. Ini akan mengakibatkan:
    *   Waktu tunggu loading yang sangat lama (dapat melampaui limit *PHP Execution Time* 30 detik sehingga impor terputus di tengah jalan).
    *   Beban CPU server meningkat tajam.
    *   **Tidak adanya Database Transaction** (`START TRANSACTION` & `ROLLBACK`): Jika baris ke-500 mengalami error, 499 baris sebelumnya sudah terlanjur masuk ke database dan tidak bisa di-rollback secara otomatis. HR harus membersihkan data duplikat secara manual.

### B. N+1 Query pada Pengecekan Sisa Cuti Massal
*   **Temuan pada Kode ([api.php L774-784](file:///z:/DANGER%20PROJECT/dashboard-absensi/api.php#L774-L784)):**
    Hal serupa terjadi saat admin melakukan pengecekan sisa cuti tahunan (CT) untuk banyak NIK sekaligus. Sistem melakukan query SELECT ke tabel `absensi` di dalam loop `foreach ($karyawan as $k)` untuk menghitung sisa cuti per individu.
*   **Dampak:** Pengecekan sisa cuti untuk 200-300 karyawan secara bersamaan dapat memicu ratusan query terpisah ke tabel absensi yang berisi ratusan ribu baris, berpotensi memicu *database lockup*.

### C. Modifikasi Skema Database Dinamis di Setiap Request (On-Request DDL Execution)
*   **Temuan pada Kode ([pelanggaran_api.php L26-121](file:///z:/DANGER%20PROJECT/dashboard-absensi/pelanggaran_api.php#L26-L121)):**
    Setiap kali file `pelanggaran_api.php` dipanggil oleh browser (bahkan untuk query pencarian sederhana), sistem selalu mencoba mengeksekusi perintah manipulasi tabel database:
    ```php
    $pdo->exec("CREATE TABLE IF NOT EXISTS `pelanggaran` (...)");
    ...
    $pdo->query("SHOW COLUMNS FROM `pelanggaran`")...
    ...
    $pdo->exec("ALTER TABLE `pelanggaran` ADD COLUMN ...");
    ```
*   **Dampak Skala Besar:**
    Ini adalah antipartisipasi pemrograman (*anti-pattern*). Mengeksekusi perintah DDL (`ALTER TABLE`, `CREATE TABLE`) dan `SHOW COLUMNS` pada setiap request API yang bersifat konkuren akan memaksa database engine melakukan penguncian skema (*metadata lock*). Ketika puluhan staf HR membuka dashboard absensi bersamaan, database akan mengalami antrean proses (*bottleneck*) yang parah.

---

## 5. Rekomendasi Perbaikan & Aksi untuk HRD

Untuk memastikan aplikasi ini aman secara hukum dan stabil digunakan untuk melayani 2.000+ karyawan, berikut langkah-langkah mitigasi yang direkomendasikan:

| Kategori | Temuan Masalah | Solusi Rekomendasi | Prioritas |
| :--- | :--- | :--- | :--- |
| **Keamanan (Security)** | Password administrator disimpan *plaintext* dan dipajang di dashboard. | 1. Terapkan fungsi `password_hash()` (menggunakan bcrypt) saat menyimpan dan `password_verify()` saat login.<br>2. Hapus visualisasi password di menu Kelola User. | **CRITICAL (Segera)** |
| **Keamanan (Security)** | Role akses hanya ada `user` dan `supervisor`. | Implementasikan **RBAC (Role-Based Access Control)** sederhana untuk memisahkan admin Absensi, admin Hubungan Industrial (SP), dan admin Payroll (Pesangon). | **HIGH** |
| **Kepatuhan Hukum** | Adanya komponen UPH Perumahan & Pengobatan 15% secara default. | Sediakan tombol pilihan (opsional/toggle) di kalkulator pesangon untuk mengaktifkan/menonaktifkan komponen 15% ini, disesuaikan dengan isi Peraturan Perusahaan (PP) Anda. | **HIGH** |
| **Kepatuhan Hukum** | Pembulatan masa kerja harian langsung menaikkan braket pesangon. | Ubah logika hitung masa kerja agar mengikuti tahun genap murni untuk braket pesangon dan UPMK, kecuali untuk kompensasi PKWT yang dihitung secara proporsional bulanan. | **HIGH** |
| **Kepatuhan Hukum** | Sisa cuti tahun lalu langsung dianggap hangus saat melewati tanggal anniversary. | Perbaiki algoritma kalkulasi sisa cuti agar mendukung sistem *Grace Period* (sisa cuti periode lama tetap bisa digunakan dalam batas waktu tenggang 3 bulan, sejajar dengan jatah periode baru). | **HIGH** |
| **Kinerja (Performance)** | Query di dalam loop (N+1) pada modul Impor SP dan Cuti. | 1. Gunakan teknik *Batch/Bulk Select* (menggunakan `WHERE IN (...)` secara kolektif) sebelum loop dijalankan.<br>2. Manfaatkan fitur **PDO Database Transaction** (`beginTransaction`, `commit`, `rollBack`) pada proses impor data. | **MEDIUM** |
| **Stabilitas Database** | Perintah `ALTER TABLE` dijalankan pada setiap request API. | Pindahkan seluruh logika pembentukan dan modifikasi tabel ke dalam file migrasi database terpisah (misalnya `migration.sql`) yang hanya dijalankan sekali saat setup pertama kali, bukan ditaruh di file API operasional harian. | **MEDIUM** |

---

> [!NOTE]
> **Catatan Implementasi:**
> File analisis ini disimpan di direktori arsip project sebagai panduan evaluasi teknis. Anda dapat membagikan laporan ini kepada tim IT Developer internal atau vendor terkait untuk segera ditindaklanjuti.
