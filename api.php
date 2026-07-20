<?php
/**
 * API JSON tunggal untuk dashboard absensi.
 * Pemakaian: api.php?action=<nama>&from=YYYY-MM-DD&to=YYYY-MM-DD&dept=...&lokasi=...&shift=...
 */
declare(strict_types=1);

require __DIR__ . '/auth.php';
require_login_api();                     // tolak akses bila belum login
header('Content-Type: application/json; charset=utf-8');

$pdo    = db();
$action = $_GET['action'] ?? '';

/* Kategori yang dihitung sebagai "hadir/masuk" (dipakai inline di query). */
$hadir = "('Masuk Kerja','Dinas','Libur Nasional - Masuk Kerja','Head Office')";

/**
 * Membangun klausa WHERE + parameter dari filter yang dikirim frontend.
 * Mengembalikan [sqlWhere, params]. Alias tabel: a = absensi, k = karyawan.
 */
function buildFilter(): array
{
    $where  = [];
    $params = [];

    if (!empty($_GET['from'])) {
        $where[]          = 'a.tanggal >= :from';
        $params[':from']  = $_GET['from'];
    }
    if (!empty($_GET['to'])) {
        $where[]        = 'a.tanggal <= :to';
        $params[':to']  = $_GET['to'];
    }
    if (!empty($_GET['dept'])) {
        $where[]          = 'k.departemen = :dept';
        $params[':dept']  = $_GET['dept'];
    }
    if (!empty($_GET['lokasi'])) {
        $where[]            = 'k.lokasi = :lokasi';
        $params[':lokasi']  = $_GET['lokasi'];
    }
    if (!empty($_GET['shift'])) {
        $where[]           = 'a.shift = :shift';
        $params[':shift']  = $_GET['shift'];
    }

    $sql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
    return [$sql, $params];
}

function q(PDO $pdo, string $sql, array $params = []): array
{
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

try {
    switch ($action) {

        /* ---- Opsi filter & metadata ---- */
        case 'meta':
            echo json_encode([
                'departemen'      => array_column(q(db_master(), "SELECT DISTINCT departemen FROM karyawan WHERE departemen<>'' ORDER BY departemen"), 'departemen'),
                'lokasi'          => array_column(q($pdo, "SELECT DISTINCT lokasi FROM karyawan WHERE lokasi IS NOT NULL AND lokasi<>'' ORDER BY lokasi"), 'lokasi'),
                'shift'           => array_column(q($pdo, "SELECT DISTINCT shift FROM absensi WHERE shift IS NOT NULL AND shift<>'' ORDER BY shift"), 'shift'),
                'rentang'         => q($pdo, "SELECT MIN(tanggal) AS min_tgl, MAX(tanggal) AS max_tgl FROM absensi")[0] ?? null,
                // Khusus kelola-tipe-karyawan.php: lokasi (sub_area) dari DB MASTER,
                // supaya opsi filter cocok dengan data yang benar-benar tersimpan di
                // tabel itu. Jangan pakai field 'lokasi' di atas untuk ini — sumber
                // datanya database berbeda (operasional, bukan master).
                'lokasi_karyawan' => array_column(q(db_master(), "SELECT DISTINCT sub_area FROM karyawan WHERE sub_area IS NOT NULL AND sub_area<>'' ORDER BY sub_area"), 'sub_area'),
            ]);
            break;

        /* ---- Kelengkapan data per bulan ---- */
        case 'kelengkapan_data':
            echo json_encode(q($pdo, "
                SELECT tahun, bulan, COUNT(*) AS total,
                       MIN(tanggal) AS dari, MAX(tanggal) AS sampai
                FROM absensi
                GROUP BY tahun, bulan
                ORDER BY tahun, bulan"));
            break;

        /* ---- KPI ringkasan ---- */
        case 'kpi': {
            [$w, $p] = buildFilter();
            $row = q($pdo, "
                SELECT
                    COUNT(*)                                                          AS total_record,
                    SUM(a.kategori_absen IN $hadir)                                  AS hadir,
                    SUM(a.kategori_absen = 'Mangkir')                                  AS mangkir,
                    SUM(a.kategori_absen = 'Sakit')                                    AS sakit,
                    SUM(a.kode_absen IN ('CT', 'FB'))                                  AS cuti,
                    SUM(a.kategori_absen = 'Hari Off')                                 AS off,
                    COALESCE(SUM(a.jam_lembur),0)                                      AS total_lembur,
                    ROUND(AVG(a.jam_kerja),2)                                          AS rata_jam_kerja
                FROM absensi a JOIN karyawan k ON a.nik = k.nik $w
            ", $p)[0];
            /* Total karyawan mengikuti filter aktif (departemen/lokasi/shift/tanggal) —
               dihitung dari karyawan unik yang punya record absensi sesuai filter,
               bukan headcount seluruh perusahaan. */
            $row['total_karyawan'] = (int) q($pdo, "
                SELECT COUNT(DISTINCT a.nik) c
                FROM absensi a JOIN karyawan k ON a.nik = k.nik $w
            ", $p)[0]['c'];
            $row['persen_kehadiran'] = $row['total_record'] > 0
                ? round($row['hadir'] / $row['total_record'] * 100, 1) : 0;
            echo json_encode($row);
            break;
        }

        /* ---- Donut: komposisi kategori absen ---- */
        case 'by_kategori': {
            [$w, $p] = buildFilter();
            echo json_encode(q($pdo, "
                SELECT COALESCE(a.kategori_absen,'(Tidak diketahui)') AS label, COUNT(*) AS total
                FROM absensi a JOIN karyawan k ON a.nik=k.nik $w
                GROUP BY a.kategori_absen ORDER BY total DESC", $p));
            break;
        }

        /* ---- Pie: distribusi shift ---- */
        case 'by_shift': {
            [$w, $p] = buildFilter();
            echo json_encode(q($pdo, "
                SELECT CASE WHEN a.shift IS NULL OR a.shift IN ('','-') THEN 'Tanpa Shift' ELSE a.shift END AS label,
                       COUNT(*) AS total
                FROM absensi a JOIN karyawan k ON a.nik=k.nik $w
                GROUP BY label ORDER BY total DESC", $p));
            break;
        }

        /* ---- Bar: status keterlambatan ---- */
        case 'by_keterlambatan': {
            [$w, $p] = buildFilter();
            $extra = $w ? "$w AND a.keterlambatan IS NOT NULL" : "WHERE a.keterlambatan IS NOT NULL";
            echo json_encode(q($pdo, "
                SELECT a.keterlambatan AS label, COUNT(*) AS total
                FROM absensi a JOIN karyawan k ON a.nik=k.nik $extra
                GROUP BY a.keterlambatan ORDER BY total DESC", $p));
            break;
        }

        /* ---- Bar: tingkat kehadiran per departemen ---- */
        case 'attendance_by_dept': {
            [$w, $p] = buildFilter();
            echo json_encode(q($pdo, "
                SELECT k.departemen AS label,
                       COUNT(*) AS total,
                       SUM(a.kategori_absen IN $hadir) AS hadir,
                       ROUND(SUM(a.kategori_absen IN $hadir)/COUNT(*)*100,1) AS persen
                FROM absensi a JOIN karyawan k ON a.nik=k.nik $w
                GROUP BY k.departemen ORDER BY persen DESC", $p));
            break;
        }

        /* ---- Stacked bar: komposisi kategori per departemen ---- */
        case 'kategori_by_dept': {
            [$w, $p] = buildFilter();
            echo json_encode(q($pdo, "
                SELECT k.departemen AS dept, a.kategori_absen AS kategori, COUNT(*) AS total
                FROM absensi a JOIN karyawan k ON a.nik=k.nik $w
                GROUP BY k.departemen, a.kategori_absen
                ORDER BY k.departemen", $p));
            break;
        }

        /* ---- Bar: absenteeism (mangkir + sakit) per departemen ---- */
        case 'absenteeism_by_dept': {
            [$w, $p] = buildFilter();
            echo json_encode(q($pdo, "
                SELECT k.departemen AS label,
                       SUM(a.kategori_absen='Mangkir') AS mangkir,
                       SUM(a.kategori_absen='Sakit')   AS sakit
                FROM absensi a JOIN karyawan k ON a.nik=k.nik $w
                GROUP BY k.departemen
                HAVING SUM(a.kategori_absen='Mangkir') > 0 OR SUM(a.kategori_absen='Sakit') > 0
                ORDER BY SUM(a.kategori_absen='Mangkir') + SUM(a.kategori_absen='Sakit') DESC", $p));
            break;
        }

        /* ---- Bar: kehadiran per lokasi ---- */
        case 'by_lokasi': {
            [$w, $p] = buildFilter();
            echo json_encode(q($pdo, "
                SELECT k.lokasi AS label, COUNT(*) AS total,
                       SUM(a.kategori_absen IN $hadir) AS hadir
                FROM absensi a JOIN karyawan k ON a.nik=k.nik $w
                GROUP BY k.lokasi ORDER BY total DESC", $p));
            break;
        }

        /* ---- Bar: top 10 jabatan ---- */
        case 'top_jabatan': {
            [$w, $p] = buildFilter();
            echo json_encode(q($pdo, "
                SELECT k.jabatan AS label, COUNT(*) AS total
                FROM absensi a JOIN karyawan k ON a.nik=k.nik $w
                GROUP BY k.jabatan ORDER BY total DESC LIMIT 10", $p));
            break;
        }

        /* ---- Bar: total jam lembur per departemen ---- */
        case 'lembur_by_dept': {
            [$w, $p] = buildFilter();
            echo json_encode(q($pdo, "
                SELECT k.departemen AS label, ROUND(COALESCE(SUM(a.jam_lembur),0),2) AS total
                FROM absensi a JOIN karyawan k ON a.nik=k.nik $w
                GROUP BY k.departemen HAVING total>0 ORDER BY total DESC", $p));
            break;
        }

        /* ---- Bar: top 10 karyawan jam kerja terlama ---- */
        case 'top_jamkerja': {
            [$w, $p] = buildFilter();
            $extra = $w ? "$w AND a.jam_kerja IS NOT NULL" : "WHERE a.jam_kerja IS NOT NULL";
            echo json_encode(q($pdo, "
                SELECT k.nik, k.nama AS label, k.departemen AS dept,
                       SUM(a.jam_kerja) AS total,
                       ROUND(AVG(a.jam_kerja), 1) AS rata
                FROM absensi a JOIN karyawan k ON a.nik = k.nik $extra
                GROUP BY a.nik, k.nama, k.departemen
                ORDER BY total DESC LIMIT 10", $p));
            break;
        }

        /* ---- Bar: top 10 karyawan jam lembur ---- */
        case 'top_lembur': {
            [$w, $p] = buildFilter();
            $extra = $w ? "$w AND a.jam_lembur IS NOT NULL" : "WHERE a.jam_lembur IS NOT NULL";
            echo json_encode(q($pdo, "
                SELECT k.nik, k.nama AS label, k.departemen AS dept, ROUND(SUM(a.jam_lembur),2) AS total
                FROM absensi a JOIN karyawan k ON a.nik=k.nik $extra
                GROUP BY a.nik, k.nama, k.departemen
                ORDER BY total DESC LIMIT 10", $p));
            break;
        }

        /* ---- Histogram: distribusi jam kerja ---- */
        case 'jamkerja_hist': {
            [$w, $p] = buildFilter();
            $extra = $w ? "$w AND a.jam_kerja IS NOT NULL" : "WHERE a.jam_kerja IS NOT NULL";
            echo json_encode(q($pdo, "
                SELECT CONCAT(a.jam_kerja,' jam') AS label, COUNT(*) AS total
                FROM absensi a JOIN karyawan k ON a.nik=k.nik $extra
                GROUP BY a.jam_kerja ORDER BY a.jam_kerja", $p));
            break;
        }

        /* ---- Line: tren % kehadiran harian ---- */
        case 'trend_kehadiran': {
            [$w, $p] = buildFilter();
            echo json_encode(q($pdo, "
                SELECT a.tanggal AS label,
                       COUNT(*) AS total,
                       ROUND(SUM(a.kategori_absen IN $hadir)/COUNT(*)*100,1) AS persen
                FROM absensi a JOIN karyawan k ON a.nik=k.nik $w
                GROUP BY a.tanggal ORDER BY a.tanggal", $p));
            break;
        }

        /* ---- Line: tren mangkir & sakit harian ---- */
        case 'trend_absen': {
            [$w, $p] = buildFilter();
            echo json_encode(q($pdo, "
                SELECT a.tanggal AS label,
                       SUM(a.kategori_absen='Mangkir') AS mangkir,
                       SUM(a.kategori_absen='Sakit')   AS sakit,
                       SUM(a.kategori_absen LIKE '%Cuti%') AS cuti
                FROM absensi a JOIN karyawan k ON a.nik=k.nik $w
                GROUP BY a.tanggal ORDER BY a.tanggal", $p));
            break;
        }

        /* ---- Heatmap/bar: kehadiran per hari dalam minggu ---- */
        case 'by_hari': {
            [$w, $p] = buildFilter();
            echo json_encode(q($pdo, "
                SELECT a.hari AS label, COUNT(*) AS total,
                       SUM(a.kategori_absen IN $hadir) AS hadir
                FROM absensi a JOIN karyawan k ON a.nik=k.nik $w
                GROUP BY a.hari
                ORDER BY FIELD(a.hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu')", $p));
            break;
        }

        /* ---- Bar: kehadiran per tanggal kalender (kolom tanggal_ke) ---- */
        case 'by_tanggal_ke': {
            [$w, $p] = buildFilter();
            $extra = $w ? "$w AND a.tanggal_ke IS NOT NULL" : "WHERE a.tanggal_ke IS NOT NULL";
            echo json_encode(q($pdo, "
                SELECT a.tanggal_ke AS label, COUNT(*) AS total,
                       SUM(a.kategori_absen IN $hadir) AS hadir
                FROM absensi a JOIN karyawan k ON a.nik=k.nik $extra
                GROUP BY a.tanggal_ke ORDER BY a.tanggal_ke", $p));
            break;
        }

        /* ---- Top 10 karyawan terbaik — skor bersih ---- */
        /* Positif : OnTime × 1                                    */
        /* Negatif : Alfa×10, Ijin Potong Cuti×3, Terlambat×1,    */
        /*           Sakit×0.5. Ijin Dispensasi DIKECUALIKAN.      */
        case 'top_karyawan_terbaik': {
            [$w, $p] = buildFilter();
            echo json_encode(q($pdo, "
                SELECT k.nama, k.nik, k.departemen, k.lokasi,
                       SUM(a.keterlambatan = 'OnTime')                                               AS ontime,
                       SUM(a.kategori_absen = 'Mangkir')                                             AS alfa,
                       SUM((a.kategori_absen LIKE '%Ijin%' OR a.kategori_absen LIKE '%Izin%')
                           AND a.kategori_absen NOT LIKE '%Dispensasi%')                             AS ijin,
                       SUM(a.keterlambatan LIKE 'Telat%')                                            AS terlambat,
                       SUM(a.kategori_absen = 'Sakit')                                               AS sakit,
                       ROUND(AVG(a.jam_kerja), 1)                                                    AS rata_jamkerja,
                       ROUND(
                         (SUM(a.keterlambatan = 'OnTime') * 1)
                         - (SUM(a.kategori_absen = 'Mangkir') * 10)
                         - (SUM((a.kategori_absen LIKE '%Ijin%' OR a.kategori_absen LIKE '%Izin%')
                             AND a.kategori_absen NOT LIKE '%Dispensasi%') * 3)
                         - (SUM(a.keterlambatan LIKE 'Telat%') * 1)
                         - (SUM(a.kategori_absen = 'Sakit') * 0.5)
                       , 1)                                                                          AS skor
                FROM absensi a JOIN karyawan k ON a.nik = k.nik $w
                GROUP BY a.nik, k.nama, k.departemen, k.lokasi
                ORDER BY skor DESC, ontime DESC
                LIMIT 10", $p));
            break;
        }

        /* ---- Top 10 karyawan absensi terburuk — sistem poin ---- */
        /* Bobot: Alfa=10, Ijin=3, Terlambat=1, Sakit=0.5          */
        /* Ijin Dispensasi DIKECUALIKAN (diizinkan perusahaan)     */
        case 'top_absensi_terburuk': {
            [$w, $p] = buildFilter();
            echo json_encode(q($pdo, "
                SELECT k.nama, k.nik, k.departemen, k.lokasi,
                       SUM(a.kategori_absen = 'Mangkir')                                         AS alfa,
                       SUM((a.kategori_absen LIKE '%Ijin%' OR a.kategori_absen LIKE '%Izin%')
                           AND a.kategori_absen NOT LIKE '%Dispensasi%')                         AS ijin,
                       SUM(a.keterlambatan LIKE 'Telat%')                                        AS terlambat,
                       SUM(a.kategori_absen = 'Sakit')                                           AS sakit,
                       ROUND(
                         (SUM(a.kategori_absen = 'Mangkir') * 10)
                         + (SUM((a.kategori_absen LIKE '%Ijin%' OR a.kategori_absen LIKE '%Izin%')
                           AND a.kategori_absen NOT LIKE '%Dispensasi%') * 3)
                         + (SUM(a.keterlambatan LIKE 'Telat%') * 1)
                         + (SUM(a.kategori_absen = 'Sakit') * 0.5)
                       , 1)                                                                       AS skor
                FROM absensi a JOIN karyawan k ON a.nik = k.nik $w
                GROUP BY a.nik, k.nama, k.departemen, k.lokasi
                HAVING skor > 0
                ORDER BY skor DESC, alfa DESC
                LIMIT 10", $p));
            break;
        }

        /* ---- Cek Record Absensi Multi-NIK ---- */
        /* GET params:                                                          */
        /*   niks  : NIK dipisah koma/newline/spasi/titik koma               */
        /*   from  : YYYY-MM-DD (opsional)                                    */
        /*   to    : YYYY-MM-DD (opsional)                                    */
        /*   cats  : JSON array of keys: alpa|ijin|sakit|telat (opsional)    */
        case 'cek_record_multi': {
            $niks_raw = trim((string)($_GET['niks'] ?? ''));
            if ($niks_raw === '') {
                echo json_encode(['error' => 'NIK kosong']);
                break;
            }

            $niks_arr = preg_split('/[\s,;]+/', $niks_raw, -1, PREG_SPLIT_NO_EMPTY);
            $niks = array_values(array_unique(array_filter(array_map('intval', $niks_arr))));
            if (empty($niks)) { echo json_encode(['error' => 'Tidak ada NIK valid']); break; }
            if (count($niks) > 300) { echo json_encode(['error' => 'Maksimal 300 NIK per pengecekan']); break; }

            $from = trim((string)($_GET['from'] ?? ''));
            $to   = trim((string)($_GET['to']   ?? ''));

            /* Peta kategori → kondisi SQL */
            $cat_map = [
                'alpa'  => "a.kategori_absen = 'Mangkir'",
                'ijin'  => "((a.kategori_absen LIKE '%Ijin%' OR a.kategori_absen LIKE '%Izin%') AND a.kategori_absen NOT LIKE '%Dispensasi%')",
                'sakit' => "a.kategori_absen = 'Sakit'",
                'telat' => "(a.keterlambatan LIKE 'Telat%' OR a.keterlambatan LIKE '%Pulang Cepat%')",
                'off'   => "a.kategori_absen = 'Hari Off'",
                'cuti'  => "a.kode_absen IN ('FB', 'CT')",
            ];

            $cats_req = json_decode((string)($_GET['cats'] ?? 'null'), true);
            if (!is_array($cats_req) || empty($cats_req)) {
                $cats_req = ['alpa', 'ijin', 'sakit', 'telat'];
            }
            $cats_valid = array_values(array_intersect($cats_req, array_keys($cat_map)));
            if (empty($cats_valid)) $cats_valid = array_keys($cat_map);

            /* Named params untuk NIK IN clause */
            $nik_named  = [];
            $nik_params = [];
            foreach ($niks as $i => $nik) {
                $key = ":nik$i";
                $nik_named[]   = $key;
                $nik_params[$key] = $nik;
            }
            $nik_in = implode(',', $nik_named);

            $p       = $nik_params;
            $date_w  = '';
            if ($from !== '') { $date_w .= ' AND a.tanggal >= :from'; $p[':from'] = $from; }
            if ($to   !== '') { $date_w .= ' AND a.tanggal <= :to';   $p[':to']   = $to;   }

            /* Summary: hitung semua kategori sekaligus */
            $summary = q($pdo, "
                SELECT k.nik, k.nama, k.departemen, k.lokasi, k.jabatan,
                       SUM({$cat_map['alpa']})  AS alpa,
                       SUM({$cat_map['ijin']})  AS ijin,
                       SUM({$cat_map['sakit']}) AS sakit,
                       SUM({$cat_map['telat']}) AS telat,
                       SUM({$cat_map['off']})   AS off,
                       SUM({$cat_map['cuti']})  AS cuti,
                       COUNT(*) AS total_record
                FROM absensi a JOIN karyawan k ON a.nik = k.nik
                WHERE a.nik IN ($nik_in) $date_w
                GROUP BY k.nik, k.nama, k.departemen, k.lokasi, k.jabatan
                ORDER BY k.nama
            ", $p);

            /* Detail: record yang cocok dengan salah satu kategori yang dipilih */
            $cat_conditions = array_map(fn($c) => $cat_map[$c], $cats_valid);
            $cat_where = '(' . implode(' OR ', $cat_conditions) . ')';

            $detail = q($pdo, "
                SELECT a.tanggal, a.hari, k.nik, k.nama, k.departemen, k.lokasi, k.jabatan,
                       a.kode_absen, a.shift, a.kategori_absen, a.keterlambatan,
                       a.jam_kerja, a.jam_lembur
                FROM absensi a JOIN karyawan k ON a.nik = k.nik
                WHERE a.nik IN ($nik_in) $date_w AND $cat_where
                ORDER BY k.nama, a.tanggal
            ", $p);

            /* NIK yang tidak ada di tabel karyawan */
            $found_rows = q(db_master(), "SELECT nik FROM karyawan WHERE nik IN ($nik_in)", $nik_params);
            $found_set  = array_map('intval', array_column($found_rows, 'nik'));
            $not_found  = array_values(array_diff($niks, $found_set));

            echo json_encode([
                'summary'   => $summary,
                'detail'    => $detail,
                'not_found' => $not_found,
                'cats'      => $cats_valid,
                'period'    => ['from' => $from, 'to' => $to],
            ]);
            break;
        }

        /* ---- Riwayat impor ---- */
        case 'import_log':
            echo json_encode(q($pdo, "
                SELECT file_name, periode_dari, periode_sd, total_baris, durasi_detik, imported_at
                FROM import_log ORDER BY imported_at DESC LIMIT 50"));
            break;

        /* ---- List karyawan Alfa (Mangkir) ---- */
        case 'list_alfa': {
            [$w, $p] = buildFilter();
            $extra = $w ? "$w AND a.kategori_absen = 'Mangkir'" : "WHERE a.kategori_absen = 'Mangkir'";
            echo json_encode(q($pdo, "
                SELECT k.nama, k.nik, k.departemen, k.lokasi,
                       COUNT(*) AS jumlah,
                       GROUP_CONCAT(a.tanggal ORDER BY a.tanggal SEPARATOR ', ') AS tanggal_list
                FROM absensi a JOIN karyawan k ON a.nik = k.nik $extra
                GROUP BY a.nik, k.nama, k.departemen, k.lokasi
                ORDER BY jumlah DESC, k.nama", $p));
            break;
        }

        /* ---- List karyawan Terlambat ---- */
        case 'list_telat': {
            [$w, $p] = buildFilter();
            $extra = $w ? "$w AND a.keterlambatan LIKE 'Telat%'" : "WHERE a.keterlambatan LIKE 'Telat%'";
            /* Agregasi 2 tingkat: level dalam hitung per (karyawan, jenis keterlambatan)
               supaya bisa ditampilkan ringkasan "Telat 30 Menit: 3x, Telat 1 Jam: 2x". */
            echo json_encode(q($pdo, "
                SELECT nik, nama, departemen, lokasi,
                       SUM(cnt) AS jumlah,
                       GROUP_CONCAT(CONCAT(keterlambatan, ': ', cnt, 'x') ORDER BY cnt DESC SEPARATOR ', ') AS jenis_list,
                       GROUP_CONCAT(tgl_list ORDER BY cnt DESC SEPARATOR ', ') AS tanggal_list
                FROM (
                    SELECT k.nik, k.nama, k.departemen, k.lokasi, a.keterlambatan,
                           COUNT(*) AS cnt,
                           GROUP_CONCAT(a.tanggal ORDER BY a.tanggal SEPARATOR ', ') AS tgl_list
                    FROM absensi a JOIN karyawan k ON a.nik = k.nik $extra
                    GROUP BY k.nik, k.nama, k.departemen, k.lokasi, a.keterlambatan
                ) t
                GROUP BY nik, nama, departemen, lokasi
                ORDER BY jumlah DESC, nama", $p));
            break;
        }

        /* ---- Tabel drill-down karyawan ---- */
        case 'detail': {
            [$w, $p] = buildFilter();
            if (!empty($_GET['cari'])) {
                $w   = $w ? "$w AND (k.nama LIKE :cari OR a.nik LIKE :cari)" : "WHERE (k.nama LIKE :cari OR a.nik LIKE :cari)";
                $p[':cari'] = '%' . $_GET['cari'] . '%';
            }
            $limit  = min(500, max(10, (int) ($_GET['limit'] ?? 100)));
            echo json_encode(q($pdo, "
                SELECT a.tanggal, a.nik, k.nama, k.departemen, k.lokasi, k.jabatan,
                       a.kode_absen, a.shift, a.kategori_absen, a.jam_kerja, a.keterlambatan, a.jam_lembur
                FROM absensi a JOIN karyawan k ON a.nik=k.nik $w
                ORDER BY a.tanggal DESC, k.nama LIMIT $limit", $p));
            break;
        }

        /* ---- Cari karyawan (autocomplete) ---- */
        case 'search_karyawan': {
            $cari = trim((string) ($_GET['cari'] ?? ''));
            if ($cari === '') { echo json_encode([]); break; }
            try {
                echo json_encode(q(db_master(), "
                    SELECT nik, nama, jabatan, departemen, sub_area
                    FROM karyawan
                    WHERE nama LIKE :c1 OR CAST(nik AS CHAR) LIKE :c2
                    ORDER BY nama LIMIT 20", [':c1' => "%$cari%", ':c2' => "%$cari%"]));
            } catch (Throwable $e) {
                echo json_encode(['error' => 'DB master tidak tersedia: ' . $e->getMessage()]);
            }
            break;
        }

        /* ---- Statistik 1 karyawan + range tanggal sendiri ---- */
        case 'karyawan_stats': {
            $nik = (int) ($_GET['nik'] ?? 0);
            if (!$nik) { echo json_encode(['error' => 'NIK kosong']); break; }

            $w = 'WHERE a.nik = :nik';
            $p = [':nik' => $nik];
            if (!empty($_GET['from'])) { $w .= ' AND a.tanggal >= :from'; $p[':from'] = $_GET['from']; }
            if (!empty($_GET['to']))   { $w .= ' AND a.tanggal <= :to';   $p[':to']   = $_GET['to']; }

            $info = q(db_master(), "
                SELECT nik, nama, jabatan, departemen, sub_area
                FROM karyawan WHERE nik = :nik", [':nik' => $nik])[0] ?? null;

            $kpi = q($pdo, "
                SELECT COUNT(*) AS total_hari,
                       SUM(a.kategori_absen IN $hadir)     AS hadir,
                       SUM(a.kategori_absen='Mangkir')     AS mangkir,
                       SUM(a.kategori_absen='Sakit')       AS sakit,
                       SUM(a.kode_absen IN ('CT','FB'))    AS cuti,
                       SUM(a.kategori_absen='Hari Off')    AS off,
                       SUM(a.keterlambatan LIKE 'Telat%')  AS telat,
                       COALESCE(SUM(a.jam_kerja),0)        AS total_jam_kerja,
                       COALESCE(SUM(a.jam_lembur),0)       AS total_lembur,
                       ROUND(AVG(a.jam_kerja),2)           AS rata_jam_kerja
                FROM absensi a $w", $p)[0];
            $kpi['persen_kehadiran'] = $kpi['total_hari'] > 0
                ? round($kpi['hadir'] / $kpi['total_hari'] * 100, 1) : 0;

            $kategori = q($pdo, "
                SELECT COALESCE(a.kategori_absen,'(Tidak diketahui)') AS label, COUNT(*) AS total
                FROM absensi a $w GROUP BY a.kategori_absen ORDER BY total DESC", $p);

            $timeline = q($pdo, "
                SELECT a.tanggal, a.hari, a.kode_absen, a.shift, a.kategori_absen,
                       a.jam_kerja, a.keterlambatan, a.jam_lembur
                FROM absensi a $w ORDER BY a.tanggal", $p);

            echo json_encode(compact('info', 'kpi', 'kategori', 'timeline'));
            break;
        }

        /* ---- Migration: tambah kolom tipe & sistem cuti di master ---- */
        case 'migrate_tipe_karyawan': {
            try {
                $master = db_master();
                // Cek kolom tipe_karyawan
                $cols = array_column($master->query("SHOW COLUMNS FROM karyawan")->fetchAll(PDO::FETCH_ASSOC), 'Field');
                if (!in_array('tipe_karyawan', $cols)) {
                    $master->exec("ALTER TABLE karyawan ADD COLUMN tipe_karyawan ENUM('Lokal','Non-Lokal') DEFAULT NULL");
                }
                if (!in_array('sistem_cuti', $cols)) {
                    $master->exec("ALTER TABLE karyawan ADD COLUMN sistem_cuti ENUM('CT','FB') DEFAULT NULL");
                }
                echo json_encode(['ok' => true]);
            } catch (Exception $e) {
                echo json_encode(['error' => $e->getMessage()]);
            }
            break;
        }

        /* ---- Kelola tipe karyawan: list ---- */
        case 'tipe_karyawan_list': {
            try {
                $master = db_master();
                $dept   = trim((string)($_GET['dept']   ?? ''));
                $lokasi = trim((string)($_GET['lokasi'] ?? ''));
                $q      = trim((string)($_GET['q']      ?? ''));
                $tipe   = trim((string)($_GET['tipe']   ?? ''));
                $sc     = trim((string)($_GET['sc']     ?? ''));
                $offset = max(0, (int)($_GET['offset'] ?? 0));
                $limit  = 500;

                // Filter dasar (dept + lokasi + pencarian) — dipakai untuk breakdown
                // stat agar kartu Lokal/Non-Lokal/CT/FB/Kosong tetap utuh apa pun
                // quick filter Tipe/Sistem Cuti yang aktif.
                $where = [];
                $p     = [];
                if ($dept   !== '') { $where[] = 'departemen = :dept';   $p[':dept']   = $dept; }
                if ($lokasi !== '') { $where[] = 'sub_area = :lokasi';   $p[':lokasi'] = $lokasi; }
                if ($q      !== '') { $where[] = '(nama LIKE :q1 OR nik LIKE :q2)'; $p[':q1'] = "%$q%"; $p[':q2'] = "%$q%"; }
                $wBase = $where ? 'WHERE ' . implode(' AND ', $where) : '';

                // Filter baris yang benar-benar ditampilkan: dasar + quick filter
                // Tipe/Sistem Cuti. Ini WAJIB dijalankan di server (bukan di
                // JS/client) karena hanya 500 baris pertama yang dikirim ke
                // browser — kalau difilter di client saja, karyawan yang
                // "belum diisi" tapi berada di luar 500 baris pertama tidak
                // akan pernah ketemu meski stat bar bilang jumlahnya > 0.
                $whereRows = $where;
                $pRows     = $p;
                if ($tipe === '__EMPTY__') {
                    $whereRows[] = 'tipe_karyawan IS NULL';
                } elseif ($tipe !== '') {
                    $whereRows[] = 'tipe_karyawan = :tipe';
                    $pRows[':tipe'] = $tipe;
                }
                if ($sc === '__EMPTY__') {
                    $whereRows[] = 'sistem_cuti IS NULL';
                } elseif ($sc !== '') {
                    $whereRows[] = 'sistem_cuti = :sc';
                    $pRows[':sc'] = $sc;
                }
                $wRows = $whereRows ? 'WHERE ' . implode(' AND ', $whereRows) : '';

                // Breakdown & total (tanpa LIMIT, tanpa quick filter) untuk stat bar
                $totals = q($master, "SELECT
                    COUNT(*)                                        AS total,
                    SUM(tipe_karyawan = 'Lokal')                   AS lokal,
                    SUM(tipe_karyawan = 'Non-Lokal')               AS non_lokal,
                    SUM(sistem_cuti = 'CT')                        AS ct,
                    SUM(sistem_cuti = 'FB')                        AS fb,
                    SUM(tipe_karyawan IS NULL OR sistem_cuti IS NULL) AS kosong,
                    SUM(sistem_cuti IS NULL)                       AS sc_kosong
                    FROM karyawan $wBase", $p)[0];

                // Total baris yang cocok dengan quick filter (untuk hint "menampilkan X dari Y")
                $totals['filtered_total'] = (int) q($master,
                    "SELECT COUNT(*) AS c FROM karyawan $wRows", $pRows)[0]['c'];

                $rows = q($master, "SELECT nik, nama, departemen, sub_area AS lokasi, jabatan,
                    tipe_karyawan, sistem_cuti FROM karyawan $wRows ORDER BY nama
                    LIMIT $limit OFFSET $offset", $pRows);

                echo json_encode(['rows' => $rows, 'totals' => $totals]);
            } catch (Exception $e) {
                echo json_encode(['error' => $e->getMessage()]);
            }
            break;
        }

        /* ---- Kelola tipe karyawan: save (POST) ---- */
        case 'tipe_karyawan_save': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                echo json_encode(['error' => 'POST only']); break;
            }
            $body = json_decode(file_get_contents('php://input'), true);
            $updates = $body['updates'] ?? [];
            if (empty($updates)) { echo json_encode(['ok' => true, 'updated' => 0]); break; }
            try {
                $master = db_master();
                $stmt   = $master->prepare(
                    "UPDATE karyawan SET tipe_karyawan = :tipe, sistem_cuti = :sc WHERE nik = :nik"
                );
                $count = 0;
                foreach ($updates as $u) {
                    $tipe = in_array($u['tipe'] ?? '', ['Lokal','Non-Lokal']) ? $u['tipe'] : null;
                    $sc   = in_array($u['sc']   ?? '', ['CT','FB'])           ? $u['sc']   : null;
                    $stmt->execute([':tipe' => $tipe, ':sc' => $sc, ':nik' => (int)$u['nik']]);
                    $count++;
                }
                echo json_encode(['ok' => true, 'updated' => $count]);
            } catch (Exception $e) {
                echo json_encode(['error' => $e->getMessage()]);
            }
            break;
        }

        /* ---- Histori CT per NIK per periode ---- */
        case 'ct_history': {
            $nik   = (int)($_GET['nik']  ?? 0);
            $dari  = trim((string)($_GET['dari'] ?? ''));
            $sd    = trim((string)($_GET['sd']   ?? ''));
            if (!$nik) { echo json_encode(['error' => 'NIK kosong']); break; }
            $w = 'WHERE a.nik = :nik AND a.kode_absen = :kode';
            $p = [':nik' => $nik, ':kode' => 'CT'];
            if ($dari) { $w .= ' AND a.tanggal >= :dari'; $p[':dari'] = $dari; }
            if ($sd)   { $w .= ' AND a.tanggal <= :sd';   $p[':sd']   = $sd;   }
            $rows = q($pdo, "SELECT a.tanggal, a.hari, a.kode_absen, a.shift,
                a.deskripsi_absen, a.kategori_absen
                FROM absensi a $w ORDER BY a.tanggal", $p);
            echo json_encode($rows);
            break;
        }

        /* ---- Sisa Cuti CT ---- */
        case 'sisa_cuti': {
            $niks_raw = trim((string)($_GET['niks'] ?? ''));
            if ($niks_raw === '') { echo json_encode(['error' => 'NIK kosong']); break; }

            $niks = array_values(array_unique(array_filter(
                array_map('intval', preg_split('/[\s,;]+/', $niks_raw)),
                fn($n) => $n > 0
            )));

            $nik_named = []; $nik_params = [];
            foreach ($niks as $i => $nik) {
                $key = ":nik$i"; $nik_named[] = $key; $nik_params[$key] = $nik;
            }
            $nik_in = implode(',', $nik_named);

            try {
                $master = db_master();
                // Ambil data karyawan + tmk + tipe + sistem_cuti
                $karyawan = q($master,
                    "SELECT nik, nama, departemen, sub_area AS lokasi, jabatan, tmk, tipe_karyawan, sistem_cuti
                     FROM karyawan WHERE nik IN ($nik_in)", $nik_params);

                $today  = new DateTime('today');
                $result = [];
                $not_found = array_diff($niks, array_map(fn($r) => (int)$r['nik'], $karyawan));

                /* ── Pass 1: hitung periode & akrual per karyawan CT (tanpa query absensi dulu) ── */
                $employees = [];   // urutan asli, dipakai di Pass 3 supaya urutan tampilan tetap
                $ctNiks    = [];
                $globalMin = null; $globalMax = null;

                foreach ($karyawan as $k) {
                    // Hanya CT
                    if (($k['sistem_cuti'] ?? '') !== 'CT') continue;

                    $tmk = $k['tmk'] ? new DateTime($k['tmk']) : null;
                    if (!$tmk) continue;

                    // Total masa kerja presisi kalender (DateInterval), bukan lagi (int)(hari/30)
                    $diffTotal  = $tmk->diff($today);
                    $totalBulan = $diffTotal->y * 12 + $diffTotal->m;

                    if ($totalBulan < 12) {
                        // Belum genap 1 tahun
                        $employees[] = ['k' => $k, 'belum_berhak' => true, 'totalBulan' => $totalBulan];
                        continue;
                    }

                    // Hitung anniversary period yang sedang berjalan
                    $anniv = clone $tmk;
                    while (true) {
                        $nextAnniv = clone $anniv;
                        $nextAnniv->modify('+1 year');
                        if ($nextAnniv > $today) break;
                        $anniv = $nextAnniv;
                    }
                    $periodeSD   = clone $anniv; $periodeSD->modify('+1 year')->modify('-1 day');
                    $expiredBaru = clone $periodeSD; $expiredBaru->modify('+3 months');

                    // Periode sebelumnya — dipakai untuk grace period 3 bulan
                    $annivLama     = clone $anniv; $annivLama->modify('-1 year');
                    $periodeSDLama = clone $anniv; $periodeSDLama->modify('-1 day');
                    $expiredLama   = clone $periodeSDLama; $expiredLama->modify('+3 months');
                    $graceActive   = ($today <= $expiredLama);

                    $jatahMax = ($k['tipe_karyawan'] === 'Non-Lokal') ? 16 : 12;

                    // Akrual bulanan: kredit periode berjalan = min(bulan sejak anniversary, jatah maksimal)
                    $diffBerjalan  = $anniv->diff($today);
                    $bulanBerjalan = $diffBerjalan->y * 12 + $diffBerjalan->m;
                    $kreditBaru    = min($bulanBerjalan, $jatahMax);

                    $nikVal = (int)$k['nik'];
                    $employees[] = [
                        'k'             => $k,
                        'belum_berhak'  => false,
                        'totalBulan'    => $totalBulan,
                        'nik'           => $nikVal,
                        'anniv'         => $anniv->format('Y-m-d'),
                        'periodeSD'     => $periodeSD->format('Y-m-d'),
                        'expiredBaru'   => $expiredBaru->format('Y-m-d'),
                        'annivLama'     => $annivLama->format('Y-m-d'),
                        'periodeSDLama' => $periodeSDLama->format('Y-m-d'),
                        'expiredLama'   => $expiredLama->format('Y-m-d'),
                        'graceActive'   => $graceActive,
                        'jatahMax'      => $jatahMax,
                        'kreditBaru'    => $kreditBaru,
                    ];

                    $ctNiks[] = $nikVal;
                    $lo = $graceActive ? $annivLama : $anniv;
                    if ($globalMin === null || $lo < $globalMin) $globalMin = $lo;
                    if ($globalMax === null || $periodeSD > $globalMax) $globalMax = $periodeSD;
                }

                /* ── Pass 2: satu query batch untuk semua CT — ganti N query per-nik jadi 1 query total ── */
                $ctByNik = [];
                if ($ctNiks) {
                    $ctNamed = []; $ctParams = [];
                    foreach (array_values(array_unique($ctNiks)) as $i => $nv) {
                        $key = ":ctnik$i"; $ctNamed[] = $key; $ctParams[$key] = $nv;
                    }
                    $ctParams[':dmin'] = $globalMin->format('Y-m-d');
                    $ctParams[':dmax'] = $globalMax->format('Y-m-d');
                    $ctRows = q($pdo,
                        "SELECT nik, tanggal FROM absensi
                         WHERE nik IN (" . implode(',', $ctNamed) . ")
                           AND kode_absen = 'CT'
                           AND tanggal BETWEEN :dmin AND :dmax",
                        $ctParams
                    );
                    foreach ($ctRows as $r) {
                        $ctByNik[(int)$r['nik']][] = $r['tanggal'];
                    }
                }

                $countInRange = function(array $dates, string $dari, string $sd): int {
                    $n = 0;
                    foreach ($dates as $d) { if ($d >= $dari && $d <= $sd) $n++; }
                    return $n;
                };

                /* ── Pass 3: susun baris hasil (urutan sama seperti input; grace + berjalan tampil terpisah) ── */
                $todayStr = $today->format('Y-m-d');
                foreach ($employees as $e) {
                    $k = $e['k'];

                    if ($e['belum_berhak']) {
                        $result[] = array_merge($k, [
                            'status'       => 'belum_berhak',
                            'periode_tipe' => null,
                            'masa_kerja'   => $e['totalBulan'],
                            'periode_dari' => null,
                            'periode_sd'   => null,
                            'jatah'        => 0,
                            'terpakai'     => 0,
                            'sisa'         => 0,
                            'expired'      => null,
                        ]);
                        continue;
                    }

                    $tanggals = $ctByNik[$e['nik']] ?? [];

                    // Baris "grace" (sisa periode lalu) — hanya tampil kalau masih dalam masa tenggang 3 bulan
                    if ($e['graceActive']) {
                        $terpakaiLama = $countInRange($tanggals, $e['annivLama'], $e['periodeSDLama']);
                        $sisaLama     = $e['jatahMax'] - $terpakaiLama;
                        $result[] = array_merge($k, [
                            'status'       => 'aktif',
                            'periode_tipe' => 'grace',
                            'masa_kerja'   => $e['totalBulan'],
                            'periode_dari' => $e['annivLama'],
                            'periode_sd'   => $e['periodeSDLama'],
                            'jatah'        => $e['jatahMax'],
                            'terpakai'     => $terpakaiLama,
                            'sisa'         => $sisaLama,
                            'expired'      => $e['expiredLama'],
                        ]);
                    }

                    // Baris periode berjalan (akrual bulanan)
                    $terpakaiBaru = $countInRange($tanggals, $e['anniv'], $e['periodeSD']);
                    $sisaBaru     = $e['kreditBaru'] - $terpakaiBaru;
                    $statusExp    = ($e['expiredBaru'] < $todayStr) ? 'expired' : 'aktif';

                    $result[] = array_merge($k, [
                        'status'       => $statusExp,
                        'periode_tipe' => 'berjalan',
                        'masa_kerja'   => $e['totalBulan'],
                        'periode_dari' => $e['anniv'],
                        'periode_sd'   => $e['periodeSD'],
                        'jatah'        => $e['kreditBaru'],
                        'jatah_penuh'  => $e['jatahMax'],
                        'terpakai'     => $terpakaiBaru,
                        'sisa'         => $sisaBaru,
                        'expired'      => $e['expiredBaru'],
                    ]);
                }

                echo json_encode([
                    'result'    => $result,
                    'not_found' => array_values($not_found),
                ]);
            } catch (Exception $e) {
                echo json_encode(['error' => $e->getMessage()]);
            }
            break;
        }

        /* ---- Search karyawan untuk kalkulator pesangon ---- */
        case 'karyawan_search': {
            $q     = trim((string)($_GET['q'] ?? ''));
            $limit = min(20, max(1, (int)($_GET['limit'] ?? 15)));
            if (strlen($q) < 2) { echo json_encode([]); break; }
            $rows = q(db_master(),
                "SELECT nik, nama, jabatan, departemen, sub_area AS lokasi, tmk
                 FROM karyawan
                 WHERE nama LIKE :q1 OR CAST(nik AS CHAR) LIKE :q2
                 ORDER BY nama LIMIT $limit",
                [':q1' => "%$q%", ':q2' => "%$q%"]
            );
            echo json_encode($rows);
            break;
        }

        /* ---- Ping: perpanjang sesi (dipanggil client setiap ada aktivitas) ---- */
        case 'ping':
            echo json_encode(['ok' => true, 'time' => time()]);
            break;

        default:
            http_response_code(400);
            echo json_encode(['error' => 'Action tidak dikenal', 'action' => $action]);
    } // end switch
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
