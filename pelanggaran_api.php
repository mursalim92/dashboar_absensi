<?php
/**
 * API Pelanggaran / Surat Peringatan (SP)  v2
 */
declare(strict_types=1);

/* Tangkap semua output liar (notice/warning dari PHP) agar JSON tetap bersih */
ob_start();
ini_set('display_errors', '0');
error_reporting(E_ALL);

require __DIR__ . '/auth.php';
require_login_api();

/* Buang output liar yang mungkin keluar saat require/session */
ob_clean();
header('Content-Type: application/json; charset=utf-8');

$pdo    = db();
$action = $_GET['action'] ?? '';
$me     = current_user();

/* ══════════════════════════════════════════════════════════
   AUTO-MIGRATE (wrapped so failures return JSON, not fatal)
══════════════════════════════════════════════════════════ */
try {

/* Tabel utama pelanggaran */
$pdo->exec("
CREATE TABLE IF NOT EXISTS `pelanggaran` (
  `id`                      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nik`                     BIGINT       NOT NULL,
  `tgl_kejadian`            DATE         DEFAULT NULL,
  `jam_kejadian`            TIME         DEFAULT NULL,
  `tanggal_pelanggaran`     DATE         NOT NULL COMMENT 'Tanggal Issue SP diterbitkan',
  `kategori_pelanggaran`    VARCHAR(80)  DEFAULT NULL,
  `unit`                    VARCHAR(120) DEFAULT NULL,
  `keterangan`              TEXT         DEFAULT NULL,
  `kerusakan`               TEXT         DEFAULT NULL,
  `nilai_kerusakan`         VARCHAR(60)  DEFAULT NULL,
  `pasal`                   TEXT         DEFAULT NULL,
  `referensi`               VARCHAR(255) DEFAULT NULL,
  `pelanggaran`             TEXT         DEFAULT NULL COMMENT 'Isi pelanggaran detail',
  `level_sp`                VARCHAR(30)  NOT NULL,
  `no_surat`                VARCHAR(80)  DEFAULT NULL,
  `status`                  ENUM('proses','selesai') NOT NULL DEFAULT 'proses',
  `masa_berlaku`            TINYINT UNSIGNED DEFAULT NULL COMMENT 'Bulan',
  `tanggal_berlaku`         DATE         DEFAULT NULL,
  `tanggal_habis`           DATE         DEFAULT NULL,
  `tindakan_korektif_atasan` TEXT        DEFAULT NULL,
  `tindakan_disiplin`       TEXT         DEFAULT NULL,
  `catatan`                 TEXT         DEFAULT NULL,
  `nik_atasan`              VARCHAR(30)  DEFAULT NULL,
  `nama_atasan`             VARCHAR(120) DEFAULT NULL,
  `jabatan_atasan`          VARCHAR(120) DEFAULT NULL,
  `hr_manager`              VARCHAR(120) DEFAULT NULL,
  `hr_site`                 VARCHAR(120) DEFAULT NULL,
  `created_by`              VARCHAR(80)  DEFAULT NULL,
  `created_at`              DATETIME     DEFAULT CURRENT_TIMESTAMP,
  `updated_at`              DATETIME     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_nik`    (`nik`),
  KEY `idx_tgl`    (`tanggal_pelanggaran`),
  KEY `idx_level`  (`level_sp`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

/* ALTER TABLE — tambah kolom baru ke tabel lama jika belum ada */
$existingCols = array_column(
    $pdo->query("SHOW COLUMNS FROM `pelanggaran`")->fetchAll(), 'Field'
);
$addCols = [
    'nama'                     => "ADD COLUMN `nama` VARCHAR(120) DEFAULT NULL AFTER `nik`",
    'jabatan'                  => "ADD COLUMN `jabatan` VARCHAR(120) DEFAULT NULL AFTER `nama`",
    'departemen'               => "ADD COLUMN `departemen` VARCHAR(120) DEFAULT NULL AFTER `jabatan`",
    'site'                     => "ADD COLUMN `site` VARCHAR(120) DEFAULT NULL AFTER `departemen`",
    'tgl_kejadian'             => "ADD COLUMN `tgl_kejadian` DATE DEFAULT NULL AFTER `site`",
    'jam_kejadian'             => "ADD COLUMN `jam_kejadian` TIME DEFAULT NULL AFTER `tgl_kejadian`",
    'kategori_pelanggaran'     => "ADD COLUMN `kategori_pelanggaran` VARCHAR(80) DEFAULT NULL AFTER `tanggal_pelanggaran`",
    'unit'                     => "ADD COLUMN `unit` VARCHAR(120) DEFAULT NULL AFTER `kategori_pelanggaran`",
    'kerusakan'                => "ADD COLUMN `kerusakan` TEXT DEFAULT NULL AFTER `keterangan`",
    'nilai_kerusakan'          => "ADD COLUMN `nilai_kerusakan` VARCHAR(60) DEFAULT NULL AFTER `kerusakan`",
    'pasal'                    => "ADD COLUMN `pasal` TEXT DEFAULT NULL AFTER `nilai_kerusakan`",
    'referensi'                => "ADD COLUMN `referensi` VARCHAR(255) DEFAULT NULL AFTER `pasal`",
    'pelanggaran'              => "ADD COLUMN `pelanggaran` TEXT DEFAULT NULL AFTER `referensi`",
    'no_surat'                 => "ADD COLUMN `no_surat` VARCHAR(80) DEFAULT NULL AFTER `level_sp`",
    'status'                   => "ADD COLUMN `status` ENUM('proses','selesai') NOT NULL DEFAULT 'proses'",
    'masa_berlaku'             => "ADD COLUMN `masa_berlaku` TINYINT UNSIGNED DEFAULT NULL",
    'tindakan_korektif_atasan' => "ADD COLUMN `tindakan_korektif_atasan` TEXT DEFAULT NULL AFTER `tanggal_habis`",
    'tindakan_disiplin'        => "ADD COLUMN `tindakan_disiplin` TEXT DEFAULT NULL AFTER `tindakan_korektif_atasan`",
    'catatan'                  => "ADD COLUMN `catatan` TEXT DEFAULT NULL AFTER `tindakan_disiplin`",
    'nik_atasan'               => "ADD COLUMN `nik_atasan` VARCHAR(30) DEFAULT NULL AFTER `catatan`",
    'nama_atasan'              => "ADD COLUMN `nama_atasan` VARCHAR(120) DEFAULT NULL AFTER `nik_atasan`",
    'jabatan_atasan'           => "ADD COLUMN `jabatan_atasan` VARCHAR(120) DEFAULT NULL AFTER `nama_atasan`",
    'hr_manager'               => "ADD COLUMN `hr_manager` VARCHAR(120) DEFAULT NULL AFTER `jabatan_atasan`",
    'hr_site'                  => "ADD COLUMN `hr_site` VARCHAR(120) DEFAULT NULL AFTER `hr_manager`",
];
foreach ($addCols as $col => $ddl) {
    if (!in_array($col, $existingCols)) {
        try { $pdo->exec("ALTER TABLE `pelanggaran` $ddl"); } catch (Throwable $e) {}
    }
}

/* Pastikan kolom kritis ada — pakai IF NOT EXISTS agar aman di MariaDB 10+ */
foreach ([
    "ALTER TABLE `pelanggaran` ADD COLUMN IF NOT EXISTS `no_surat`      VARCHAR(80) DEFAULT NULL",
    "ALTER TABLE `pelanggaran` ADD COLUMN IF NOT EXISTS `status`         ENUM('proses','selesai') NOT NULL DEFAULT 'proses'",
    "ALTER TABLE `pelanggaran` ADD COLUMN IF NOT EXISTS `masa_berlaku`   TINYINT UNSIGNED DEFAULT NULL",
    "ALTER TABLE `pelanggaran` ADD COLUMN IF NOT EXISTS `tanggal_berlaku` DATE DEFAULT NULL",
    "ALTER TABLE `pelanggaran` ADD COLUMN IF NOT EXISTS `tanggal_habis`   DATE DEFAULT NULL",
    "ALTER TABLE `pelanggaran` ADD COLUMN IF NOT EXISTS `alasan_batal`   TEXT DEFAULT NULL",
] as $_sql) {
    try { $pdo->exec($_sql); } catch (Throwable $_e) {}
}

/* Extend ENUM status agar support 'dibatalkan' */
try {
    $pdo->exec("ALTER TABLE `pelanggaran` MODIFY COLUMN `status` ENUM('proses','selesai','dibatalkan') NOT NULL DEFAULT 'proses'");
} catch (Throwable $_e) {}

/* Tabel panggilan */
$pdo->exec("
CREATE TABLE IF NOT EXISTS `sp_panggilan` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `sp_id`      INT UNSIGNED NOT NULL,
  `tanggal`    DATE         NOT NULL,
  `keterangan` TEXT         DEFAULT NULL,
  `created_by` VARCHAR(80)  DEFAULT NULL,
  `created_at` DATETIME     DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sp` (`sp_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

/* Tabel peraturan perusahaan — seed jika kosong */
$pdo->exec("
CREATE TABLE IF NOT EXISTS `peraturan_perusahaan` (
  `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `jenis_pelanggaran` TEXT         DEFAULT NULL,
  `punishment`        VARCHAR(40)  DEFAULT NULL,
  `reff`              VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");
$ppCount = (int)$pdo->query("SELECT COUNT(*) FROM `peraturan_perusahaan`")->fetchColumn();
if ($ppCount === 0) {
    try { $pdo->exec("INSERT INTO `peraturan_perusahaan` (`jenis_pelanggaran`,`punishment`,`reff`) VALUES
('Tidak masuk kerja sehari tanpa alasan yang sah / dapat dibenarkan','Lisan','PP No 1'),
('Terlambat masuk kerja 2 kali dalam sebulan atau pulang lebih awal 2 kali dalam sebulan tanpa alasan yang sah','Lisan','PP No 2'),
('Tidak memakai seragam / pakaian kerja yang diharuskan','Lisan','PP No 3'),
('Mengganggu ketenangan dalam lingkungan kerja','Lisan','PP No 4'),
('Tidak mengenakan kartu tanda pengenal karyawan yang disediakan oleh Perusahaan','Lisan','PP No 5'),
('Tidak menggunakan komputer atau sistem komputer dengan benar dan sesuai dengan peruntukannya','Lisan','PP No 6'),
('Menonton televisi di tempat kerja yang bukan di area yang ditunjuk serta di dalam jam kerja','Lisan','PP No 7'),
('Pelanggaran lain yang dianggap setara dengan hal-hal tersebut di atas (kategori Lisan)','Lisan','PP No 8'),
('Berperilaku tidak sopan dalam lingkungan kerja yang dapat menimbulkan gangguan dan ketenangan kerja, termasuk pertengkaran mulut','SP 1','PP No 9'),
('Meninggalkan tempat kerja pada saat jam kerja tanpa seijin atasannya','SP 1','PP No 10'),
('Datang terlambat ke tempat kerja 3 kali berturut-turut atau 6 kali tidak berturut-turut dalam 1 bulan','SP 1','PP No 11'),
('ALFA / Mangkir sebanyak 2 kali berturut-turut atau 3 kali tidak berturut-turut dalam 1 bulan','SP 1','PP No 12'),
('Tidak dapat menunjukkan Kimper pada saat mengoperasikan kendaraan / unit','SP 1','PP No 13'),
('Tidak melaksanakan P2H (Pemeriksaan Peralatan Harian) - alat berat dan sarana pendukung','SP 1','PP No 14'),
('Tidak memberikan tanda peringatan (lampu, rambu, klakson) sesuai prosedur pada saat bekerja atau mengoperasikan peralatan / kendaraan perusahaan','SP 1','PP No 15'),
('Tidak mengikuti Safety Talk atau safety meeting tanpa ijin atau alasan yang jelas','SP 1','PP No 16'),
('Mengisikan daftar absensi rekan sekerja atau sebaliknya','SP 1','PP No 17'),
('Menggantikan jadwal kerja karyawan lain atau sebaliknya tanpa ijin atau tanpa alasan yang dapat dipertanggung jawabkan','SP 1','PP No 18'),
('Mencorat-coret / mengotori tempat kerja, lingkungan kantor, aset perusahaan','SP 1','PP No 19'),
('Mengulangi perbuatan yang telah diberikan Peringatan Lisan','SP 1','PP No 20'),
('Tidak mematuhi atau menolak perintah yang wajar dan layak terkait dengan pekerjaan','SP 1','PP No 21'),
('Melalaikan kewajiban / tugas yang ditentukan atau melakukan kewajiban / tugas secara ceroboh','SP 1','PP No 22'),
('Datang terlambat ke tempat kerja 4 kali berturut-turut atau 8 kali tidak berturut-turut dalam 1 bulan','SP 1','PP No 23'),
('Berulang-ulang meninggalkan pekerjaan tanpa ijin dan alasan sah','SP 1','PP No 24'),
('Lalai melaksanakan tugas sehingga pekerjaan tidak selesai pada waktu yang dijadwalkan','SP 1','PP No 25'),
('Menolak, tidak bersedia bekerja sama dengan sesama rekan kerja tanpa alasan yang bisa dipertanggung jawabkan','SP 1','PP No 26'),
('Menolak pemindahan tugas tanpa alasan yang wajar yang dapat diterima perusahaan','SP 1','PP No 27'),
('Mengendarai kendaraan perusahaan dengan kecepatan melebihi 11-15 km/jam batas kecepatan maksimum yang ditentukan di area tertentu','SP 1','PP No 28'),
('Meninggalkan kendaraan dalam keadaan mesin hidup','SP 1','PP No 29'),
('Tidak memakai seat-belt (sesuai prosedur) pada saat mengoperasikan alat / kendaraan Perusahaan','SP 1','PP No 30'),
('Tidur pada saat bertugas / selama jam kerja','SP 1','PP No 31'),
('Tidak cakap melakukan pekerjaan yang diberikan walaupun telah dibekali dengan keterampilan yang diperlukan','SP 1','PP No 32'),
('Tidak mematuhi ketentuan tentang Perlindungan Keselamatan dan Kesehatan kerja serta lingkungan','SP PERTAMA & TERAKHIR','PP No 33'),
('Mengoperasikan kendaraan perusahaan, mesin, peralatan, perkakas bengkel dan aset perusahaan lainnya yang bukan bagian dari pekerjaannya tanpa ijin','SP PERTAMA & TERAKHIR','PP No 34'),
('Tidak bersedia / tidak memakai alat pelindung diri sesuai Peraturan perusahaan bagi yang diwajibkan','SP PERTAMA & TERAKHIR','PP No 35'),
('Melanggar rambu-rambu lalu lintas dan tanda K-3 lainnya','SP PERTAMA & TERAKHIR','PP No 36'),
('Tidak melaporkan kecelakaan yang melibatkan karyawan dan aset perusahaan sesuai prosedur','SP PERTAMA & TERAKHIR','PP No 37'),
('Mengangkut penumpang / ikut dalam kendaraan di dalam keadaan tidak aman','SP PERTAMA & TERAKHIR','PP No 38'),
('Memarkir kendaraan dengan cara yang tidak aman / posisi tidak aman (tidak sesuai prosedur)','SP PERTAMA & TERAKHIR','PP No 39'),
('Mendahului kendaraan lain / convoy dalam keadaan tidak aman atau pada tikungan','SP PERTAMA & TERAKHIR','PP No 40'),
('Dengan sengaja atau lalai mengakibatkan dirinya dalam keadaan tidak dapat melakukan pekerjaan yang diberikan','SP PERTAMA & TERAKHIR','PP No 41'),
('Melanggar tata-tertib dan larangan-larangan yang tercantum dalam ketentuan yang dapat dikenakan peringatan terakhir','SP PERTAMA & TERAKHIR','PP No 42'),
('Tidak melaporkan atau memberi keterangan palsu mengenai kerusakan, kehilangan aset perusahaan','SP PERTAMA & TERAKHIR','PP No 43'),
('Merokok di tempat yang dapat menimbulkan bahaya kebakaran dan bertanda dilarang merokok','SP PERTAMA & TERAKHIR','PP No 44'),
('Membawa senjata tajam atau senjata api ke dalam lingkungan perusahaan tanpa ijin','SP PERTAMA & TERAKHIR','PP No 45'),
('Tidak menerapkan prosedur LOTO (Lock Out dan Tag Out)','SP PERTAMA & TERAKHIR','PP No 46'),
('Mengendarai kendaraan perusahaan dengan kecepatan 16-20 km/jam melebihi batas kecepatan maksimum yang ditentukan di area tertentu','SP PERTAMA & TERAKHIR','PP No 47'),
('Melanggar peraturan tentang lingkungan hidup yang berlaku di daerah tambang','SP PERTAMA & TERAKHIR','PP No 48'),
('Alfa / Mangkir sebanyak 5 kali berturut-turut dalam 1 Bulan secara otomatis dianggap mengundurkan diri','PHK/ALASAN MENDESAK','PP No 49'),
('Melakukan pencurian dan menggunakan barang atau fasilitas lain milik perusahaan','PHK/ALASAN MENDESAK','PP No 50'),
('Melakukan manipulasi data, mengubah data di dalam sistim informasi elektronik sehingga merugikan perusahaan','PHK/ALASAN MENDESAK','PP No 51'),
('Melakukan penyalahgunaan jabatan / wewenang sehingga merugikan perusahaan','PHK/ALASAN MENDESAK','PP No 52'),
('Melakukan tindakan yang dapat mengakibatkan hilangnya kepercayaan perusahaan terhadap karyawan','PHK/ALASAN MENDESAK','PP No 53'),
('Memberikan keterangan yang tidak benar kepada perusahaan, pelanggan, atau pihak manapun lainnya yang terkait','PHK/ALASAN MENDESAK','PP No 54'),
('Mabuk, minum-minuman keras, madat, menggunakan narkoba dan zat adiktif, obat perangsang lainnya yang dilarang, di tempat kerja','PHK/ALASAN MENDESAK','PP No 55'),
('Berjudi atau berkelahi atau menganiaya pihak lain di tempat kerja atau lokasi kerja','PHK/ALASAN MENDESAK','PP No 56'),
('Melakukan penganiayaan / menyerang, terhadap pengusaha, keluarga pengusaha, atau sesama karyawan','PHK/ALASAN MENDESAK','PP No 57'),
('Menghina dengan melontarkan kata-kata / tindakan secara kasar atau mengancam secara fisik atau mental kepada pengusaha, keluarga pengusaha, atau sesama karyawan','PHK/ALASAN MENDESAK','PP No 58'),
('Membujuk atau mencoba membujuk pengusaha, pelanggan, mitra usaha untuk melakukan perbuatan yang bertentangan dengan hukum','PHK/ALASAN MENDESAK','PP No 59'),
('Sengaja merusak, menghilangkan atau membahayakan barang milik perusahaan dan / atau pelanggan','PHK/ALASAN MENDESAK','PP No 60'),
('Memberikan informasi perusahaan yang bersifat rahasia kepada pihak lain tanpa seijin dari pihak yang berwenang','PHK/ALASAN MENDESAK','PP No 61'),
('Membocorkan rahasia perusahaan kepada pihak lain yang tidak berhubungan langsung','PHK/ALASAN MENDESAK','PP No 62'),
('Dengan sengaja meminta, menyuruh orang lain untuk meminta ataupun menerima imbalan dari pelanggan atau rekanan perusahaan dengan memanfaatkan jabatannya','PHK/ALASAN MENDESAK','PP No 63'),
('Memperdagangkan barang terlarang secara hukum atau produk perusahaan lain yang bukan produk resmi perusahaan dalam lingkungan perusahaan','PHK/ALASAN MENDESAK','PP No 64'),
('Bekerja baik langsung atau tidak langsung kepada organisasi usaha lain di luar perusahaan untuk mendapatkan keuntungan bagi diri sendiri tanpa ijin perusahaan','PHK/ALASAN MENDESAK','PP No 65'),
('Menyalahgunakan cuti sakit, memalsukan surat keterangan dokter atau pejabat yang berwenang','PHK/ALASAN MENDESAK','PP No 67'),
('Menggunakan senjata api / mesiu yang bukan merupakan perlengkapan kerjanya ke tempat kerja tanpa ijin','PHK/ALASAN MENDESAK','PP No 68'),
('Kekerasan seks atau pemaksaan seks, baik dengan sesama karyawan maupun pihak lain di tempat kerja','PHK/ALASAN MENDESAK','PP No 69'),
('Melakukan penipuan, penggelapan barang atau uang milik perusahaan, pelanggan, rekan sekerja atau rekanan perusahaan','PHK/ALASAN MENDESAK','PP No 70'),
('Melakukan tindakan provokasi ataupun perbuatan lainnya yang dapat menyebabkan terjadinya perpecahan dengan alasan SARA dan atau politik','PHK/ALASAN MENDESAK','PP No 71'),
('Melakukan tindakan kriminal baik di dalam maupun di luar lingkungan kerja','PHK/ALASAN MENDESAK','PP No 72'),
('Mengoperasikan kendaraan atau alat tanpa memiliki Kimper kecuali pada saat training dengan ijin perusahaan','PHK/ALASAN MENDESAK','PP No 73'),
('Memerintahkan orang lain yang tidak memiliki Kimper untuk mengoperasikan kendaraan atau alat','PHK/ALASAN MENDESAK','PP No 74'),
('Melepas Tanda Bahaya (Danger Tag) milik orang lain tanpa prosedur yang benar','PHK/ALASAN MENDESAK','PP No 75'),
('Dengan sengaja merubah tanda-tanda lalu lintas atau tanda-tanda safety lainnya','PHK/ALASAN MENDESAK','PP No 76'),
('Dengan sengaja atau karena kecerobohannya melakukan tindakan yang membahayakan diri sendiri atau orang lain dalam keadaan bahaya','PHK/ALASAN MENDESAK','PP No 77'),
('Mengoperasikan kendaraan / alat yang diketahui rem, service brake, kemudi dan sabuk pengaman dalam kondisi rusak (tidak layak pakai)','PHK/ALASAN MENDESAK','PP No 78'),
('Mengendarai kendaraan perusahaan dengan kecepatan di atas 20 km/jam melebihi batas kecepatan maksimum yang ditentukan','PHK/ALASAN MENDESAK','PP No 79'),
('Sebagai peningkatan sanksi apabila karyawan dalam jangka waktu berlakunya Peringatan melakukan lagi pelanggaran yang sanksinya sama','PHK/ALASAN MENDESAK','PP No 80'),
('Melakukan pelanggaran lain yang dapat dipandang setara dengan yang disebutkan di atas','PHK/ALASAN MENDESAK','PP No 81')
"); } catch (Throwable $_e) { error_log('SP seed error: ' . $_e->getMessage()); }
}

} catch (Throwable $migrateErr) {
    /* Auto-migrate gagal — simpan pesannya, tetap lanjut ke router */
    $GLOBALS['_migrate_error'] = $migrateErr->getMessage() . ' @ ' . $migrateErr->getFile() . ':' . $migrateErr->getLine();
    error_log('SP auto-migrate: ' . $GLOBALS['_migrate_error']);
}

/* ══════════════════════════════════════════════════════════
   HELPERS
══════════════════════════════════════════════════════════ */
function qp(PDO $pdo, string $sql, array $p = []): array
{
    $st = $pdo->prepare($sql);
    $st->execute($p);
    return $st->fetchAll();
}

/**
 * Fetch data karyawan dari DB master secara batch berdasarkan array NIK.
 * Return: array berindeks NIK => ['nama'=>..., 'jabatan'=>..., 'departemen'=>..., 'lokasi'=>..., 'sub_area'=>..., 'nik_sap'=>...]
 *
 * Kolom yang di-SELECT dideteksi dulu dari struktur tabel `karyawan` di DB master —
 * kalau ada kolom yang diminta (mis. nik_sap/lokasi) ternyata tidak ada, kolom itu
 * cukup dilewati (bernilai null), TIDAK membuat seluruh query gagal dan mengosongkan
 * nama/jabatan/departemen untuk semua NIK sekaligus.
 */
function karyawanBatch(array $niks): array
{
    if (!$niks) return [];
    $niks = array_values(array_unique(array_filter($niks)));
    $map  = [];
    try {
        $pdoM = db_master();

        static $availCols = null;
        if ($availCols === null) {
            try {
                $availCols = array_column($pdoM->query("SHOW COLUMNS FROM `karyawan`")->fetchAll(), 'Field');
            } catch (Throwable $e) { $availCols = null; }
        }
        $wanted = ['nik', 'nik_sap', 'nama', 'jabatan', 'departemen', 'sub_area', 'lokasi'];
        $select = $availCols === null ? $wanted : array_values(array_intersect($wanted, $availCols));
        if (!in_array('nik', $select, true)) $select[] = 'nik';
        $selectSql = implode(', ', array_map(fn($c) => "`$c`", $select));

        $ph = implode(',', array_fill(0, count($niks), '?'));
        $st = $pdoM->prepare("SELECT $selectSql FROM karyawan WHERE nik IN ($ph)");
        $st->execute($niks);
        foreach ($st->fetchAll() as $row) {
            $map[(int)$row['nik']] = $row;
        }
    } catch (Throwable $e) { /* fallback: kembalikan map kosong */ }
    return $map;
}

function readBody(): array
{
    $raw = (string)file_get_contents('php://input');
    return (array)(json_decode($raw ?: '{}', true) ?? []);
}

function normDate(string $s): ?string
{
    $s = trim($s);
    if (!$s || $s === '-') return null;
    if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $s, $m))
        return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
    if (preg_match('#^\d{4}-\d{2}-\d{2}$#', $s)) return $s;
    return null;
}

function normTime(?string $s): ?string
{
    if (!$s) return null;
    $s = trim($s);
    if (preg_match('#^\d{2}:\d{2}(:\d{2})?$#', $s)) return $s;
    return null;
}

function normLevelSP(string $raw): string
{
    static $map = [
        'lisan'                    => 'Lisan',
        'peringatan lisan'         => 'Lisan',
        'teguran lisan'            => 'Lisan',
        'st'                       => 'ST',
        'surat teguran'            => 'ST',
        'teguran'                  => 'ST',
        'sp 1'                     => 'SP 1',
        'sp1'                      => 'SP 1',
        'surat peringatan 1'       => 'SP 1',
        'surat peringatan i'       => 'SP 1',
        'surat peringatan pertama' => 'SP 1',
        'sp 2'                     => 'SP 2',
        'sp2'                      => 'SP 2',
        'surat peringatan 2'       => 'SP 2',
        'surat peringatan ii'      => 'SP 2',
        'surat peringatan kedua'   => 'SP 2',
        'sp 3'                     => 'SP 3',
        'sp3'                      => 'SP 3',
        'surat peringatan 3'       => 'SP 3',
        'surat peringatan iii'     => 'SP 3',
        'surat peringatan ketiga'  => 'SP 3',
        'sp pertama & terakhir'    => 'SP PERTAMA & TERAKHIR',
        'sp pertama dan terakhir'  => 'SP PERTAMA & TERAKHIR',
        'sp p&t'                   => 'SP PERTAMA & TERAKHIR',
        'spp&t'                    => 'SP PERTAMA & TERAKHIR',
        'skorsing'                 => 'Skorsing',
        'skors'                    => 'Skorsing',
        'phk'                      => 'PHK',
        'pemecatan'                => 'PHK',
        'pemutusan hubungan kerja' => 'PHK',
        'phk/alasan mendesak'      => 'PHK',
    ];
    $key = strtolower(trim($raw));
    return $map[$key] ?? $raw;
}

function validateRecord(array $b, int $row = 0): ?string
{
    $pfx = $row ? "Baris $row: " : '';
    if (empty($b['nik']) || (int)$b['nik'] <= 0) return $pfx . 'NIK tidak valid';
    if (empty($b['tanggal_pelanggaran']))          return $pfx . 'Tanggal pelanggaran kosong';
    if (empty($b['level_sp']))                     return $pfx . 'Level SP kosong';
    return null;
}

function buildViolFilter(): array
{
    $where = [];
    $p     = [];
    if (!empty($_GET['niks'])) {
        /* multi-NIK: ?niks=10001,10002,10003 */
        $nikList = array_values(array_filter(array_map('intval', explode(',', $_GET['niks']))));
        if ($nikList) {
            $placeholders = [];
            foreach ($nikList as $i => $n) {
                $key = ':nik_in_' . $i;
                $placeholders[] = $key;
                $p[$key] = $n;
            }
            $where[] = 'v.nik IN (' . implode(',', $placeholders) . ')';
        }
    } elseif (!empty($_GET['nik'])) {
        $where[] = 'v.nik = :nik';
        $p[':nik'] = (int)$_GET['nik'];
    }
    if (!empty($_GET['cari'])) {
        $where[] = '(v.nama LIKE :cari OR CAST(v.nik AS CHAR) LIKE :cari2)';
        $p[':cari']  = '%' . $_GET['cari'] . '%';
        $p[':cari2'] = '%' . $_GET['cari'] . '%';
    }
    if (!empty($_GET['level_sp'])) {
        $where[] = 'v.level_sp = :level_sp';
        $p[':level_sp'] = $_GET['level_sp'];
    }
    if (!empty($_GET['kategori'])) {
        $where[] = 'v.kategori_pelanggaran = :kategori';
        $p[':kategori'] = $_GET['kategori'];
    }
    if (!empty($_GET['status'])) {
        $where[] = 'v.status = :status';
        $p[':status'] = $_GET['status'];
    }
    if (!empty($_GET['from'])) {
        $where[] = 'v.tanggal_pelanggaran >= :from';
        $p[':from'] = $_GET['from'];
    }
    if (!empty($_GET['to'])) {
        $where[] = 'v.tanggal_pelanggaran <= :to';
        $p[':to'] = $_GET['to'];
    }
    if (!empty($_GET['dept'])) {
        $where[] = 'v.departemen = :dept';
        $p[':dept'] = $_GET['dept'];
    }
    $sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    return [$sql, $p];
}

function mapBody(array $b, string $createdBy = ''): array
{
    return [
        ':nik'                       => (int)($b['nik'] ?? 0),
        ':nama'                      => ($b['nama']       ?? '') ?: null,
        ':jabatan'                   => ($b['jabatan']    ?? '') ?: null,
        ':departemen'                => ($b['departemen'] ?? '') ?: null,
        ':site'                      => ($b['site']       ?? '') ?: null,
        ':tgl_kejadian'              => normDate((string)($b['tgl_kejadian'] ?? '')),
        ':jam_kejadian'              => normTime($b['jam_kejadian'] ?? null),
        ':tanggal_pelanggaran'       => normDate((string)($b['tanggal_pelanggaran'] ?? '')) ?? ($b['tanggal_pelanggaran'] ?? null),
        ':kategori_pelanggaran'      => $b['kategori_pelanggaran']      ?: null,
        ':unit'                      => $b['unit']                      ?: null,
        ':keterangan'                => $b['keterangan']                ?: null,
        ':kerusakan'                 => $b['kerusakan']                 ?: null,
        ':nilai_kerusakan'           => $b['nilai_kerusakan']           ?: null,
        ':pasal'                     => $b['pasal']                     ?: null,
        ':referensi'                 => $b['referensi']                 ?: null,
        ':pelanggaran'               => $b['pelanggaran']               ?: null,
        ':level_sp'                  => normLevelSP($b['level_sp'] ?? ''),
        ':no_surat'                  => $b['no_surat']                  ?: null,
        ':status'                    => in_array($b['status'] ?? '', ['proses','selesai']) ? $b['status'] : 'proses',
        ':masa_berlaku'              => isset($b['masa_berlaku']) && $b['masa_berlaku'] !== '' ? (int)$b['masa_berlaku'] : null,
        ':tanggal_berlaku'           => normDate((string)($b['tanggal_berlaku'] ?? '')),
        ':tanggal_habis'             => normDate((string)($b['tanggal_habis']  ?? '')),
        ':tindakan_korektif_atasan'  => $b['tindakan_korektif_atasan']  ?: null,
        ':tindakan_disiplin'         => $b['tindakan_disiplin']         ?: null,
        ':catatan'                   => $b['catatan']                   ?: null,
        ':nik_atasan'                => $b['nik_atasan']                ?: null,
        ':nama_atasan'               => $b['nama_atasan']               ?: null,
        ':jabatan_atasan'            => $b['jabatan_atasan']            ?: null,
        ':hr_manager'                => $b['hr_manager']                ?: null,
        ':hr_site'                   => $b['hr_site']                   ?: null,
        ':created_by'                => $createdBy,
    ];
}

/* ══════════════════════════════════════════════════════════
   ROUTER
══════════════════════════════════════════════════════════ */
try {
    switch ($action) {

        /* ── Daftar pelanggaran ── */
        case 'list': {
            [$w, $p] = buildViolFilter();
            $limit   = min(1000, max(20, (int)($_GET['limit'] ?? 500)));
            $sql = "
                SELECT v.*,
                       (SELECT COUNT(*) FROM sp_panggilan pg WHERE pg.sp_id = v.id) AS jml_panggilan,
                       DATE_FORMAT(v.created_at,'%d/%m/%Y %H:%i') AS created_at_fmt,
                       COALESCE(
                           (SELECT au.nama FROM app_user au WHERE au.username = v.created_by COLLATE utf8mb4_general_ci LIMIT 1),
                           v.created_by
                       ) AS created_by_nama
                FROM pelanggaran v
                $w
                ORDER BY v.tanggal_pelanggaran DESC, v.id DESC
                LIMIT $limit
            ";
            $rows  = qp($pdo, $sql, $p);
            $kmMap = karyawanBatch(array_column($rows, 'nik'));
            foreach ($rows as &$row) {
                $km = $kmMap[(int)$row['nik']] ?? [];
                $row['nama']       = $km['nama']       ?? $row['nama']       ?? null;
                $row['jabatan']    = $km['jabatan']    ?? $row['jabatan']    ?? null;
                $row['departemen'] = $km['departemen'] ?? $row['departemen'] ?? null;
                $row['site']       = $km['sub_area']   ?? $row['site']       ?? null;
                $row['nik_sap']    = $km['nik_sap']    ?? null;
            }
            unset($row);
            echo json_encode($rows);
            break;
        }

        /* ── Rekap per karyawan ── */
        case 'rekap': {
            [$w, $p] = buildViolFilter();
            $rows = qp($pdo, "
                SELECT v.nik,
                       COUNT(*)                                              AS total,
                       SUM(v.level_sp IN ('ST','Lisan'))                    AS st,
                       SUM(v.level_sp = 'SP 1')                             AS sp1,
                       SUM(v.level_sp = 'SP 2')                             AS sp2,
                       SUM(v.level_sp = 'SP 3')                             AS sp3,
                       SUM(v.level_sp = 'Skorsing')                         AS skorsing,
                       SUM(v.level_sp = 'PHK')                              AS phk,
                       SUM(v.level_sp = 'SP PERTAMA & TERAKHIR')            AS sppt,
                       MAX(v.tanggal_pelanggaran)                           AS terakhir,
                       MAX(CASE WHEN v.level_sp IN ('SP 3','Skorsing','PHK','SP PERTAMA & TERAKHIR')
                           THEN v.level_sp END)                             AS level_terberat,
                       MAX(NULLIF(v.nama,''))                               AS nama_fallback,
                       MAX(NULLIF(v.jabatan,''))                            AS jabatan_fallback,
                       MAX(NULLIF(v.departemen,''))                         AS departemen_fallback,
                       MAX(NULLIF(v.site,''))                               AS site_fallback
                FROM pelanggaran v
                $w
                GROUP BY v.nik
                ORDER BY total DESC, terakhir DESC
            ", $p);
            $kmMap = karyawanBatch(array_column($rows, 'nik'));
            foreach ($rows as &$row) {
                $km = $kmMap[(int)$row['nik']] ?? [];
                // Prioritas: data master karyawan → data yang tersimpan di record pelanggaran (fallback) → placeholder
                $row['nama']       = $km['nama']       ?? $row['nama_fallback']       ?? '(tidak dikenal)';
                $row['jabatan']    = $km['jabatan']    ?? $row['jabatan_fallback']    ?? null;
                $row['departemen'] = $km['departemen'] ?? $row['departemen_fallback'] ?? null;
                $row['lokasi']     = $km['lokasi']     ?? null;
                $row['site']       = $km['sub_area']   ?? $row['site_fallback']       ?? null;
                unset($row['nama_fallback'], $row['jabatan_fallback'], $row['departemen_fallback'], $row['site_fallback']);
            }
            unset($row);
            echo json_encode($rows);
            break;
        }

        /* ── Get 1 record ── */
        case 'get': {
            $id  = (int)($_GET['id'] ?? 0);
            if (!$id) { echo json_encode(['error' => 'ID tidak valid']); break; }
            $row = qp($pdo, "SELECT * FROM pelanggaran WHERE id = :id LIMIT 1", [':id' => $id]);
            if (!$row) { echo json_encode(null); break; }
            $rec   = $row[0];
            $kmMap = karyawanBatch([(int)$rec['nik']]);
            $km    = $kmMap[(int)$rec['nik']] ?? [];
            $rec['nama']       = $km['nama']       ?? $rec['nama']       ?? null;
            $rec['jabatan']    = $km['jabatan']    ?? $rec['jabatan']    ?? null;
            $rec['departemen'] = $km['departemen'] ?? $rec['departemen'] ?? null;
            $rec['site']       = $km['sub_area']   ?? $rec['site']       ?? null;
            echo json_encode($rec);
            break;
        }

        /* ── Pasal peraturan perusahaan ── */
        case 'pasal_list': {
            $cari = $_GET['cari'] ?? '';
            if ($cari) {
                $rows = qp($pdo,
                    "SELECT * FROM peraturan_perusahaan WHERE jenis_pelanggaran LIKE :c OR reff LIKE :c2 ORDER BY id LIMIT 20",
                    [':c' => "%$cari%", ':c2' => "%$cari%"]
                );
            } else {
                $rows = qp($pdo, "SELECT * FROM peraturan_perusahaan ORDER BY id");
            }
            echo json_encode($rows);
            break;
        }

        /* ── Panggilan list ── */
        case 'panggilan_list': {
            $sp_id = (int)($_GET['sp_id'] ?? 0);
            if (!$sp_id) { echo json_encode([]); break; }
            echo json_encode(qp($pdo,
                "SELECT * FROM sp_panggilan WHERE sp_id = :sp ORDER BY tanggal ASC, id ASC",
                [':sp' => $sp_id]
            ));
            break;
        }

        /* ── Tambah panggilan ── */
        case 'panggilan_add': {
            $b     = readBody();
            $sp_id = (int)($b['sp_id'] ?? 0);
            $tgl   = normDate((string)($b['tanggal'] ?? ''));
            if (!$sp_id || !$tgl) { echo json_encode(['error' => 'sp_id / tanggal tidak valid']); break; }
            $pdo->prepare("INSERT INTO sp_panggilan (sp_id,tanggal,keterangan,created_by) VALUES (:sp,:tgl,:ket,:by)")
                ->execute([':sp' => $sp_id, ':tgl' => $tgl, ':ket' => $b['keterangan'] ?? null, ':by' => $me['username']]);
            $newPanggilanId = (int)$pdo->lastInsertId();
            write_log('pelanggaran', "Tambah panggilan SP ID#$sp_id tanggal $tgl");
            echo json_encode(['ok' => true, 'id' => $newPanggilanId]);
            break;
        }

        /* ── Hapus panggilan (supervisor) ── */
        case 'panggilan_delete': {
            if (!is_supervisor()) { http_response_code(403); echo json_encode(['error' => 'Akses ditolak']); break; }
            $b  = readBody();
            $id = (int)($b['id'] ?? 0);
            if (!$id) { echo json_encode(['error' => 'ID tidak valid']); break; }
            $pdo->prepare("DELETE FROM sp_panggilan WHERE id = :id")->execute([':id' => $id]);
            write_log('pelanggaran', "Hapus panggilan ID#$id");
            echo json_encode(['ok' => true]);
            break;
        }

        /* ── Tambah 1 record ── */
        case 'add': {
            $b   = readBody();
            $err = validateRecord($b);
            if ($err) { echo json_encode(['error' => $err]); break; }

            if (!empty($b['no_surat'])) {
                $dup = qp($pdo, "SELECT id FROM pelanggaran WHERE no_surat = :ns LIMIT 1", [':ns' => $b['no_surat']]);
                if ($dup) { echo json_encode(['error' => "Nomor surat sudah ada (ID #{$dup[0]['id']})", 'dup_id' => $dup[0]['id']]); break; }
            }

            $params = mapBody($b, $me['username'] ?? 'user');
            $pdo->prepare("
                INSERT INTO pelanggaran
                  (nik,nama,jabatan,departemen,site,tgl_kejadian,jam_kejadian,tanggal_pelanggaran,
                   kategori_pelanggaran,unit,keterangan,kerusakan,nilai_kerusakan,pasal,referensi,
                   pelanggaran,level_sp,no_surat,status,masa_berlaku,tanggal_berlaku,tanggal_habis,
                   tindakan_korektif_atasan,tindakan_disiplin,catatan,nik_atasan,nama_atasan,
                   jabatan_atasan,hr_manager,hr_site,created_by)
                VALUES
                  (:nik,:nama,:jabatan,:departemen,:site,:tgl_kejadian,:jam_kejadian,:tanggal_pelanggaran,
                   :kategori_pelanggaran,:unit,:keterangan,:kerusakan,:nilai_kerusakan,:pasal,:referensi,
                   :pelanggaran,:level_sp,:no_surat,:status,:masa_berlaku,:tanggal_berlaku,:tanggal_habis,
                   :tindakan_korektif_atasan,:tindakan_disiplin,:catatan,:nik_atasan,:nama_atasan,
                   :jabatan_atasan,:hr_manager,:hr_site,:created_by)
            ")->execute($params);
            $newId = (int)$pdo->lastInsertId();
            $nik   = (int)($b['nik'] ?? 0);
            $level = normLevelSP($b['level_sp'] ?? '');
            $noSrt = $b['no_surat'] ?? '';
            write_log('pelanggaran', "Tambah SP $level — NIK $nik" . ($noSrt ? " No.$noSrt" : '') . " (ID#$newId)");
            echo json_encode(['ok' => true, 'id' => $newId]);
            break;
        }

        /* ── Import bulk ── */
        /* ── Cek / dry-run import (tanpa INSERT) ── */
        case 'check_import': {
            $rows = json_decode((string)file_get_contents('php://input'), true);
            if (!is_array($rows) || empty($rows)) { echo json_encode(['error' => 'Data kosong']); break; }

            $baru = []; $duplikat = []; $errors = [];
            $validRows = [];

            foreach ($rows as $i => $b) {
                $b              = (array)$b;
                $b['level_sp']  = normLevelSP($b['level_sp'] ?? '');
                $err = validateRecord($b, $i + 1);
                if ($err) {
                    $errors[] = [
                        'row_no'               => $i + 1,
                        'nik'                  => $b['nik'] ?? '',
                        'tanggal_pelanggaran'  => $b['tanggal_pelanggaran'] ?? '',
                        'level_sp'             => $b['level_sp'] ?? '',
                        'no_surat'             => $b['no_surat'] ?? '',
                        'reason'               => $err,
                    ];
                } else {
                    $validRows[] = ['idx' => $i, 'data' => $b];
                }
            }

            /* Lookup nama karyawan sekali (batch) */
            $namaMap = [];
            if ($validRows) {
                $nikCollect = [];
                foreach ($validRows as $item) { $nikCollect[] = (int)$item['data']['nik']; }
                $nikList = array_values(array_unique($nikCollect));
                $ph      = implode(',', array_fill(0, count($nikList), '?'));
                $stmt    = db_master()->prepare("SELECT nik, nama FROM karyawan WHERE nik IN ($ph)");
                $stmt->execute($nikList);
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $k) {
                    $namaMap[(int)$k['nik']] = $k['nama'];
                }
            }

            /* Batch pre-fetch: no_surat & (nik,tanggal,level) yang sudah ada di DB — ganti N query per baris jadi 2 query total */
            $noSuratMap   = []; // no_surat => id
            $compositeMap = []; // "nik|tgl|level" => id

            $noSuratList = array_values(array_unique(array_filter(array_map(
                fn($item) => trim($item['data']['no_surat'] ?? ''), $validRows
            ))));
            if ($noSuratList) {
                $ph   = implode(',', array_fill(0, count($noSuratList), '?'));
                $stmt = $pdo->prepare("SELECT id, no_surat FROM pelanggaran WHERE no_surat IN ($ph)");
                $stmt->execute($noSuratList);
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $noSuratMap[$row['no_surat']] = $row['id'];
                }
            }
            if ($nikList) {
                $ph   = implode(',', array_fill(0, count($nikList), '?'));
                $stmt = $pdo->prepare("SELECT id, nik, tanggal_pelanggaran, level_sp FROM pelanggaran WHERE nik IN ($ph)");
                $stmt->execute($nikList);
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $compositeMap[$row['nik'] . '|' . $row['tanggal_pelanggaran'] . '|' . $row['level_sp']] = $row['id'];
                }
            }

            /* Cek duplikat per baris valid (in-memory, tanpa query di dalam loop) */
            foreach ($validRows as $item) {
                $b       = $item['data'];
                $i       = $item['idx'];
                $nik     = (int)$b['nik'];
                $tgl     = normDate((string)($b['tanggal_pelanggaran'] ?? '')) ?? ($b['tanggal_pelanggaran'] ?? '');
                $level   = $b['level_sp'] ?? '';
                $noSurat = trim($b['no_surat'] ?? '');
                $nama    = $namaMap[$nik] ?? '';

                $existing_id = null;
                $dup_reason  = '';

                if ($noSurat && isset($noSuratMap[$noSurat])) {
                    $existing_id = $noSuratMap[$noSurat];
                    $dup_reason  = "No. Surat '$noSurat' sudah ada (ID #{$existing_id})";
                }
                if (!$existing_id) {
                    $key = $nik . '|' . $tgl . '|' . $level;
                    if (isset($compositeMap[$key])) {
                        $existing_id = $compositeMap[$key];
                        $dup_reason  = "NIK+Tanggal+Level sudah ada (ID #{$existing_id})";
                    }
                }

                $row_data = [
                    'row_no'              => $i + 1,
                    'nik'                 => $nik,
                    'nama'                => $nama,
                    'tanggal_pelanggaran' => $tgl,
                    'level_sp'            => $level,
                    'no_surat'            => $noSurat,
                    'keterangan'          => $b['keterangan'] ?? '',
                ];

                if ($existing_id) {
                    $row_data['existing_id'] = $existing_id;
                    $row_data['reason']      = $dup_reason;
                    $duplikat[] = $row_data;
                } else {
                    $baru[] = $row_data;
                }
            }

            echo json_encode(['baru' => $baru, 'duplikat' => $duplikat, 'error' => $errors]);
            break;
        }

        case 'import': {
            $rows = json_decode((string)file_get_contents('php://input'), true);
            if (!is_array($rows) || empty($rows)) { echo json_encode(['error' => 'Data kosong']); break; }
            $inserted = 0; $skipped = 0; $errors = [];

            /* Pass 1: validasi & normalisasi (tanpa query) */
            $prepared = [];
            foreach ($rows as $i => $b) {
                $b             = (array)$b;
                $b['level_sp'] = normLevelSP($b['level_sp'] ?? '');
                $err = validateRecord($b, $i + 1);
                if ($err) { $errors[] = $err; continue; }

                $noSurat = trim($b['no_surat'] ?? '');
                $nik     = (int)$b['nik'];
                $tgl     = normDate((string)($b['tanggal_pelanggaran'] ?? '')) ?? ($b['tanggal_pelanggaran'] ?? '');
                $level   = $b['level_sp'];

                $prepared[] = ['i' => $i, 'b' => $b, 'no_surat' => $noSurat, 'nik' => $nik, 'tgl' => $tgl, 'level' => $level];
            }

            /* Pass 2: batch pre-fetch duplikat — ganti 2N query jadi 2 query total */
            $noSuratMap   = [];
            $compositeMap = [];

            $noSuratList = array_values(array_unique(array_filter(array_column($prepared, 'no_surat'))));
            if ($noSuratList) {
                $ph   = implode(',', array_fill(0, count($noSuratList), '?'));
                $stmt = $pdo->prepare("SELECT id, no_surat FROM pelanggaran WHERE no_surat IN ($ph)");
                $stmt->execute($noSuratList);
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $noSuratMap[$row['no_surat']] = $row['id'];
                }
            }
            $nikList = array_values(array_unique(array_column($prepared, 'nik')));
            if ($nikList) {
                $ph   = implode(',', array_fill(0, count($nikList), '?'));
                $stmt = $pdo->prepare("SELECT id, nik, tanggal_pelanggaran, level_sp FROM pelanggaran WHERE nik IN ($ph)");
                $stmt->execute($nikList);
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $compositeMap[$row['nik'] . '|' . $row['tanggal_pelanggaran'] . '|' . $row['level_sp']] = $row['id'];
                }
            }

            /* Pass 3: insert — baris error/duplikat tetap di-skip (partial insert dipertahankan seperti semula) */
            $st = $pdo->prepare("
                INSERT INTO pelanggaran
                  (nik,nama,jabatan,departemen,site,tgl_kejadian,jam_kejadian,tanggal_pelanggaran,
                   kategori_pelanggaran,unit,keterangan,kerusakan,nilai_kerusakan,pasal,referensi,
                   pelanggaran,level_sp,no_surat,status,masa_berlaku,tanggal_berlaku,tanggal_habis,
                   tindakan_korektif_atasan,tindakan_disiplin,catatan,nik_atasan,nama_atasan,
                   jabatan_atasan,hr_manager,hr_site,created_by)
                VALUES
                  (:nik,:nama,:jabatan,:departemen,:site,:tgl_kejadian,:jam_kejadian,:tanggal_pelanggaran,
                   :kategori_pelanggaran,:unit,:keterangan,:kerusakan,:nilai_kerusakan,:pasal,:referensi,
                   :pelanggaran,:level_sp,:no_surat,:status,:masa_berlaku,:tanggal_berlaku,:tanggal_habis,
                   :tindakan_korektif_atasan,:tindakan_disiplin,:catatan,:nik_atasan,:nama_atasan,
                   :jabatan_atasan,:hr_manager,:hr_site,:created_by)
            ");
            foreach ($prepared as $p) {
                $isDup = false;
                if ($p['no_surat'] && isset($noSuratMap[$p['no_surat']])) { $isDup = true; }
                if (!$isDup) {
                    $key = $p['nik'] . '|' . $p['tgl'] . '|' . $p['level'];
                    if (isset($compositeMap[$key])) { $isDup = true; }
                }
                if ($isDup) { $skipped++; continue; }

                try {
                    $st->execute(mapBody($p['b'], ($me['username'] ?? 'user') . ' (import)'));
                    $inserted++;
                    /* Tandai supaya baris lain di batch yang sama & kombinasi sama ikut terdeteksi duplikat */
                    if ($p['no_surat']) { $noSuratMap[$p['no_surat']] = true; }
                    $compositeMap[$p['nik'] . '|' . $p['tgl'] . '|' . $p['level']] = true;
                } catch (Throwable $e) { $errors[] = "Baris " . ($p['i']+1) . ': ' . $e->getMessage(); }
            }
            write_log('pelanggaran', "Import bulk SP: $inserted ditambahkan, $skipped dilewati" . ($errors ? ', ' . count($errors) . ' error' : ''));
            echo json_encode(['ok' => true, 'inserted' => $inserted, 'skipped' => $skipped, 'errors' => $errors]);
            break;
        }

        /* ── Edit record (supervisor atau pembuat) ── */
        case 'edit': {
            $b  = readBody();
            $id = (int)($b['id'] ?? 0);
            if ($id) {
                $rec = qp($pdo, "SELECT created_by FROM pelanggaran WHERE id=:id LIMIT 1", [':id' => $id]);
                $creator = $rec[0]['created_by'] ?? null;
                if (!is_supervisor() && ($me['username'] ?? '') !== $creator) {
                    http_response_code(403); echo json_encode(['error' => 'Akses ditolak — hanya pembuat atau Supervisor']); break;
                }
            }
            $err = validateRecord($b);
            if (!$id)  { echo json_encode(['error' => 'ID tidak valid']); break; }
            if ($err)  { echo json_encode(['error' => $err]); break; }

            if (!empty($b['no_surat'])) {
                $dup = qp($pdo, "SELECT id FROM pelanggaran WHERE no_surat=:ns AND id<>:id LIMIT 1",
                    [':ns' => $b['no_surat'], ':id' => $id]);
                if ($dup) { echo json_encode(['error' => "Nomor surat sudah dipakai (ID #{$dup[0]['id']})"]); break; }
            }

            $params = mapBody($b);
            unset($params[':created_by']);
            $params[':id'] = $id;
            $pdo->prepare("
                UPDATE pelanggaran SET
                  nik=:nik, nama=:nama, jabatan=:jabatan, departemen=:departemen, site=:site,
                  tgl_kejadian=:tgl_kejadian, jam_kejadian=:jam_kejadian,
                  tanggal_pelanggaran=:tanggal_pelanggaran, kategori_pelanggaran=:kategori_pelanggaran,
                  unit=:unit, keterangan=:keterangan, kerusakan=:kerusakan, nilai_kerusakan=:nilai_kerusakan,
                  pasal=:pasal, referensi=:referensi, pelanggaran=:pelanggaran, level_sp=:level_sp,
                  no_surat=:no_surat, status=:status, masa_berlaku=:masa_berlaku,
                  tanggal_berlaku=:tanggal_berlaku, tanggal_habis=:tanggal_habis,
                  tindakan_korektif_atasan=:tindakan_korektif_atasan, tindakan_disiplin=:tindakan_disiplin,
                  catatan=:catatan, nik_atasan=:nik_atasan, nama_atasan=:nama_atasan,
                  jabatan_atasan=:jabatan_atasan, hr_manager=:hr_manager, hr_site=:hr_site
                WHERE id=:id
            ")->execute($params);
            $editNik   = (int)($b['nik'] ?? 0);
            $editLevel = normLevelSP($b['level_sp'] ?? '');
            $editNoSrt = $b['no_surat'] ?? '';
            write_log('pelanggaran', "Edit SP ID#$id — $editLevel NIK $editNik" . ($editNoSrt ? " No.$editNoSrt" : ''));
            echo json_encode(['ok' => true]);
            break;
        }

        /* ── Ubah status (proses ↔ selesai, supervisor only) ── */
        case 'status': {
            if (!is_supervisor()) { http_response_code(403); echo json_encode(['error' => 'Akses ditolak']); break; }
            $b      = readBody();
            $id     = (int)($b['id'] ?? 0);
            $status = in_array($b['status'] ?? '', ['proses','selesai','dibatalkan']) ? $b['status'] : null;
            if (!$id || !$status) { echo json_encode(['error' => 'Parameter tidak valid']); break; }
            $pdo->prepare("UPDATE pelanggaran SET status=:s WHERE id=:id")->execute([':s' => $status, ':id' => $id]);
            write_log('pelanggaran', "Ubah status SP ID#$id → $status");
            echo json_encode(['ok' => true]);
            break;
        }

        /* ── Batalkan SP (abort) — pembuat atau supervisor ── */
        case 'abort': {
            $b  = readBody();
            $id = (int)($b['id'] ?? 0);
            if (!$id) { echo json_encode(['error' => 'ID tidak valid']); break; }
            $rec = qp($pdo, "SELECT created_by FROM pelanggaran WHERE id=:id LIMIT 1", [':id' => $id]);
            if (!$rec) { echo json_encode(['error' => 'Data tidak ditemukan']); break; }
            $creator = $rec[0]['created_by'] ?? null;
            if (!is_supervisor() && ($me['username'] ?? '') !== $creator) {
                http_response_code(403); echo json_encode(['error' => 'Akses ditolak — hanya pembuat atau Supervisor']); break;
            }
            $alasan = trim($b['alasan_batal'] ?? '');
            if (!$alasan) { echo json_encode(['error' => 'Alasan pembatalan wajib diisi']); break; }
            $pdo->prepare("UPDATE pelanggaran SET status='dibatalkan', alasan_batal=:alasan WHERE id=:id")
                ->execute([':alasan' => $alasan, ':id' => $id]);
            write_log('pelanggaran', "Batalkan SP ID#$id — alasan: $alasan");
            echo json_encode(['ok' => true]);
            break;
        }

        /* ── Bersihkan duplikat (supervisor only) ── */
        case 'dedup': {
            if (!is_supervisor()) { http_response_code(403); echo json_encode(['error' => 'Akses ditolak — hanya Supervisor']); break; }

            $deleted = 0;

            /* 1. Dedup by no_surat — keep row with highest id */
            $cnt = $pdo->exec("
                DELETE p1 FROM pelanggaran p1
                INNER JOIN pelanggaran p2 ON p1.no_surat = p2.no_surat
                WHERE p1.no_surat IS NOT NULL AND p1.no_surat != ''
                  AND p1.id < p2.id
            ");
            if ($cnt !== false) $deleted += $cnt;

            /* 2. Dedup by nik+tanggal+level — keep row with highest id */
            $cnt = $pdo->exec("
                DELETE p1 FROM pelanggaran p1
                INNER JOIN pelanggaran p2 ON p1.nik = p2.nik
                  AND p1.tanggal_pelanggaran = p2.tanggal_pelanggaran
                  AND p1.level_sp = p2.level_sp
                WHERE p1.id < p2.id
            ");
            if ($cnt !== false) $deleted += $cnt;

            write_log('admin', "Bersihkan duplikat pelanggaran: $deleted data dihapus");
            echo json_encode(['ok' => true, 'deleted' => $deleted]);
            break;
        }

        /* ── Hapus record (supervisor atau pembuat) ── */
        case 'delete': {
            $b  = readBody();
            $id = (int)($b['id'] ?? $_GET['id'] ?? 0);
            if ($id) {
                $rec = qp($pdo, "SELECT created_by, nik, level_sp, no_surat FROM pelanggaran WHERE id=:id LIMIT 1", [':id' => $id]);
                $creator = $rec[0]['created_by'] ?? null;
                if (!is_supervisor() && ($me['username'] ?? '') !== $creator) {
                    http_response_code(403); echo json_encode(['error' => 'Akses ditolak — hanya pembuat atau Supervisor']); break;
                }
            }
            if (!$id) { echo json_encode(['error' => 'ID tidak valid']); break; }
            // Ambil info sebelum dihapus untuk log
            $delRec = isset($rec[0]) ? $rec[0] : [];
            $pdo->prepare("DELETE FROM sp_panggilan WHERE sp_id=:id")->execute([':id' => $id]);
            $pdo->prepare("DELETE FROM pelanggaran WHERE id=:id")->execute([':id' => $id]);
            $delLevel = $delRec['level_sp'] ?? '';
            $delNik   = $delRec['nik'] ?? '';
            $delNo    = $delRec['no_surat'] ?? '';
            write_log('pelanggaran', "Hapus SP ID#$id — $delLevel NIK $delNik" . ($delNo ? " No.$delNo" : ''));
            echo json_encode(['ok' => true]);
            break;
        }

        /* ── Meta ── */
        case 'meta': {
            echo json_encode([
                'departemen' => array_column(
                    qp(db_master(), "SELECT DISTINCT departemen FROM karyawan WHERE departemen<>'' ORDER BY departemen"),
                    'departemen'
                ),
                'kategori' => ['Absensi','Keselamatan Kerja','Indisipliner','Performa Kerja','Perilaku','Aset Perusahaan','Lain-lain'],
            ]);
            break;
        }

        /* ── Debug (sementara — hapus setelah selesai diagnosa) ── */
        case 'debug': {
            echo json_encode([
                'php'           => PHP_VERSION,
                'migrate_error' => $GLOBALS['_migrate_error'] ?? null,
                'tables'        => array_column(
                    $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_NUM), 0
                ),
                'pelanggaran_cols' => array_column(
                    @$pdo->query("SHOW COLUMNS FROM `pelanggaran`")?->fetchAll() ?? [], 'Field'
                ),
                'pp_count'      => (int)@$pdo->query("SELECT COUNT(*) FROM `peraturan_perusahaan`")?->fetchColumn(),
            ]);
            break;
        }

        default:
            http_response_code(400);
            echo json_encode(['error' => 'Action tidak dikenal: ' . $action]);
    }
} catch (Throwable $e) {
    ob_clean();
    http_response_code(500);
    echo json_encode([
        'error'  => 'Server error: ' . $e->getMessage(),
        'detail' => $e->getFile() . ':' . $e->getLine(),
        'trace'  => substr($e->getTraceAsString(), 0, 600),
    ]);
}
