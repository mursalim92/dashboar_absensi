<?php
/* Load autoloader — coba project vendor dulu, fallback ke home vendor */
require __DIR__ . '/vendor/autoload.php';
if (!class_exists('Dompdf\Dompdf')) {
    // Composer dijalankan di ~, coba beberapa kemungkinan lokasi home vendor
    $homeDir = posix_getpwuid(posix_getuid())['dir'] ?? ('/home/' . get_current_user());
    $candidates = [
        $homeDir . '/vendor/autoload.php',
        dirname(__DIR__) . '/vendor/autoload.php',
        dirname(dirname(__DIR__)) . '/vendor/autoload.php',
    ];
    foreach ($candidates as $path) {
        if (file_exists($path)) { require $path; break; }
    }
}
use Dompdf\Dompdf;
use Dompdf\Options;

require __DIR__ . '/auth.php';
require_login();
$me = current_user();

/* ═══════════════════════════════════════════════════════════
   SERVER-SIDE PDF EXPORT  (POST action=export_pdf)
   Menggunakan Dompdf — single-file approach
═══════════════════════════════════════════════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'export_pdf') {

    $pdo = db();

    /* ── Parse & validasi input ─────────────────────────── */
    $niks_raw = trim((string)($_POST['niks']    ?? ''));
    $from     = trim((string)($_POST['from']    ?? ''));
    $to       = trim((string)($_POST['to']      ?? ''));
    $cats_raw = trim((string)($_POST['cats']    ?? ''));
    $periode  = strip_tags((string)($_POST['periode']  ?? ''));
    $me_nama  = strip_tags((string)($_POST['me_nama']  ?? ($me['nama'] ?? '')));

    $niks_arr = preg_split('/[\s,;]+/', $niks_raw, -1, PREG_SPLIT_NO_EMPTY);
    $niks     = array_values(array_unique(array_filter(array_map('intval', $niks_arr))));
    if (empty($niks)) { http_response_code(400); echo 'NIK kosong atau tidak valid'; exit; }

    $cat_map = [
        'alpa'  => "a.kategori_absen = 'Mangkir'",
        'ijin'  => "((a.kategori_absen LIKE '%Ijin%' OR a.kategori_absen LIKE '%Izin%') AND a.kategori_absen NOT LIKE '%Dispensasi%')",
        'sakit' => "a.kategori_absen = 'Sakit'",
        'telat' => "(a.keterlambatan LIKE 'Telat%' OR a.keterlambatan LIKE '%Pulang Cepat%')",
        'off'   => "a.kategori_absen = 'Hari Off'",
        'cuti'  => "a.kode_absen IN ('FB', 'CT')",
    ];
    $cat_labels_php = [
        'alpa' => 'Mangkir', 'ijin' => 'Ijin', 'sakit' => 'Sakit',
        'telat' => 'Terlambat', 'off' => 'Hari Off', 'cuti' => 'Cuti',
    ];

    $cats_req   = json_decode($cats_raw, true);
    if (!is_array($cats_req) || empty($cats_req)) $cats_req = ['alpa', 'ijin', 'sakit', 'telat'];
    $cats_valid = array_values(array_intersect($cats_req, array_keys($cat_map)));
    if (empty($cats_valid)) $cats_valid = ['alpa', 'ijin', 'sakit', 'telat'];

    /* ── Named params untuk NIK IN ─────────────────────── */
    $nik_named = $nik_params = [];
    foreach ($niks as $i => $nik) {
        $key = ":nik$i";
        $nik_named[]      = $key;
        $nik_params[$key] = $nik;
    }
    $nik_in = implode(',', $nik_named);
    $p      = $nik_params;
    $date_w = '';
    if ($from !== '') { $date_w .= ' AND a.tanggal >= :from'; $p[':from'] = $from; }
    if ($to   !== '') { $date_w .= ' AND a.tanggal <= :to';   $p[':to']   = $to;   }

    /* ── Helper query ───────────────────────────────────── */
    $qFn = function(string $sql, array $params = []) use ($pdo): array {
        $st = $pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    };

    /* ── Query ringkasan ────────────────────────────────── */
    $summary_rows = $qFn("
        SELECT k.nik, k.nama, k.departemen, k.lokasi, k.jabatan,
               SUM({$cat_map['alpa']})  AS alpa,
               SUM({$cat_map['ijin']})  AS ijin,
               SUM({$cat_map['sakit']}) AS sakit,
               SUM({$cat_map['telat']}) AS telat,
               SUM({$cat_map['off']})   AS off,
               SUM({$cat_map['cuti']})  AS cuti
        FROM absensi a JOIN karyawan k ON a.nik = k.nik
        WHERE a.nik IN ($nik_in) $date_w
        GROUP BY k.nik, k.nama, k.departemen, k.lokasi, k.jabatan
        ORDER BY k.nama
    ", $p);

    /* ── Query detail ───────────────────────────────────── */
    $cat_where   = '(' . implode(' OR ', array_map(fn($c) => $cat_map[$c], $cats_valid)) . ')';
    $detail_rows = $qFn("
        SELECT a.tanggal, a.hari, k.nik, k.nama, k.departemen, k.lokasi, k.jabatan,
               a.shift, a.kategori_absen, a.keterlambatan
        FROM absensi a JOIN karyawan k ON a.nik = k.nik
        WHERE a.nik IN ($nik_in) $date_w AND $cat_where
        ORDER BY k.nik, a.tanggal
    ", $p);

    /* ── Query pelanggaran ──────────────────────────────── */
    $sp_rows = $qFn("
        SELECT v.nik, v.tanggal_pelanggaran, v.level_sp, v.no_surat,
               v.kategori_pelanggaran, v.keterangan, v.status, v.tanggal_habis
        FROM pelanggaran v
        WHERE v.nik IN ($nik_in)
        ORDER BY v.nik, v.tanggal_pelanggaran DESC
    ", $nik_params);

    /* ── Index by NIK ───────────────────────────────────── */
    $summaryByNik = [];
    foreach ($summary_rows as $r)  { $summaryByNik[(int)$r['nik']] = $r; }

    $detailByNik = [];
    foreach ($detail_rows as $r) { $detailByNik[(int)$r['nik']][] = $r; }

    $spByNik = [];
    foreach ($sp_rows as $r) { $spByNik[(int)$r['nik']][] = $r; }

    /* ── Helpers ────────────────────────────────────────── */
    $H    = fn(mixed $v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    $sumC = function(array $r, array $cats): int {
        $t = 0; foreach ($cats as $c) { $t += (int)($r[$c] ?? 0); } return $t;
    };

    /* ── Logo base64 ────────────────────────────────────── */
    $logoHtml = '';
    $logoPath = __DIR__ . '/assets/logo.png';
    if (file_exists($logoPath)) {
        $logoHtml = '<img src="data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
                  . '" style="width:52px;height:52px;object-fit:contain;display:block;">';
    }

    /* ── Meta dokumen ───────────────────────────────────── */
    $bulan_id  = ['','Januari','Februari','Maret','April','Mei','Juni',
                  'Juli','Agustus','September','Oktober','November','Desember'];
    $tgl_cetak = date('d') . ' ' . $bulan_id[(int)date('n')] . ' ' . date('Y') . ',&nbsp;' . date('H:i') . ' WITA';
    $doc_no    = 'HR-' . date('Ymd') . '-' . substr((string)time(), -4);

    /* Helper format tanggal YYYY-MM-DD → DD/MM/YYYY (display only, DB tidak disentuh) */
    $fmtTgl = function(string $d): string {
        $d = substr(trim($d), 0, 10);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
            [$y, $m, $dd] = explode('-', $d);
            return "$dd/$m/$y";
        }
        return $d ?: '—';
    };

    /* ════════════════════════════════════════════════════
       BANGUN HTML
    ════════════════════════════════════════════════════ */
    ob_start(); ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family:helvetica,sans-serif; font-size:8.5pt; color:#1e293b; }
@page { margin:18mm 14mm 18mm 14mm; }

/* Footer tetap setiap halaman */
#pdf-footer {
    position:fixed; bottom:-13mm; left:0; right:0; height:11mm;
    background:#f5f7fc; border-top:0.4pt solid #0f3660;
    padding:2mm 14mm 0;
    font-size:6.5pt; color:#789;
}
#pdf-footer table { width:100%; }

/* KOP SURAT */
.kop-wrap { border-bottom:0.5pt solid #0f3660; padding-bottom:5mm; margin-bottom:3mm; }
.kop-table { width:100%; }
.kop-table td { vertical-align:middle; }
.kop-nama { font-size:14pt; font-weight:bold; color:#0f3660; margin-bottom:1mm; }
.kop-alamat { font-size:7pt; color:#789; line-height:1.5; }
.kop-garis { border-top:2pt solid #0f3660; border-bottom:0.5pt solid #b48228; padding:0; height:0; margin:2mm 0; }
.doc-title { text-align:center; }
.doc-title h1 { font-size:11pt; font-weight:bold; color:#0f3660; margin-bottom:1mm; }
.doc-title p  { font-size:7.5pt; color:#789; }

/* Info box */
.info-box { background:#f0f4fa; border:0.4pt solid #1e508c; padding:3mm 4mm; margin:3mm 0; }
.info-box table { width:100%; }
.info-box td { vertical-align:top; width:33%; }
.info-label { font-size:5.5pt; font-weight:bold; color:#789; letter-spacing:.5pt; margin-bottom:1mm; }
.info-val   { font-size:8pt; font-weight:bold; color:#0f3660; }

/* Daftar NIK table */
.section-sub { background:#ebf0fc; border-left:3pt solid #1e508c;
               padding:1.5mm 3mm; font-size:7.5pt; font-weight:bold;
               color:#0f3660; margin:4mm 0 2mm; }

table.data { width:100%; border-collapse:collapse; font-size:7.5pt; }
table.data th { background:#0f3660; color:#fff; font-weight:bold; padding:2mm 2.5mm; text-align:left; font-size:7pt; }
table.data td { padding:1.8mm 2.5mm; border-bottom:0.3pt solid #d2daeb; vertical-align:top; }
table.data tr:nth-child(even) td { background:#f6f8fc; }

/* Header band per NIK */
.nik-band { background:#0f3660; color:#fff; padding:3mm 4mm; margin:5mm 0 2mm; position:relative; }
.nik-band::before { content:''; position:absolute; left:0; top:0; bottom:0; width:3pt; background:#b48228; }
.nik-band-inner { padding-left:5mm; }
.nik-label { font-size:6pt; color:#a0c0e0; margin-bottom:0.5mm; }
.nik-val   { font-size:11pt; font-weight:bold; }
.nik-meta  { font-size:6.5pt; color:#9bb5d5; margin-top:1mm; }
.nik-divider { display:inline-block; width:0.4pt; height:8mm; background:#3d5a82; margin:0 4mm; vertical-align:middle; }
.nik-nama { font-size:10pt; font-weight:bold; display:inline-block; vertical-align:middle; }

/* Empty note */
.empty-note { background:#fafcff; border:0.4pt solid #d2dcea; padding:2mm 3mm;
              font-style:italic; font-size:7.5pt; color:#8c9baf; margin:1mm 0 3mm; }

/* SP table head */
.head-red { background:#641e28 !important; }
.head-blue2 { background:#1e508c !important; }

/* Tanda tangan */
.ttd-wrap { margin-top:8mm; border-top:0.5pt solid #0f3660; padding-top:2mm; }
.ttd-line2 { border-bottom:0.5pt solid #b48228; margin-bottom:1mm; }
.ttd-title { text-align:center; font-size:9pt; font-weight:bold; color:#0f3660; margin:3mm 0 6mm; }
.ttd-table { width:100%; }
.ttd-table td { width:33%; text-align:center; vertical-align:top; padding:0 3mm; }
.ttd-role  { font-size:7.5pt; color:#1e293b; margin-bottom:20mm; }
.ttd-garis { border-top:0.6pt solid #0f3660; margin:0 5mm 1mm; }
.ttd-nama  { font-size:7.5pt; font-weight:bold; color:#1e293b; }
.ttd-jabatan { font-size:6.5pt; color:#789; margin-top:0.5mm; }

/* Card per NIK */
.nik-card {
    border:1.2pt solid #0f3660;
    border-radius:2mm;
    margin:5mm 0;
    page-break-inside:avoid;
    overflow:hidden;
}
.card-body { padding:3mm 4mm 4mm; }
.card-section-sub {
    background:#ebf0fc;
    border-left:3pt solid #1e508c;
    padding:1.5mm 3mm;
    font-size:7.5pt; font-weight:bold; color:#0f3660;
    margin:3mm 0 2mm;
}

/* Page break */
.pb { page-break-before:always; }
.no-break { page-break-inside:avoid; }
</style>
</head>
<body>

<!-- FOOTER (rendered on every page by Dompdf fixed positioning) -->
<div id="pdf-footer">
  <table><tr>
    <td>PT JHONLIN BARATAMA &mdash; Dokumen Rahasia Internal HR</td>
    <td style="text-align:center;">No. <?= $H($doc_no) ?></td>
    <td style="text-align:right;">
      Halaman <span class="pagenum"></span>
    </td>
  </tr></table>
</div>

<!-- KOP SURAT -->
<div class="kop-wrap">
  <table class="kop-table"><tr>
    <td style="width:62px;"><?= $logoHtml ?></td>
    <td style="padding-left:5mm;">
      <div class="kop-nama">PT JHONLIN BARATAMA</div>
      <div class="kop-alamat">
        Jl. Provinsi desa sungai dua &ndash; (simpang Lap. Golf), Kec. Simpang Empat, Kab. Tanah Bumbu<br>
        Kalimantan Selatan &mdash; Departemen Human Resources - Operation Sungai Dua
      </div>
    </td>
  </tr></table>
</div>

<div class="kop-garis"></div>

<div class="doc-title">
  <h1>LAPORAN RECORD ABSENSI &amp; PELANGGARAN KARYAWAN</h1>
  <p>Dokumen Resmi &mdash; Hanya untuk Keperluan Internal HR</p>
</div>

<div class="info-box">
  <table><tr>
    <td>
      <div class="info-label">NO. DOKUMEN</div>
      <div class="info-val"><?= $H($doc_no) ?></div>
    </td>
    <td>
      <div class="info-label">PERIODE</div>
      <div class="info-val"><?= $H($periode ?: 'Semua Periode') ?></div>
    </td>
    <td>
      <div class="info-label">TANGGAL CETAK</div>
      <div class="info-val"><?= $tgl_cetak ?></div>
    </td>
    <td style="text-align:right;vertical-align:bottom;">
      <div class="info-label">DICETAK OLEH</div>
      <div class="info-val"><?= $H($me_nama) ?></div>
    </td>
  </tr></table>
</div>

<!-- DAFTAR NIK -->
<div class="section-sub">Daftar NIK yang Diperiksa</div>
<table class="data">
  <tr>
    <th style="width:45px;">NIK</th>
    <th style="width:100px;">Nama Karyawan</th>
    <th style="width:70px;">Jabatan</th>
    <th style="width:75px;">Departemen</th>
    <th style="width:65px;">Lokasi</th>
    <th style="width:30px;text-align:center;">Absen</th>
    <th style="width:20px;text-align:center;">SP</th>
    <th style="width:40px;text-align:center;">Status</th>
  </tr>
  <?php foreach ($niks as $nik):
    $s    = $summaryByNik[$nik] ?? null;
    $tot  = $s ? $sumC($s, $cats_valid) : 0;
    $spCt = count($spByNik[$nik] ?? []);
  ?>
  <tr>
    <td><b><?= $H($nik) ?></b></td>
    <td><?= $H($s['nama']       ?? '—') ?></td>
    <td><?= $H($s['jabatan']    ?? '—') ?></td>
    <td><?= $H($s['departemen'] ?? '—') ?></td>
    <td><?= $H($s['lokasi']     ?? '—') ?></td>
    <td style="text-align:center;"><?= $tot > 0 ? $tot : '—' ?></td>
    <td style="text-align:center;"><?= $spCt > 0 ? $spCt : '—' ?></td>
    <td style="text-align:center;"><?= $s ? 'Ada Record' : '<i>Tidak Ada</i>' ?></td>
  </tr>
  <?php endforeach; ?>
</table>

<!-- ════════ LOOP PER NIK ════════ -->
<?php foreach ($niks as $nikIdx => $nik):
  $s       = $summaryByNik[$nik]  ?? null;
  $details = $detailByNik[$nik]   ?? [];
  $sps     = $spByNik[$nik]       ?? [];
  $nama    = $s['nama'] ?? '(tidak ditemukan di data absensi)';
  $meta    = implode('   ·   ', array_filter([$s['jabatan'] ?? '', $s['departemen'] ?? '', $s['lokasi'] ?? '']));
?>
<div class="nik-card">

  <!-- ── Header card (band navy) ── -->
  <div class="nik-band">
    <table style="width:100%;"><tr>
      <td style="width:60px;padding-left:5mm;vertical-align:middle;">
        <div class="nik-label">NIK</div>
        <div class="nik-val"><?= $H($nik) ?></div>
      </td>
      <td style="width:3px;padding:0 3mm;">
        <div style="background:#3d5a82;width:0.5pt;height:14mm;">&nbsp;</div>
      </td>
      <td style="vertical-align:middle;">
        <div class="nik-nama"><?= $H($nama) ?></div>
        <?php if ($meta): ?>
        <div class="nik-meta"><?= $H($meta) ?></div>
        <?php endif; ?>
      </td>
    </tr></table>
  </div>

  <!-- ── Body card ── -->
  <div class="card-body">

    <!-- A. Ringkasan Absensi -->
    <div class="card-section-sub">A.&nbsp;&nbsp;Ringkasan Absensi</div>
    <?php if ($s): ?>
    <table class="data">
      <tr>
        <th>Departemen</th><th>Lokasi</th>
        <?php foreach ($cats_valid as $c): ?>
        <th style="text-align:center;"><?= $H($cat_labels_php[$c] ?? $c) ?></th>
        <?php endforeach; ?>
        <th style="text-align:center;">TOTAL</th>
      </tr>
      <tr>
        <td><?= $H($s['departemen'] ?? '—') ?></td>
        <td><?= $H($s['lokasi']     ?? '—') ?></td>
        <?php foreach ($cats_valid as $c): ?>
        <td style="text-align:center;"><?= (int)($s[$c] ?? 0) ?></td>
        <?php endforeach; ?>
        <td style="text-align:center;font-weight:bold;color:#1440b0;"><?= $sumC($s, $cats_valid) ?></td>
      </tr>
    </table>
    <?php else: ?>
    <div class="empty-note">Tidak ada record absensi untuk periode yang dipilih.</div>
    <?php endif; ?>

    <!-- B. Detail Record -->
    <div class="card-section-sub">B.&nbsp;&nbsp;Detail Record Absensi</div>
    <?php if ($details): ?>
    <table class="data">
      <tr>
        <th style="width:55px;">Tanggal</th>
        <th style="width:42px;">Hari</th>
        <th style="width:50px;">Shift</th>
        <th>Kategori Absen</th>
        <th style="width:100px;">Keterlambatan</th>
      </tr>
      <?php foreach ($details as $r):
        $ket = ($r['keterlambatan'] && $r['keterlambatan'] !== 'OnTime' && $r['keterlambatan'] !== '-')
               ? $r['keterlambatan'] : '—';
      ?>
      <tr>
        <td><?= $H($fmtTgl($r['tanggal'] ?? '')) ?></td>
        <td><?= $H($r['hari'] ?? '') ?></td>
        <td><?= $H($r['shift'] ?? '—') ?></td>
        <td><?= $H($r['kategori_absen'] ?? '—') ?></td>
        <td><?= $H($ket) ?></td>
      </tr>
      <?php endforeach; ?>
    </table>
    <?php else: ?>
    <div class="empty-note">Tidak ada record yang cocok dengan filter kategori.</div>
    <?php endif; ?>

    <!-- C. Pelanggaran SP -->
    <div class="card-section-sub">C.&nbsp;&nbsp;Riwayat Pelanggaran &amp; Surat Peringatan</div>
    <?php if ($sps): ?>
    <table class="data">
      <tr>
        <th style="width:15px;text-align:center;">#</th>
        <th style="width:52px;" class="head-red">Tgl Issue</th>
        <th style="width:52px;" class="head-red">Level SP</th>
        <th style="width:65px;" class="head-red">No. Surat</th>
        <th style="width:65px;" class="head-red">Kategori</th>
        <th class="head-red">Keterangan</th>
        <th style="width:38px;text-align:center;" class="head-red">Status</th>
        <th style="width:52px;" class="head-red">Berlaku s/d</th>
      </tr>
      <?php foreach ($sps as $i => $r):
        $isBatal  = $r['status'] === 'dibatalkan';
        $expired  = $r['tanggal_habis'] && strtotime($r['tanggal_habis']) < time();
        $ket = $r['keterangan']
               ? (mb_strlen($r['keterangan']) > 60 ? mb_substr($r['keterangan'], 0, 60) . '…' : $r['keterangan'])
               : '—';
      ?>
      <tr<?= $isBatal ? ' style="opacity:.55;text-decoration:line-through;"' : '' ?>>
        <td style="text-align:center;"><?= $i + 1 ?></td>
        <td><?= $H($fmtTgl($r['tanggal_pelanggaran'] ?? '')) ?></td>
        <td><?= $H($r['level_sp']) ?></td>
        <td><?= $H($r['no_surat'] ?? '—') ?></td>
        <td><?= $H($r['kategori_pelanggaran'] ?? '—') ?></td>
        <td><?= $H($ket) ?></td>
        <td style="text-align:center;"><?= $isBatal ? 'Dibatalkan' : ($r['status'] === 'selesai' ? 'Selesai' : 'Proses') ?></td>
        <td><?php
          if ($isBatal) {
              echo $r['tanggal_habis'] ? $H($fmtTgl($r['tanggal_habis'])) . ' (batal)' : '(batal)';
          } elseif ($r['tanggal_habis']) {
              echo $H($fmtTgl($r['tanggal_habis'])) . ' ' . ($expired ? '&#10007;' : '&#10003;');
          } else { echo '—'; }
        ?></td>
      </tr>
      <?php endforeach; ?>
    </table>
    <?php else: ?>
    <div class="empty-note">&#10003;&nbsp;&nbsp;Tidak ada catatan pelanggaran / surat peringatan tercatat.</div>
    <?php endif; ?>

  </div><!-- /card-body -->
</div><!-- /nik-card -->
<?php endforeach; ?>

<!-- TANDA TANGAN -->
<div class="ttd-wrap no-break">
  <div class="ttd-line2"></div>
  <div class="ttd-title">PENGESAHAN DOKUMEN</div>
  <table class="ttd-table"><tr>
    <td>
      <div class="ttd-role">Dibuat Oleh,</div>
      <div class="ttd-garis"></div>
      <div class="ttd-nama"><?= $H($me_nama) ?></div>
      <div class="ttd-jabatan">HR Operation</div>
    </td>
    <td>
      <div class="ttd-role">Diperiksa Oleh,</div>
      <div class="ttd-garis"></div>
      <div class="ttd-nama">(___________________________)</div>
      <div class="ttd-jabatan">Supervisor HR</div>
    </td>
    <td>
      <div class="ttd-role">Mengetahui,</div>
      <div class="ttd-garis"></div>
      <div class="ttd-nama">(___________________________)</div>
      <div class="ttd-jabatan">Manager HR</div>
    </td>
  </tr></table>
</div>

</body>
</html>
<?php
    $html = ob_get_clean();

    /* ── Render dengan Dompdf ───────────────────────────── */
    try {
        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'helvetica');
        $options->set('isFontSubsettingEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        /* ── Nomor halaman via Canvas API (Dompdf v3) ── */
        $canvas     = $dompdf->getCanvas();
        $fontMetrics = $dompdf->getFontMetrics();
        $font       = $fontMetrics->getFont('helvetica', 'normal');
        $pageW      = $canvas->get_width();
        $pageH      = $canvas->get_height();
        $footerY    = $pageH - (13 * 72 / 25.4);   // 13mm dari bawah
        $color      = [0.47, 0.55, 0.65];           // #789 normalized

        $canvas->page_text(
            14 * 72 / 25.4,   // x: 14mm dari kiri
            $footerY,
            'PT JHONLIN BARATAMA  —  Dokumen Rahasia Internal HR',
            $font, 6.5, $color
        );
        $canvas->page_text(
            $pageW - (50 * 72 / 25.4),  // x: 50mm dari kanan
            $footerY,
            'Halaman {PAGE_NUM} dari {PAGE_COUNT}',
            $font, 6.5, $color
        );

        $filename = 'Laporan_Absensi_PT_Jhonlin_' . date('Ymd') . '.pdf';
        $dompdf->stream($filename, ['Attachment' => true]);

    } catch (Throwable $e) {
        http_response_code(500);
        header('Content-Type: text/plain');
        echo 'PDF Error: ' . $e->getMessage() . "\n" . $e->getTraceAsString();
    }
    exit;
}

$cssV = @filemtime(__DIR__ . '/assets/style.css') ?: time();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>PT JHONLIN BARATAMA · Cek Record Absensi</title>
<link rel="icon" type="image/png" href="assets/logo.png">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css?v=<?= $cssV ?>">
<style>
/* ── Page-specific overrides ── */
.page-header {
  padding: 22px 26px 0;
  display: flex;
  align-items: center;
  gap: 14px;
  margin-bottom: 20px;
}
.page-header .ph-icon {
  width: 46px; height: 46px;
  background: rgba(99,102,241,.18);
  border-radius: 12px;
  display: flex; align-items: center; justify-content: center;
  font-size: 20px; color: var(--pri);
}
.page-header h2 { font-size: 20px; font-weight: 800; }
.page-header p  { font-size: 12.5px; color: var(--muted); margin-top: 2px; }
.back-link {
  margin-left: auto;
  font-size: 13px; font-weight: 600;
  color: var(--muted); text-decoration: none;
  display: flex; align-items: center; gap: 6px;
  padding: 8px 14px; border: 1px solid var(--line);
  border-radius: 10px; transition: .15s;
}
.back-link:hover { border-color: var(--pri); color: #fff; }

/* Setup panels */
.setup-wrap {
  padding: 0 26px;
  display: flex;
  flex-direction: column;
  gap: 16px;
}
.panel {
  background: var(--card);
  border: 1px solid var(--line);
  border-radius: var(--radius);
  padding: 18px 20px;
}
.panel-title {
  font-size: 12px; font-weight: 800;
  text-transform: uppercase; letter-spacing: .6px;
  color: var(--muted); margin-bottom: 14px;
  display: flex; align-items: center; gap: 8px;
}
.panel-title i { color: var(--pri); font-size: 13px; }

/* NIK textarea */
.nik-wrap { position: relative; }
#nik-input {
  width: 100%; min-height: 110px;
  background: var(--bg); border: 1px solid var(--line);
  color: var(--txt); padding: 12px 14px;
  border-radius: 10px; font-size: 13px;
  font-family: 'Inter', monospace; resize: vertical;
  line-height: 1.7;
}
#nik-input:focus { outline: none; border-color: var(--pri); }
.nik-meta {
  margin-top: 8px;
  display: flex; align-items: center; gap: 12px;
  font-size: 12px; color: var(--muted);
}
.nik-count {
  background: rgba(99,102,241,.18); color: #a5b4fc;
  font-weight: 700; padding: 2px 10px;
  border-radius: 20px; font-size: 11.5px;
}

/* Date + Category row */
.setup-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
}
@media(max-width:720px) { .setup-row { grid-template-columns: 1fr; } }

/* Quick range buttons */
.range-row {
  display: flex; gap: 8px; flex-wrap: wrap;
  margin-top: 12px;
}
.range-row .btn { font-size: 12px; padding: 7px 13px; }

/* Category checkboxes */
.cat-list {
  display: flex; flex-direction: column; gap: 10px;
  margin-bottom: 12px;
}
.cat-item {
  display: flex; align-items: center; gap: 10px;
  cursor: pointer;
}
.cat-item input[type=checkbox] {
  width: 16px; height: 16px; cursor: pointer;
  accent-color: var(--pri);
}
.cat-item label {
  cursor: pointer;
  font-size: 13px; font-weight: 500;
  display: flex; flex-direction: column; gap: 2px;
}
.cat-item label small { font-size: 11px; color: var(--muted); font-weight: 400; }
.cat-actions {
  display: flex; gap: 12px;
  font-size: 12px;
}
.cat-actions a {
  color: var(--pri); cursor: pointer;
  text-decoration: none; font-weight: 600;
}
.cat-actions a:hover { color: #fff; }

/* Check button */
.check-bar {
  padding: 0 26px;
  display: flex; align-items: center; gap: 14px;
}
.btn-check {
  font-size: 14px; font-weight: 800;
  padding: 12px 28px;
}

/* Results section */
#results-section {
  padding: 22px 26px 0;
  display: none;
}
#results-section.visible { display: block; }

/* Info bar */
.info-bar {
  background: rgba(99,102,241,.1);
  border: 1px solid rgba(99,102,241,.25);
  border-radius: 12px;
  padding: 12px 16px;
  font-size: 13px;
  display: flex; flex-wrap: wrap; align-items: center; gap: 10px;
  margin-bottom: 16px;
}
.info-bar i { color: var(--pri); }
.not-found-box {
  background: rgba(239,68,68,.1);
  border: 1px solid rgba(239,68,68,.25);
  border-radius: 10px;
  padding: 10px 14px;
  font-size: 12.5px; color: #fca5a5;
  margin-bottom: 16px;
  display: none;
}
.not-found-box.visible { display: block; }

/* Download bar */
.download-bar {
  display: flex; align-items: center; gap: 10px;
  margin-bottom: 16px;
}
.download-bar .label {
  font-size: 12px; font-weight: 700;
  color: var(--muted); text-transform: uppercase;
  letter-spacing: .5px;
}
.btn-dl {
  font-size: 12.5px; font-weight: 700;
  padding: 8px 16px;
}
.btn-dl.excel { border-color: rgba(34,197,94,.4); color: #4ade80; }
.btn-dl.excel:hover { background: rgba(34,197,94,.12); border-color: #4ade80; }
.btn-dl.csv { border-color: rgba(251,191,36,.4); color: #fbbf24; }
.btn-dl.csv:hover { background: rgba(251,191,36,.12); border-color: #fbbf24; }

/* Tabs */
.tabs-bar {
  display: flex; gap: 4px;
  border-bottom: 1px solid var(--line);
  margin-bottom: 16px;
}
.tab-btn {
  padding: 10px 20px;
  font-size: 13px; font-weight: 700;
  background: none; border: none;
  color: var(--muted); cursor: pointer;
  border-bottom: 3px solid transparent;
  margin-bottom: -1px; transition: .15s;
  display: flex; align-items: center; gap: 7px;
}
.tab-btn:hover { color: var(--txt); }
.tab-btn.active { color: var(--pri); border-bottom-color: var(--pri); }
.tab-count {
  background: rgba(99,102,241,.18); color: #a5b4fc;
  font-size: 11px; font-weight: 700;
  padding: 1px 7px; border-radius: 20px;
}
.tab-panel { display: none; }
.tab-panel.active { display: block; }

/* Result tables */
.res-table-wrap {
  background: var(--card);
  border: 1px solid var(--line);
  border-radius: var(--radius);
  overflow: hidden;
}
.res-table-top {
  padding: 12px 14px;
  border-bottom: 1px solid var(--line);
  display: flex; align-items: center; gap: 10px;
}
#detail-search {
  background: var(--bg);
  border: 1px solid var(--line);
  color: var(--txt);
  padding: 7px 12px 7px 34px;
  border-radius: 9px;
  font-size: 13px;
  width: 240px;
}
#detail-search:focus { outline: none; border-color: var(--pri); }
.detail-search-wrap { position: relative; }
.detail-search-wrap i {
  position: absolute; left: 11px; top: 50%;
  transform: translateY(-50%);
  color: var(--muted); font-size: 12px;
}
.res-table-scroll { max-height: 480px; overflow: auto; }
.res-table-scroll table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
.res-table-scroll thead th {
  position: sticky; top: 0;
  background: #1a2740;
  padding: 10px 12px; text-align: left;
  font-weight: 700; white-space: nowrap; z-index: 2;
}
.res-table-scroll tbody td {
  padding: 9px 12px;
  border-top: 1px solid var(--line);
  white-space: nowrap;
}
.res-table-scroll tbody tr:hover { background: rgba(99,102,241,.07); }

/* Category value cells */
.val-alpa  { color: #f87171; font-weight: 700; }
.val-ijin  { color: #c4b5fd; font-weight: 700; }
.val-sakit { color: #38bdf8; font-weight: 700; }
.val-telat { color: #fbbf24; font-weight: 700; }
.val-off   { color: #94a3b8; font-weight: 700; }
.val-cuti  { color: #4ade80; font-weight: 700; }
.val-zero  { color: var(--muted); }
.val-total { font-weight: 800; }

/* Mini progress bar in summary */
.prog-wrap { width: 80px; }
.prog-bar { height: 6px; background: var(--line); border-radius: 4px; overflow: hidden; }
.prog-fill { height: 100%; border-radius: 4px; }

/* Kategori badge in detail */
.kat-badge {
  display: inline-block;
  padding: 2px 9px; border-radius: 20px;
  font-size: 11px; font-weight: 600;
}
.kat-alpa  { background: rgba(239,68,68,.18);   color: #f87171; }
.kat-ijin  { background: rgba(196,181,253,.15);  color: #c4b5fd; }
.kat-sakit { background: rgba(56,189,248,.18);   color: #7dd3fc; }
.kat-telat { background: rgba(251,191,36,.18);   color: #fbbf24; }
.kat-other { background: rgba(148,163,184,.15);  color: #94a3b8; }
.kat-off   { background: rgba(148,163,184,.15);  color: #94a3b8; }
.kat-cuti  { background: rgba(34,197,94,.15);    color: #4ade80; }

/* Empty state */
.empty-state {
  text-align: center; padding: 48px 20px;
  color: var(--muted); font-size: 14px;
}
.empty-state i { font-size: 36px; margin-bottom: 14px; display: block; opacity: .4; }

/* ── Pelanggaran Tab ── */

/* Stat cards */
.sp-stats {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 12px;
  margin-bottom: 18px;
}
@media(max-width:860px) { .sp-stats { grid-template-columns: repeat(2,1fr); } }
.sp-stat-card {
  background: var(--card);
  border: 1px solid var(--line);
  border-radius: 12px;
  padding: 14px 16px;
}
.sp-stat-card .sc-label {
  font-size: 11px; font-weight: 700;
  text-transform: uppercase; letter-spacing: .5px;
  color: var(--muted); margin-bottom: 8px;
}
.sp-stat-card .sc-val {
  font-size: 28px; font-weight: 800; line-height: 1;
}
.sp-stat-card .sc-sub {
  font-size: 11.5px; color: var(--muted); margin-top: 4px;
}

/* SP badge */
.sp-badge {
  display: inline-block;
  padding: 2px 9px; border-radius: 20px;
  font-size: 11px; font-weight: 700;
  white-space: nowrap;
}
.sp-lisan { background:rgba(148,163,184,.15); color:#94a3b8; }
.sp-st    { background:rgba(251,191,36,.15);  color:#fbbf24; }
.sp-sp1   { background:rgba(251,146,60,.18);  color:#fb923c; }
.sp-sp2   { background:rgba(239,68,68,.18);   color:#f87171; }
.sp-sp3   { background:rgba(220,38,38,.25);   color:#ef4444; }
.sp-sppt  { background:rgba(168,85,247,.2);   color:#c084fc; }
.sp-skors { background:rgba(239,68,68,.35);   color:#fca5a5; }
.sp-phk   { background:rgba(30,30,30,.8);     color:#f1f5f9; border:1px solid rgba(239,68,68,.5); }

/* Status badge */
.st-proses  { background:rgba(251,191,36,.15); color:#fbbf24; padding:2px 9px; border-radius:20px; font-size:11px; font-weight:700; }
.st-selesai { background:rgba(34,197,94,.15);  color:#4ade80; padding:2px 9px; border-radius:20px; font-size:11px; font-weight:700; }
.st-aktif   { background:rgba(34,197,94,.15);  color:#4ade80; padding:2px 9px; border-radius:20px; font-size:11px; font-weight:700; }
.st-expired { background:rgba(100,116,139,.18); color:#94a3b8; padding:2px 9px; border-radius:20px; font-size:11px; font-weight:700; }
.st-batal   { background:rgba(239,68,68,.15);   color:#f87171; padding:2px 9px; border-radius:20px; font-size:11px; font-weight:700; text-decoration:line-through; }

</style>
</head>
<body>

<!-- ── TOPBAR ── -->
<?php
$PAGE_SUBTITLE = 'Cek Record Absensi Karyawan';
require __DIR__ . '/navbar.php';
?>

<!-- ── PAGE HEADER ── -->
<div class="page-header">
  <div class="ph-icon"><i class="fa-solid fa-clipboard-list"></i></div>
  <div>
    <h2>Cek Record Absensi Karyawan</h2>
    <p>Cek absensi beberapa karyawan sekaligus — paste NIK, atur periode &amp; kategori, lalu download laporan.</p>
  </div>
</div>

<!-- ── SETUP PANELS ── -->
<div class="setup-wrap">

  <!-- Panel 1: Input NIK -->
  <div class="panel">
    <div class="panel-title"><i class="fa-solid fa-id-card"></i> Input NIK Karyawan</div>
    <div class="nik-wrap">
      <textarea id="nik-input" placeholder="Paste NIK karyawan di sini — pisahkan dengan Enter, koma, atau spasi.&#10;Contoh:&#10;10001&#10;10002, 10003&#10;10004 10005"></textarea>
    </div>
    <div class="nik-meta">
      <i class="fa-solid fa-circle-info"></i>
      Mendukung format: satu per baris, dipisah koma, spasi, atau titik koma.
      <span class="nik-count" id="nik-count">0 NIK terdeteksi</span>
    </div>
  </div>

  <div class="setup-row">

    <!-- Panel 2: Periode -->
    <div class="panel">
      <div class="panel-title"><i class="fa-solid fa-calendar-days"></i> Periode Pengecekan</div>
      <div style="display:flex;gap:14px;flex-wrap:wrap">
        <div class="f">
          <label>Dari tanggal</label>
          <input type="date" id="cr-from">
        </div>
        <div class="f">
          <label>Sampai tanggal</label>
          <input type="date" id="cr-to">
        </div>
      </div>
      <div class="range-row">
        <button class="btn qf-btn" onclick="setRange(1)"><i class="fa-solid fa-clock"></i> 1 Bulan</button>
        <button class="btn qf-btn" onclick="setRange(3)"><i class="fa-solid fa-clock"></i> 3 Bulan</button>
        <button class="btn qf-btn" onclick="setRange(6)"><i class="fa-solid fa-clock"></i> 6 Bulan</button>
        <button class="btn qf-btn" onclick="setRange(12)"><i class="fa-solid fa-calendar"></i> 1 Tahun</button>
        <button class="btn qf-btn" onclick="clearRange()" style="color:var(--muted)"><i class="fa-solid fa-xmark"></i> Semua Periode</button>
      </div>
    </div>

    <!-- Panel 3: Kategori -->
    <div class="panel">
      <div class="panel-title"><i class="fa-solid fa-tags"></i> Kategori yang Dicek</div>
      <div class="cat-list">
        <label class="cat-item">
          <input type="checkbox" class="cat-cb" value="alpa" checked>
          <label>
            Alpa / Mangkir
            <small>kategori_absen = 'Mangkir'</small>
          </label>
        </label>
        <label class="cat-item">
          <input type="checkbox" class="cat-cb" value="ijin" checked>
          <label>
            Ijin <span style="color:var(--muted);font-size:11px">(excl. Dispensasi)</span>
            <small>Ijin / Izin yang bukan Dispensasi</small>
          </label>
        </label>
        <label class="cat-item">
          <input type="checkbox" class="cat-cb" value="sakit" checked>
          <label>
            Sakit
            <small>kategori_absen = 'Sakit'</small>
          </label>
        </label>
        <label class="cat-item">
          <input type="checkbox" class="cat-cb" value="telat" checked>
          <label>
            Telat / Pulang Cepat
            <small>keterlambatan berupa Telat atau Pulang Cepat</small>
          </label>
        </label>
        <label class="cat-item">
          <input type="checkbox" class="cat-cb" value="off">
          <label>
            OFF
            <small>kategori_absen = 'Hari Off'</small>
          </label>
        </label>
        <label class="cat-item">
          <input type="checkbox" class="cat-cb" value="cuti">
          <label>
            Cuti
            <small>kode_absen = FB (Cuti Besar) atau CT (Cuti Tahunan)</small>
          </label>
        </label>
      </div>
      <div class="cat-actions">
        <a onclick="selectAllCat()"><i class="fa-solid fa-check-double"></i> Pilih Semua</a>
        <a onclick="clearAllCat()"><i class="fa-solid fa-xmark"></i> Hapus Semua</a>
      </div>
    </div>

  </div><!-- /setup-row -->
</div><!-- /setup-wrap -->

<!-- ── CHECK BUTTON ── -->
<div class="check-bar" style="margin-top:18px">
  <button class="btn primary btn-check" id="btn-check" onclick="doCheck()">
    <i class="fa-solid fa-magnifying-glass"></i> Cek Record
  </button>
  <button class="btn" onclick="resetAll()" style="color:var(--muted)">
    <i class="fa-solid fa-rotate-left"></i> Reset
  </button>
  <span id="check-status" style="font-size:12.5px;color:var(--muted)"></span>
</div>

<!-- ── RESULTS ── -->
<section id="results-section">

  <!-- Info bar -->
  <div class="info-bar" id="info-bar">
    <i class="fa-solid fa-circle-check"></i>
    <span id="info-text"></span>
  </div>

  <!-- Not-found box -->
  <div class="not-found-box" id="not-found-box">
    <i class="fa-solid fa-triangle-exclamation"></i>
    <b>NIK tidak ditemukan:</b> <span id="not-found-list"></span>
  </div>

  <!-- Download bar -->
  <div class="download-bar">
    <span class="label"><i class="fa-solid fa-download"></i> Download</span>
    <button class="btn btn-dl excel" onclick="downloadExcel()">
      <i class="fa-solid fa-file-excel"></i> Excel (.xlsx)
    </button>
    <button class="btn btn-dl csv" onclick="downloadCSV()">
      <i class="fa-solid fa-file-csv"></i> CSV
    </button>
    <button class="btn btn-dl" onclick="downloadPDF()" style="border-color:rgba(239,68,68,.4);color:#f87171">
      <i class="fa-solid fa-file-pdf"></i> PDF Formal
    </button>
  </div>

  <!-- Tabs -->
  <div class="tabs-bar">
    <button class="tab-btn active" id="tab-btn-summary" onclick="switchTab('summary')">
      <i class="fa-solid fa-table-cells-large"></i> Summary
      <span class="tab-count" id="tab-count-summary">0</span>
    </button>
    <button class="tab-btn" id="tab-btn-detail" onclick="switchTab('detail')">
      <i class="fa-solid fa-list"></i> Detail Record
      <span class="tab-count" id="tab-count-detail">0</span>
    </button>
    <button class="tab-btn" id="tab-btn-pelanggaran" onclick="switchTab('pelanggaran')">
      <i class="fa-solid fa-gavel"></i> Pelanggaran SP
      <span class="tab-count" id="tab-count-pelanggaran" style="background:rgba(239,68,68,.2);color:#f87171">0</span>
    </button>
  </div>

  <!-- Tab Summary -->
  <div class="tab-panel active" id="tab-summary">
    <div class="res-table-wrap">
      <div class="res-table-top">
        <i class="fa-solid fa-table-cells-large" style="color:var(--pri)"></i>
        <span style="font-size:13px;font-weight:700">Ringkasan per Karyawan</span>
        <span id="sum-period-label" style="margin-left:auto;font-size:11.5px;color:var(--muted)"></span>
      </div>
      <div class="res-table-scroll" id="summary-scroll">
        <table id="summary-table">
          <thead id="summary-thead"></thead>
          <tbody id="summary-tbody"></tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Tab Detail -->
  <div class="tab-panel" id="tab-detail">
    <div class="res-table-wrap">
      <div class="res-table-top">
        <i class="fa-solid fa-list" style="color:var(--pri)"></i>
        <span style="font-size:13px;font-weight:700">Riwayat Record Absensi</span>
        <div class="detail-search-wrap" style="margin-left:auto">
          <i class="fa-solid fa-magnifying-glass"></i>
          <input type="text" id="detail-search" placeholder="Cari nama / NIK / kategori…" oninput="filterDetail()">
        </div>
      </div>
      <div class="res-table-scroll" id="detail-scroll">
        <table id="detail-table">
          <thead>
            <tr>
              <th>#</th><th>Tanggal</th><th>Hari</th>
              <th>NIK</th><th>Nama</th><th>Departemen</th><th>Lokasi</th>
              <th>Kode</th><th>Shift</th><th>Kategori Absen</th>
              <th>Keterlambatan</th><th>Jam Kerja</th><th>Jam Lembur</th>
            </tr>
          </thead>
          <tbody id="detail-tbody"></tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Tab Pelanggaran SP -->
  <div class="tab-panel" id="tab-pelanggaran">

    <!-- Stat mini cards -->
    <div class="sp-stats" id="sp-stats-row" style="margin-bottom:14px">
      <div class="sp-stat-card">
        <div class="sc-label"><i class="fa-solid fa-gavel"></i> Total SP</div>
        <div class="sc-val" id="sp-stat-total">0</div>
        <div class="sc-sub">record ditemukan</div>
      </div>
      <div class="sp-stat-card">
        <div class="sc-label" style="color:#fbbf24"><i class="fa-solid fa-circle-dot"></i> Aktif</div>
        <div class="sc-val" id="sp-stat-aktif" style="color:#fbbf24">0</div>
        <div class="sc-sub">status proses</div>
      </div>
      <div class="sp-stat-card">
        <div class="sc-label" style="color:#4ade80"><i class="fa-solid fa-circle-check"></i> Selesai</div>
        <div class="sc-val" id="sp-stat-selesai" style="color:#4ade80">0</div>
        <div class="sc-sub">status selesai</div>
      </div>
      <div class="sp-stat-card">
        <div class="sc-label" style="color:#f87171"><i class="fa-solid fa-triangle-exclamation"></i> SP Berat</div>
        <div class="sc-val" id="sp-stat-berat" style="color:#f87171">0</div>
        <div class="sc-sub">SP 3 / Skorsing / PHK</div>
      </div>
    </div>

    <!-- SP table -->
    <div class="res-table-wrap">
      <div class="res-table-scroll" style="max-height:480px">
        <table style="width:100%;border-collapse:collapse;font-size:12.5px">
          <thead>
            <tr>
              <th style="position:sticky;top:0;background:#1a2740;padding:10px 12px;text-align:left;white-space:nowrap">#</th>
              <th style="position:sticky;top:0;background:#1a2740;padding:10px 12px;text-align:left;white-space:nowrap">Tgl Issue</th>
              <th style="position:sticky;top:0;background:#1a2740;padding:10px 12px;text-align:left;white-space:nowrap">NIK</th>
              <th style="position:sticky;top:0;background:#1a2740;padding:10px 12px;text-align:left;white-space:nowrap">Nama</th>
              <th style="position:sticky;top:0;background:#1a2740;padding:10px 12px;text-align:left;white-space:nowrap">Departemen</th>
              <th style="position:sticky;top:0;background:#1a2740;padding:10px 12px;text-align:left;white-space:nowrap">Level SP</th>
              <th style="position:sticky;top:0;background:#1a2740;padding:10px 12px;text-align:left;white-space:nowrap">No Surat</th>
              <th style="position:sticky;top:0;background:#1a2740;padding:10px 12px;text-align:left;white-space:nowrap">Kategori</th>
              <th style="position:sticky;top:0;background:#1a2740;padding:10px 12px;text-align:left;white-space:nowrap">Status HR</th>
              <th style="position:sticky;top:0;background:#1a2740;padding:10px 12px;text-align:left;white-space:nowrap">Masa Berlaku</th>
              <th style="position:sticky;top:0;background:#1a2740;padding:10px 12px;text-align:left;white-space:nowrap">Berlaku s/d</th>
              <th style="position:sticky;top:0;background:#1a2740;padding:10px 12px;text-align:left;white-space:nowrap">Input oleh</th>
            </tr>
          </thead>
          <tbody id="sp-tbody">
            <tr><td colspan="12" class="empty-state"><i class="fa-solid fa-inbox"></i>Belum ada data — klik Cek Record dahulu.</td></tr>
          </tbody>
        </table>
      </div>
    </div>

  </div>

</section>

<!-- ── FOOTER ── -->
<footer class="foot" style="margin-top:34px">
  <div><b>PT JHONLIN BARATAMA</b> · Cek Record Absensi Karyawan</div>
  <div class="dev">Dikembangkan oleh: <b>Mursalim AK</b> — Supervisor HR Operation</div>
</footer>

<!-- ── LOADER ── -->
<div id="loader" class="loader hidden">
  <div class="loader-inner">
    <img src="assets/logo.png" onerror="this.src='assets/logo.svg'" class="loader-logo" alt="JB">
    <div class="loader-text">MEMUAT DATA...</div>
  </div>
</div>

<!-- SheetJS untuk export Excel -->
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
<!-- jsPDF + AutoTable untuk PDF -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
<script>
const ME_NAMA = <?= json_encode($me['nama'] ?: $me['username']) ?>;
</script>
<script>
/* ═══════════════════════════════════════════════════════════
   STATE
═══════════════════════════════════════════════════════════ */
let _summaryData  = [];
let _detailData   = [];
let _catsUsed     = [];
let _periodLabel  = '';
let _checkedNIKs  = [];   // daftar NIK yang dicek (urutan input user)

const CAT_LABELS = {
  alpa:  'Alpa/Mangkir',
  ijin:  'Ijin (excl. Dispensasi)',
  sakit: 'Sakit',
  telat: 'Telat/Pulang Cepat',
  off:   'OFF',
  cuti:  'Cuti (FB/CT)',
};
const CAT_COLORS = {
  alpa: '#f87171', ijin: '#c4b5fd', sakit: '#38bdf8', telat: '#fbbf24',
  off: '#94a3b8', cuti: '#4ade80',
};

/* ═══════════════════════════════════════════════════════════
   NIK COUNTER
═══════════════════════════════════════════════════════════ */
document.getElementById('nik-input').addEventListener('input', updateNikCount);

function parseNIKs() {
  const raw = document.getElementById('nik-input').value;
  const parts = raw.split(/[\s,;]+/).map(s => s.trim()).filter(s => /^\d+$/.test(s));
  return [...new Set(parts.map(Number))].filter(n => n > 0);
}

function updateNikCount() {
  const n = parseNIKs().length;
  const el = document.getElementById('nik-count');
  el.textContent = n + ' NIK terdeteksi';
  el.style.background = n > 0 ? 'rgba(99,102,241,.18)' : 'rgba(239,68,68,.18)';
  el.style.color      = n > 0 ? '#a5b4fc' : '#fca5a5';
}

/* ═══════════════════════════════════════════════════════════
   DATE RANGE
═══════════════════════════════════════════════════════════ */
function setRange(months) {
  const to   = new Date();
  const from = new Date();
  from.setMonth(from.getMonth() - months);
  document.getElementById('cr-to').value   = fmtDate(to);
  document.getElementById('cr-from').value = fmtDate(from);
}

function clearRange() {
  document.getElementById('cr-from').value = '';
  document.getElementById('cr-to').value   = '';
}

function fmtDate(d) {
  return d.toISOString().slice(0, 10);
}

function buildPeriodLabel() {
  const from = document.getElementById('cr-from').value;
  const to   = document.getElementById('cr-to').value;
  if (!from && !to) return 'Semua Periode';
  const fmt = s => s ? new Date(s).toLocaleDateString('id-ID', {day:'numeric',month:'short',year:'numeric'}) : '…';
  return fmt(from) + ' s/d ' + fmt(to);
}

/* ═══════════════════════════════════════════════════════════
   KATEGORI
═══════════════════════════════════════════════════════════ */
function getSelectedCats() {
  return [...document.querySelectorAll('.cat-cb:checked')].map(el => el.value);
}
function selectAllCat() { document.querySelectorAll('.cat-cb').forEach(el => el.checked = true); }
function clearAllCat()  { document.querySelectorAll('.cat-cb').forEach(el => el.checked = false); }

/* ═══════════════════════════════════════════════════════════
   MAIN: CEK RECORD
═══════════════════════════════════════════════════════════ */
async function doCheck() {
  const niks = parseNIKs();
  if (niks.length === 0) {
    alert('Silakan masukkan minimal 1 NIK.');
    return;
  }
  const cats = getSelectedCats();
  if (cats.length === 0) {
    alert('Silakan pilih minimal 1 kategori.');
    return;
  }

  const from = document.getElementById('cr-from').value;
  const to   = document.getElementById('cr-to').value;

  const params = new URLSearchParams({
    action: 'cek_record_multi',
    niks:   niks.join(','),
    cats:   JSON.stringify(cats),
  });
  if (from) params.set('from', from);
  if (to)   params.set('to', to);

  showLoader(true);
  document.getElementById('check-status').textContent = 'Memuat…';
  document.getElementById('btn-check').disabled = true;

  try {
    const res  = await fetch('api.php?' + params.toString());
    const data = await res.json();

    if (data.error) {
      alert('Error: ' + data.error);
      return;
    }

    _summaryData = data.summary || [];
    _detailData  = data.detail  || [];
    _catsUsed    = data.cats    || cats;
    _periodLabel = buildPeriodLabel();
    _checkedNIKs = niks;

    renderInfoBar(data, niks.length);
    renderSummary(_summaryData, _catsUsed);
    renderDetail(_detailData);
    loadSPForNIKs(niks);   // fetch pelanggaran paralel

    document.getElementById('results-section').classList.add('visible');
    document.getElementById('results-section').scrollIntoView({ behavior: 'smooth', block: 'start' });

    document.getElementById('sum-period-label').textContent = _periodLabel;
    document.getElementById('check-status').textContent = 'Selesai.';

  } catch (e) {
    alert('Gagal memuat data. Periksa koneksi atau kontak admin.');
    console.error(e);
  } finally {
    showLoader(false);
    document.getElementById('btn-check').disabled = false;
  }
}

/* ── Info bar ── */
function renderInfoBar(data, totalInput) {
  const found     = data.summary.length;
  const notFound  = (data.not_found || []);
  const totalDet  = data.detail.length;

  document.getElementById('info-text').innerHTML =
    `<b>${found}</b> dari <b>${totalInput}</b> NIK ditemukan · ` +
    `<b>${totalDet}</b> record cocok · Periode: <b>${_periodLabel}</b>`;

  const nfBox  = document.getElementById('not-found-box');
  const nfList = document.getElementById('not-found-list');
  if (notFound.length > 0) {
    nfList.textContent = notFound.join(', ');
    nfBox.classList.add('visible');
  } else {
    nfBox.classList.remove('visible');
  }

  document.getElementById('tab-count-summary').textContent = found;
  document.getElementById('tab-count-detail').textContent  = totalDet;
}

/* ── Summary Table ── */
function renderSummary(data, cats) {
  /* Build thead */
  const thead = document.getElementById('summary-thead');
  const catCols = cats.map(c =>
    `<th style="color:${CAT_COLORS[c]}">${CAT_LABELS[c] || c}</th>`
  ).join('');
  thead.innerHTML = `<tr>
    <th>#</th><th>NIK</th><th>Nama</th><th>Departemen</th><th>Lokasi</th><th>Jabatan</th>
    ${catCols}
    <th>Total</th><th>Indikator</th>
  </tr>`;

  /* Compute max total for progress bars */
  const maxTotal = Math.max(1, ...data.map(r => sumCats(r, cats)));

  const tbody = document.getElementById('summary-tbody');
  if (data.length === 0) {
    tbody.innerHTML = `<tr><td colspan="99" class="empty-state">
      <i class="fa-solid fa-inbox"></i>Tidak ada data ditemukan untuk kriteria ini.</td></tr>`;
    return;
  }

  tbody.innerHTML = data.map((r, i) => {
    const catCells = cats.map(c => {
      const v = parseInt(r[c]) || 0;
      const cls = v > 0 ? `val-${c}` : 'val-zero';
      return `<td class="${cls}">${v > 0 ? v : '—'}</td>`;
    }).join('');

    const total = sumCats(r, cats);
    const pct   = Math.round(total / maxTotal * 100);
    const color = total === 0 ? 'var(--ok)' : total < 5 ? 'var(--warn)' : 'var(--bad)';

    return `<tr>
      <td>${i + 1}</td>
      <td style="color:var(--pri);font-weight:700">${r.nik}</td>
      <td style="font-weight:600">${r.nama}</td>
      <td>${r.departemen || '—'}</td>
      <td>${r.lokasi || '—'}</td>
      <td>${r.jabatan || '—'}</td>
      ${catCells}
      <td class="val-total" style="color:${color}">${total}</td>
      <td>
        <div class="prog-wrap">
          <div class="prog-bar">
            <div class="prog-fill" style="width:${pct}%;background:${color}"></div>
          </div>
        </div>
      </td>
    </tr>`;
  }).join('');
}

function sumCats(row, cats) {
  return cats.reduce((s, c) => s + (parseInt(row[c]) || 0), 0);
}

/* ── Detail Table ── */
let _detailFiltered = [];

function renderDetail(data) {
  _detailFiltered = data;
  document.getElementById('detail-search').value = '';
  buildDetailRows(data);
}

function filterDetail() {
  const q = document.getElementById('detail-search').value.toLowerCase();
  if (!q) {
    _detailFiltered = _detailData;
  } else {
    _detailFiltered = _detailData.filter(r =>
      (r.nama || '').toLowerCase().includes(q) ||
      String(r.nik).includes(q) ||
      (r.kategori_absen || '').toLowerCase().includes(q) ||
      (r.departemen || '').toLowerCase().includes(q) ||
      (r.keterlambatan || '').toLowerCase().includes(q)
    );
  }
  buildDetailRows(_detailFiltered);
}

function buildDetailRows(data) {
  const tbody = document.getElementById('detail-tbody');
  if (data.length === 0) {
    tbody.innerHTML = `<tr><td colspan="13" class="empty-state">
      <i class="fa-solid fa-inbox"></i>Tidak ada record yang cocok.</td></tr>`;
    return;
  }

  tbody.innerHTML = data.map((r, i) => {
    const katClass = katBadgeClass(r.kategori_absen, r.keterlambatan, r.kode_absen);
    const telat    = r.keterlambatan && r.keterlambatan !== 'OnTime' && r.keterlambatan !== '-'
                     ? `<span class="kat-badge kat-telat">${r.keterlambatan}</span>` : '—';
    return `<tr>
      <td style="color:var(--muted)">${i + 1}</td>
      <td style="font-weight:600">${r.tanggal}</td>
      <td>${r.hari || ''}</td>
      <td style="color:var(--pri);font-weight:700">${r.nik}</td>
      <td style="font-weight:600">${r.nama}</td>
      <td>${r.departemen || '—'}</td>
      <td>${r.lokasi || '—'}</td>
      <td style="font-family:monospace;color:var(--muted)">${r.kode_absen || '—'}</td>
      <td>${r.shift || '—'}</td>
      <td><span class="kat-badge ${katClass}">${r.kategori_absen || '—'}</span></td>
      <td>${telat}</td>
      <td>${r.jam_kerja != null ? r.jam_kerja + ' jam' : '—'}</td>
      <td>${r.jam_lembur != null && r.jam_lembur > 0 ? r.jam_lembur + ' jam' : '—'}</td>
    </tr>`;
  }).join('');
}

function katBadgeClass(kat, keterlambatan, kode) {
  if (!kat) return 'kat-other';
  const k = kat.toLowerCase();
  if (k === 'mangkir') return 'kat-alpa';
  if (k === 'sakit')   return 'kat-sakit';
  if (k === 'hari off') return 'kat-off';
  if ((k.includes('ijin') || k.includes('izin')) && !k.includes('dispensasi')) return 'kat-ijin';
  if (keterlambatan && (keterlambatan.toLowerCase().startsWith('telat') || keterlambatan.toLowerCase().includes('pulang cepat'))) return 'kat-telat';
  if (kode && (kode === 'FB' || kode === 'CT')) return 'kat-cuti';
  return 'kat-other';
}

/* ── Tabs ── */
function switchTab(name) {
  document.querySelectorAll('.tab-panel').forEach(el => el.classList.remove('active'));
  document.querySelectorAll('.tab-btn').forEach(el => el.classList.remove('active'));
  document.getElementById('tab-' + name).classList.add('active');
  document.getElementById('tab-btn-' + name).classList.add('active');
}

/* ═══════════════════════════════════════════════════════════
   DOWNLOAD
═══════════════════════════════════════════════════════════ */
function downloadExcel() {
  if (!_summaryData.length && !_detailData.length) { alert('Tidak ada data.'); return; }

  const wb = XLSX.utils.book_new();

  /* Sheet 1: Summary */
  const sumHeaders = ['NIK', 'Nama', 'Departemen', 'Lokasi', 'Jabatan',
    ..._catsUsed.map(c => CAT_LABELS[c] || c), 'Total'];
  const sumRows = _summaryData.map(r => [
    r.nik, r.nama, r.departemen, r.lokasi, r.jabatan,
    ..._catsUsed.map(c => parseInt(r[c]) || 0),
    sumCats(r, _catsUsed),
  ]);
  const wsSummary = XLSX.utils.aoa_to_sheet([
    [`Laporan Record Absensi — ${_periodLabel}`],
    [],
    sumHeaders,
    ...sumRows,
  ]);
  /* Column widths */
  wsSummary['!cols'] = [
    {wch:12},{wch:28},{wch:20},{wch:16},{wch:24},
    ..._catsUsed.map(() => ({wch:20})),
    {wch:8},
  ];
  XLSX.utils.book_append_sheet(wb, wsSummary, 'Summary');

  /* Sheet 2: Detail */
  const detHeaders = [
    'Tanggal','Hari','NIK','Nama','Departemen','Lokasi','Jabatan',
    'Kode Absen','Shift','Kategori Absen','Keterlambatan','Jam Kerja','Jam Lembur',
  ];
  const detRows = _detailData.map(r => [
    r.tanggal, r.hari, r.nik, r.nama, r.departemen, r.lokasi, r.jabatan,
    r.kode_absen, r.shift, r.kategori_absen, r.keterlambatan, r.jam_kerja, r.jam_lembur,
  ]);
  const wsDetail = XLSX.utils.aoa_to_sheet([
    [`Detail Record Absensi — ${_periodLabel}`],
    [],
    detHeaders,
    ...detRows,
  ]);
  wsDetail['!cols'] = [
    {wch:12},{wch:10},{wch:12},{wch:28},{wch:20},{wch:14},{wch:24},
    {wch:12},{wch:10},{wch:28},{wch:22},{wch:10},{wch:10},
  ];
  XLSX.utils.book_append_sheet(wb, wsDetail, 'Detail Record');

  /* Sheet 3: Pelanggaran SP */
  if (_spData.length) {
    const _today = new Date(); _today.setHours(0,0,0,0);
    const spHeaders = [
      'Tgl Issue','NIK','Nama','Departemen','Jabatan',
      'Level SP','No Surat','Kategori','Status HR','Masa Berlaku','Berlaku s/d','Input oleh'
    ];
    const spRows = _spData.map(r => {
      const mb = r.status === 'dibatalkan' ? 'Dibatalkan' : (r.tanggal_habis ? (new Date(r.tanggal_habis) >= _today ? 'Aktif' : 'Kadaluarsa') : '—');
      const stLbl = r.status === 'dibatalkan' ? 'Dibatalkan' : r.status === 'selesai' ? 'Selesai HR' : 'Belum Proses HR';
      return [
      r.tanggal_pelanggaran, r.nik, r.nama||'', r.departemen||'', r.jabatan||'',
      r.level_sp, r.no_surat||'', r.kategori_pelanggaran||'',
      stLbl, mb,
      r.tanggal_habis||'',
      r.created_by_nama||r.created_by||'',
    ];});
    const wsSP = XLSX.utils.aoa_to_sheet([
      [`Riwayat Pelanggaran & SP — ${_periodLabel}`],
      [],
      spHeaders,
      ...spRows,
    ]);
    wsSP['!cols'] = [
      {wch:12},{wch:12},{wch:28},{wch:20},{wch:24},
      {wch:22},{wch:18},{wch:24},{wch:16},{wch:12},{wch:12},{wch:24},
    ];
    XLSX.utils.book_append_sheet(wb, wsSP, 'Pelanggaran SP');
  }

  /* File name */
  const stamp = new Date().toISOString().slice(0,10);
  XLSX.writeFile(wb, `Record_Absensi_${stamp}.xlsx`);
}

function downloadCSV() {
  const activeTab = document.querySelector('.tab-btn.active')?.id;
  let headers, rows, filename;

  if (activeTab === 'tab-btn-summary') {
    headers = ['NIK','Nama','Departemen','Lokasi','Jabatan',
      ..._catsUsed.map(c => CAT_LABELS[c] || c), 'Total'];
    rows = _summaryData.map(r => [
      r.nik, r.nama, r.departemen, r.lokasi, r.jabatan,
      ..._catsUsed.map(c => parseInt(r[c]) || 0),
      sumCats(r, _catsUsed),
    ]);
    filename = 'Summary_Absensi';
  } else {
    headers = ['Tanggal','Hari','NIK','Nama','Departemen','Lokasi','Jabatan',
      'Kode Absen','Shift','Kategori Absen','Keterlambatan','Jam Kerja','Jam Lembur'];
    rows = _detailFiltered.map(r => [
      r.tanggal, r.hari, r.nik, r.nama, r.departemen, r.lokasi, r.jabatan,
      r.kode_absen, r.shift, r.kategori_absen, r.keterlambatan, r.jam_kerja, r.jam_lembur,
    ]);
    filename = 'Detail_Record_Absensi';
  }

  if (!rows.length) { alert('Tidak ada data untuk didownload.'); return; }

  const csvRows = [headers, ...rows].map(row =>
    row.map(v => {
      const s = v == null ? '' : String(v);
      return s.includes(',') || s.includes('"') || s.includes('\n')
        ? `"${s.replace(/"/g, '""')}"` : s;
    }).join(',')
  );

  const blob = new Blob(['﻿' + csvRows.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
  const url  = URL.createObjectURL(blob);
  const a    = document.createElement('a');
  const stamp = new Date().toISOString().slice(0,10);
  a.href     = url;
  a.download = `${filename}_${stamp}.csv`;
  document.body.appendChild(a);
  a.click();
  document.body.removeChild(a);
  URL.revokeObjectURL(url);
}

/* ═══════════════════════════════════════════════════════════
   UTIL
═══════════════════════════════════════════════════════════ */
function showLoader(show) {
  document.getElementById('loader').classList.toggle('hidden', !show);
}

function resetAll() {
  document.getElementById('nik-input').value = '';
  updateNikCount();
  clearRange();
  selectAllCat();
  document.getElementById('results-section').classList.remove('visible');
  document.getElementById('check-status').textContent = '';
  _summaryData = []; _detailData = []; _catsUsed = [];
}

/* ── Auto-fill dari URL params (dibuka via link dashboard) ── */
(function initFromURL() {
  const p = new URLSearchParams(location.search);
  const niks = p.get('niks');
  const from = p.get('from');
  const to   = p.get('to');

  if (niks) {
    document.getElementById('nik-input').value = niks.replace(/,/g, '\n');
    updateNikCount();
  }
  if (from) document.getElementById('cr-from').value = from;
  if (to)   document.getElementById('cr-to').value   = to;

  /* Jika ada NIK dari URL, langsung jalankan pengecekan */
  if (niks) {
    setTimeout(() => doCheck(), 200);
  }
})();

/* ═══════════════════════════════════════════════════════════
   DOWNLOAD PDF  —  Server-side via Dompdf (POST)
═══════════════════════════════════════════════════════════ */
function downloadPDF() {
  if (!_checkedNIKs.length) {
    alert('Tidak ada data — jalankan Cek Record terlebih dahulu.'); return;
  }

  const from = document.getElementById('cr-from').value;
  const to   = document.getElementById('cr-to').value;
  const cats = [...document.querySelectorAll('.cat-cb:checked')].map(el => el.value);

  /* Buat form POST tersembunyi dan submit */
  const form = document.createElement('form');
  form.method = 'POST';
  form.action = 'cek-record.php';
  form.target = '_self';                  // browser download, halaman tetap
  form.style.display = 'none';

  const fields = {
    action  : 'export_pdf',
    niks    : _checkedNIKs.join(','),
    from    : from,
    to      : to,
    cats    : JSON.stringify(cats.length ? cats : ['alpa','ijin','sakit','telat']),
    periode : _periodLabel,
    me_nama : ME_NAMA,
  };

  Object.entries(fields).forEach(([name, value]) => {
    const inp = document.createElement('input');
    inp.type  = 'hidden';
    inp.name  = name;
    inp.value = value;
    form.appendChild(inp);
  });

  document.body.appendChild(form);
  form.submit();
  document.body.removeChild(form);
}

/* ── [blok jsPDF lama dihapus — diganti Dompdf server-side] ── */
async function downloadPDF_legacy_unused() {
  // kosong — jangan dipanggil
  if (!_checkedNIKs.length) { return; }
  showLoader(true);
  try {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF({ orientation: 'portrait', unit: 'mm', format: 'a4' });
    const PW  = doc.internal.pageSize.getWidth();   // 210 mm
    const PH  = doc.internal.pageSize.getHeight();  // 297 mm
    const MG  = 15;

    const CW = PW - MG * 2; // 180 mm content width

    /* ── Palet warna ── */
    const C_NAVY  = [15, 54, 96];
    const C_NAVY2 = [30, 80, 140];
    const C_GOLD  = [180, 130, 40];
    const C_WHITE = [255, 255, 255];
    const C_LITE  = [240, 244, 250];
    const C_MUTED = [120, 140, 165];
    const C_DARK  = [30, 41, 59];

    const now      = new Date();
    const DOC_DATE = now.toLocaleDateString('id-ID', { day:'2-digit', month:'long', year:'numeric' });
    const DOC_TIME = now.toLocaleTimeString('id-ID', { hour:'2-digit', minute:'2-digit' });
    const DOC_NO   = `HR-${now.getFullYear()}${String(now.getMonth()+1).padStart(2,'0')}${String(now.getDate()).padStart(2,'0')}-${String(now.getTime()).slice(-4)}`;

    /* ── Load logo ── */
    let logoB64 = null;
    try {
      const resp = await fetch('assets/logo.png');
      const blob = await resp.blob();
      logoB64 = await new Promise(res => {
        const fr = new FileReader(); fr.onload = () => res(fr.result); fr.readAsDataURL(blob);
      });
    } catch(_) {}

    /* ════════════════════════════════════════
       KOP SURAT — halaman 1 saja
    ════════════════════════════════════════ */
    function drawKopSurat() {
      doc.setFillColor(...C_GOLD);
      doc.rect(0, 0, PW, 3, 'F');

      let textX = MG;
      if (logoB64) { doc.addImage(logoB64, 'PNG', MG, 8, 22, 22); textX = MG + 26; }

      doc.setFont('helvetica', 'bold');
      doc.setFontSize(14);
      doc.setTextColor(...C_NAVY);
      doc.text('PT JHONLIN BARATAMA', textX, 16);

      doc.setFont('helvetica', 'normal');
      doc.setFontSize(7.5);
      doc.setTextColor(...C_MUTED);
      doc.text('Jl. Batulicin - Sungai Danau, Kec. Sungai Loban, Kab. Tanah Bumbu', textX, 22);
      doc.text('Kalimantan Selatan  —  Departemen SDM / HR', textX, 27);

      const sepY = 34;
      doc.setDrawColor(...C_NAVY);
      doc.setLineWidth(0.7);
      doc.line(MG, sepY, PW - MG, sepY);
      doc.setLineWidth(0.2);
      doc.setDrawColor(...C_GOLD);
      doc.line(MG, sepY + 1.5, PW - MG, sepY + 1.5);

      doc.setFont('helvetica', 'bold');
      doc.setFontSize(11);
      doc.setTextColor(...C_NAVY);
      doc.text('LAPORAN RECORD ABSENSI & PELANGGARAN KARYAWAN', PW / 2, sepY + 10, { align: 'center' });

      doc.setFont('helvetica', 'normal');
      doc.setFontSize(8);
      doc.setTextColor(...C_MUTED);
      doc.text('Dokumen Resmi — Hanya untuk Keperluan Internal HR', PW / 2, sepY + 16, { align: 'center' });

      const boxY = sepY + 21;
      doc.setFillColor(...C_LITE);
      doc.rect(MG, boxY, CW, 16, 'F');
      doc.setDrawColor(...C_NAVY2);
      doc.setLineWidth(0.2);
      doc.rect(MG, boxY, CW, 16, 'S');

      const col3 = CW / 3;
      [
        ['NO. DOKUMEN', DOC_NO],
        ['PERIODE',     _periodLabel || 'Semua Periode'],
        ['TANGGAL CETAK', `${DOC_DATE}, ${DOC_TIME}`],
      ].forEach(([label, val], i) => {
        const x = MG + 4 + i * col3;
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(6);
        doc.setTextColor(...C_MUTED);
        doc.text(label, x, boxY + 5);
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(8);
        doc.setTextColor(...C_NAVY);
        doc.text(String(val), x, boxY + 11.5);
      });

      doc.setFont('helvetica', 'normal');
      doc.setFontSize(6.5);
      doc.setTextColor(...C_MUTED);
      doc.text(`Dicetak oleh: ${ME_NAMA}`, PW - MG, boxY + 11.5, { align: 'right' });

      return boxY + 20;
    }

    /* ── Running header (halaman 2+) ── */
    const pagesWithHdr = new Set();
    const HDR_H = 13;
    function drawRunningHeader() {
      const pg = doc.internal.getCurrentPageInfo().pageNumber;
      if (pagesWithHdr.has(pg)) return;
      pagesWithHdr.add(pg);

      doc.setFillColor(...C_NAVY);
      doc.rect(0, 0, PW, HDR_H, 'F');
      doc.setFillColor(...C_GOLD);
      doc.rect(0, HDR_H, PW, 0.5, 'F');

      let tx = MG;
      if (logoB64) { doc.addImage(logoB64, 'PNG', MG, 2.5, 8, 8); tx = MG + 11; }

      doc.setFont('helvetica', 'bold');
      doc.setFontSize(8);
      doc.setTextColor(...C_WHITE);
      doc.text('PT JHONLIN BARATAMA', tx, 8);

      doc.setFont('helvetica', 'normal');
      doc.setFontSize(6.5);
      doc.setTextColor(170, 195, 230);
      doc.text('Laporan Record Absensi & Pelanggaran', tx + 56, 8);

      doc.setFont('helvetica', 'normal');
      doc.setFontSize(7);
      doc.setTextColor(170, 195, 230);
      doc.text(`Hal. ${pg}  ·  ${DOC_DATE}`, PW - MG, 8, { align: 'right' });
    }

    /* ── Footer ── */
    function drawFooter(pg, total) {
      const fy = PH - 8;
      doc.setFillColor(245, 247, 252);
      doc.rect(0, fy - 2, PW, 10, 'F');
      doc.setDrawColor(...C_NAVY);
      doc.setLineWidth(0.25);
      doc.line(MG, fy - 2, PW - MG, fy - 2);
      doc.setFont('helvetica', 'normal');
      doc.setFontSize(6.5);
      doc.setTextColor(...C_MUTED);
      doc.text('PT JHONLIN BARATAMA  —  Dokumen Rahasia Internal HR', MG, fy + 2.5);
      doc.text(`No. ${DOC_NO}`, PW / 2, fy + 2.5, { align: 'center' });
      doc.text(`Halaman ${pg} dari ${total}`, PW - MG, fy + 2.5, { align: 'right' });
    }

    /* ── Tabel base ── */
    const CONTENT_TOP = HDR_H + 3;
    const tblBase = {
      margin: { left: MG, right: MG, top: CONTENT_TOP },
      styles: { fontSize: 7.5, cellPadding: 2, overflow: 'linebreak', textColor: C_DARK },
      headStyles: { fillColor: C_NAVY, textColor: 255, fontStyle: 'bold', fontSize: 7.5 },
      alternateRowStyles: { fillColor: [246, 248, 252] },
      tableLineColor: [210, 218, 235],
      tableLineWidth: 0.15,
      didDrawPage: () => drawRunningHeader(),
    };

    /* ── Helpers ── */
    function ensureSpace(y, needed = 60) {
      if (y > PH - 15 - needed) { doc.addPage(); drawRunningHeader(); return CONTENT_TOP + 3; }
      return y;
    }

    function drawNikHeader(nik, summary, y) {
      doc.setFillColor(...C_NAVY);
      doc.rect(MG, y, CW, 16, 'F');
      doc.setFillColor(...C_GOLD);
      doc.rect(MG, y, 3, 16, 'F');

      doc.setFont('helvetica', 'bold');
      doc.setFontSize(6.5);
      doc.setTextColor(160, 190, 225);
      doc.text('NIK', MG + 7, y + 5.5);
      doc.setFontSize(9.5);
      doc.setTextColor(...C_WHITE);
      doc.text(String(nik), MG + 7, y + 12.5);

      doc.setDrawColor(55, 90, 135);
      doc.setLineWidth(0.35);
      doc.line(MG + 34, y + 3, MG + 34, y + 13);

      const nama = summary ? (summary.nama || '—') : '(tidak ditemukan di data absensi)';
      doc.setFont('helvetica', 'bold');
      doc.setFontSize(10);
      doc.setTextColor(...C_WHITE);
      doc.text(nama, MG + 38, y + 8);

      if (summary) {
        const meta = [summary.jabatan, summary.departemen, summary.lokasi].filter(Boolean).join('   ·   ');
        doc.setFont('helvetica', 'normal');
        doc.setFontSize(6.5);
        doc.setTextColor(155, 185, 225);
        doc.text(meta, MG + 38, y + 13.5);
      }
      return y + 19;
    }

    function drawSubTitle(txt, y) {
      doc.setFillColor(235, 240, 252);
      doc.rect(MG, y - 1.5, CW, 7.5, 'F');
      doc.setFillColor(...C_NAVY2);
      doc.rect(MG, y - 1.5, 2.5, 7.5, 'F');
      doc.setFont('helvetica', 'bold');
      doc.setFontSize(7.5);
      doc.setTextColor(...C_NAVY);
      doc.text(txt, MG + 6, y + 4);
      return y + 10;
    }

    function drawEmptyNote(txt, y) {
      doc.setFillColor(250, 252, 255);
      doc.setDrawColor(210, 220, 240);
      doc.setLineWidth(0.15);
      doc.rect(MG, y, CW, 9, 'FD');
      doc.setFont('helvetica', 'italic');
      doc.setFontSize(7.5);
      doc.setTextColor(140, 155, 175);
      doc.text(txt, MG + 5, y + 5.8);
      return y + 12;
    }

    /* ── Indeks data per NIK ── */
    const summaryByNik = {};
    _summaryData.forEach(r => { summaryByNik[String(r.nik)] = r; });

    const detailByNik = {};
    _detailData.forEach(r => {
      const k = String(r.nik);
      if (!detailByNik[k]) detailByNik[k] = [];
      detailByNik[k].push(r);
    });

    const spByNik = {};
    _spData.forEach(r => {
      const k = String(r.nik);
      if (!spByNik[k]) spByNik[k] = [];
      spByNik[k].push(r);
    });

    /* ════════════════════════════════════════
       HALAMAN 1 — KOP SURAT + DAFTAR NIK
    ════════════════════════════════════════ */
    pagesWithHdr.add(1);
    let Y = drawKopSurat();

    Y = drawSubTitle('Daftar NIK yang Diperiksa', Y);

    doc.autoTable({
      ...tblBase,
      startY: Y,
      head: [['NIK', 'Nama Karyawan', 'Jabatan', 'Departemen', 'Lokasi', 'Absen', 'SP', 'Status']],
      body: _checkedNIKs.map(nik => {
        const s = summaryByNik[String(nik)] || null;
        return [
          String(nik),
          s ? (s.nama || '—') : '—',
          s ? (s.jabatan || '—') : '—',
          s ? (s.departemen || '—') : '—',
          s ? (s.lokasi || '—') : '—',
          s ? String(sumCats(s, _catsUsed)) : '—',
          String((spByNik[String(nik)] || []).length || '—'),
          s ? 'Ada Record' : 'Tidak Ada',
        ];
      }),
      margin: { left: MG, right: MG, top: CONTENT_TOP },
      styles: { ...tblBase.styles, fontSize: 7 },
      columnStyles: {
        0: { cellWidth: 18, fontStyle: 'bold' },
        1: { cellWidth: 42 },
        2: { cellWidth: 28 },
        3: { cellWidth: 30 },
        4: { cellWidth: 24 },
        5: { cellWidth: 12, halign: 'center' },
        6: { cellWidth: 10, halign: 'center' },
        7: { cellWidth: 16, halign: 'center' },
      },
    });
    Y = doc.lastAutoTable.finalY + 8;

    /* ════════════════════════════════════════
       LOOP PER NIK
    ════════════════════════════════════════ */
    _checkedNIKs.forEach(nik => {
      const nikStr  = String(nik);
      const summary = summaryByNik[nikStr] || null;
      const details = detailByNik[nikStr]  || [];
      const sps     = spByNik[nikStr]      || [];

      Y = ensureSpace(Y, 65);

      Y = drawNikHeader(nik, summary, Y);

      /* A. Ringkasan Absensi */
      Y = drawSubTitle('A.  Ringkasan Absensi', Y);
      if (summary) {
        const catCols = _catsUsed.map(c => CAT_LABELS[c] || c);
        const catVals = _catsUsed.map(c => parseInt(summary[c]) || 0);
        const total   = sumCats(summary, _catsUsed);
        doc.autoTable({
          ...tblBase, startY: Y,
          head: [['Departemen', 'Lokasi', ...catCols, 'TOTAL']],
          body: [[summary.departemen || '—', summary.lokasi || '—', ...catVals, total]],
          margin: { left: MG, right: MG, top: CONTENT_TOP },
          styles: { ...tblBase.styles, fontSize: 7.5 },
          headStyles: { fillColor: C_NAVY2, textColor: 255, fontStyle: 'bold', fontSize: 7.5 },
          columnStyles: { [catCols.length + 2]: { fontStyle: 'bold', textColor: [20, 60, 180] } },
        });
        Y = doc.lastAutoTable.finalY + 4;
      } else {
        Y = drawEmptyNote('Tidak ada record absensi untuk periode yang dipilih.', Y);
      }

      /* B. Detail Record */
      Y = ensureSpace(Y, 30);
      Y = drawSubTitle('B.  Detail Record Absensi', Y);
      if (details.length) {
        doc.autoTable({
          ...tblBase, startY: Y,
          head: [['Tanggal', 'Hari', 'Shift', 'Kategori Absen', 'Keterlambatan']],
          body: details.map(r => {
            const ket = r.keterlambatan && r.keterlambatan !== 'OnTime' && r.keterlambatan !== '-'
                        ? r.keterlambatan : '—';
            return [r.tanggal, r.hari || '', r.shift || '—', r.kategori_absen || '—', ket];
          }),
          margin: { left: MG, right: MG, top: CONTENT_TOP },
          styles: { ...tblBase.styles, fontSize: 7.5 },
          columnStyles: {
            0: { cellWidth: 26 },
            1: { cellWidth: 18 },
            2: { cellWidth: 22 },
            3: { cellWidth: 72 },
            4: { cellWidth: 42 },
          },
        });
        Y = doc.lastAutoTable.finalY + 3;
      } else {
        Y = drawEmptyNote('Tidak ada record absensi yang cocok dengan filter kategori.', Y);
      }

      /* C. Pelanggaran SP */
      Y = ensureSpace(Y, 30);
      Y = drawSubTitle('C.  Riwayat Pelanggaran & Surat Peringatan', Y);
      if (sps.length) {
        const today = new Date(); today.setHours(0,0,0,0);
        doc.autoTable({
          ...tblBase, startY: Y,
          head: [['#', 'Tgl Issue', 'Level SP', 'No. Surat', 'Kategori', 'Keterangan', 'Status', 'Berlaku s/d']],
          body: sps.map((r, i) => {
            const expired = r.tanggal_habis && new Date(r.tanggal_habis) < today;
            const ket = r.keterangan
              ? (r.keterangan.length > 45 ? r.keterangan.slice(0, 45) + '…' : r.keterangan) : '—';
            const stLbl = r.status === 'dibatalkan' ? 'Dibatalkan' : r.status === 'selesai' ? 'Selesai' : 'Proses';
            const berlakuLbl = r.status === 'dibatalkan'
              ? (r.tanggal_habis || '—') + ' (batal)'
              : (r.tanggal_habis ? r.tanggal_habis + (expired ? ' ✗' : ' ✓') : '—');
            return [
              i + 1, r.tanggal_pelanggaran || '—', r.level_sp, r.no_surat || '—',
              r.kategori_pelanggaran || '—', ket,
              stLbl,
              berlakuLbl,
            ];
          }),
          margin: { left: MG, right: MG, top: CONTENT_TOP },
          styles: { ...tblBase.styles, fontSize: 7 },
          headStyles: { fillColor: [100, 30, 40], textColor: 255, fontStyle: 'bold', fontSize: 7 },
          columnStyles: {
            0: { cellWidth: 7,  halign: 'center' },
            1: { cellWidth: 22 },
            2: { cellWidth: 22 },
            3: { cellWidth: 28 },
            4: { cellWidth: 28 },
            5: { cellWidth: 47 },
            6: { cellWidth: 15, halign: 'center' },
            7: { cellWidth: 22 },
          },
        });
        Y = doc.lastAutoTable.finalY + 4;
      } else {
        Y = drawEmptyNote('✓  Tidak ada catatan pelanggaran / surat peringatan tercatat.', Y);
      }

      Y += 6;
    });

    /* ════════════════════════════════════════
       AREA TANDA TANGAN
    ════════════════════════════════════════ */
    Y = ensureSpace(Y, 65);

    doc.setDrawColor(...C_NAVY);
    doc.setLineWidth(0.5);
    doc.line(MG, Y, PW - MG, Y);
    doc.setDrawColor(...C_GOLD);
    doc.setLineWidth(0.2);
    doc.line(MG, Y + 1.2, PW - MG, Y + 1.2);
    Y += 9;

    doc.setFont('helvetica', 'bold');
    doc.setFontSize(8.5);
    doc.setTextColor(...C_NAVY);
    doc.text('PENGESAHAN DOKUMEN', PW / 2, Y, { align: 'center' });
    Y += 12;

    const sigCols   = ['Dibuat Oleh,', 'Diperiksa Oleh,', 'Mengetahui,'];
    const sigTitles = ['Staff HR / Sistem', 'Supervisor HR', 'Kepala Departemen SDM'];
    const sigNames  = [ME_NAMA, '', ''];
    const colW3     = CW / 3;

    sigCols.forEach((lbl, i) => {
      const x = MG + i * colW3 + colW3 / 2;
      doc.setFont('helvetica', 'normal');
      doc.setFontSize(8);
      doc.setTextColor(...C_DARK);
      doc.text(lbl, x, Y, { align: 'center' });
    });
    Y += 30;

    sigCols.forEach((_, i) => {
      doc.setDrawColor(...C_NAVY);
      doc.setLineWidth(0.4);
      doc.line(MG + i * colW3 + 8, Y, MG + (i + 1) * colW3 - 8, Y);
    });
    Y += 5;

    sigNames.forEach((name, i) => {
      const x = MG + i * colW3 + colW3 / 2;
      doc.setFont('helvetica', i === 0 ? 'bold' : 'normal');
      doc.setFontSize(7.5);
      doc.setTextColor(...C_DARK);
      doc.text(name || '(                              )', x, Y, { align: 'center' });
    });
    Y += 5;
    sigTitles.forEach((title, i) => {
      const x = MG + i * colW3 + colW3 / 2;
      doc.setFont('helvetica', 'normal');
      doc.setFontSize(6.5);
      doc.setTextColor(...C_MUTED);
      doc.text(title, x, Y, { align: 'center' });
    });

    /* ── Footer semua halaman ── */
    const totalPg = doc.internal.getNumberOfPages();
    for (let pg = 1; pg <= totalPg; pg++) {
      doc.setPage(pg);
      drawFooter(pg, totalPg);
    }

    const stamp = `${now.getFullYear()}${String(now.getMonth()+1).padStart(2,'0')}${String(now.getDate()).padStart(2,'0')}`;
    doc.save(`Laporan_Absensi_PT_Jhonlin_${stamp}.pdf`);

  } catch(e) {
    alert('Gagal generate PDF: ' + e.message);
    console.error(e);
  } finally {
    showLoader(false);
  }
}

/* ═══════════════════════════════════════════════════════════
   PELANGGARAN TAB
═══════════════════════════════════════════════════════════ */
const SP_CLASS_MAP = {
  'Lisan':'sp-lisan','ST':'sp-st','SP 1':'sp-sp1','SP 2':'sp-sp2','SP 3':'sp-sp3',
  'SP PERTAMA & TERAKHIR':'sp-sppt','Skorsing':'sp-skors','PHK':'sp-phk'
};
const SP_BERAT = new Set(['SP 3','SP PERTAMA & TERAKHIR','Skorsing','PHK']);

let _spData = [];

async function loadSPForNIKs(niks) {
  const tbody = document.getElementById('sp-tbody');
  tbody.innerHTML = `<tr><td colspan="12" class="empty-state">
    <i class="fa-solid fa-spinner fa-spin"></i>Memuat pelanggaran…</td></tr>`;
  document.getElementById('tab-count-pelanggaran').textContent = '…';

  try {
    const res  = await fetch('pelanggaran_api.php?action=list&limit=1000&niks=' + niks.join(','));
    const data = await res.json();
    if (!Array.isArray(data)) throw new Error(data.error || 'Response tidak valid');

    _spData = data;
    renderSPStats(data);
    renderSPRows(data);
    document.getElementById('tab-count-pelanggaran').textContent = data.length;
  } catch (e) {
    tbody.innerHTML = `<tr><td colspan="12" class="empty-state" style="color:#f87171">
      <i class="fa-solid fa-triangle-exclamation"></i>Gagal: ${e.message}</td></tr>`;
    document.getElementById('tab-count-pelanggaran').textContent = '!';
  }
}

/* Format tanggal YYYY-MM-DD → DD/MM/YYYY (display only) */
function fmtTgl(str) {
  if (!str) return '—';
  const s = String(str).trim();
  const p = s.split('-');
  if (p.length === 3 && p[0].length === 4) return `${p[2]}/${p[1]}/${p[0]}`;
  return s;
}

function masaBadge(tglHabis, status) {
  if (status === 'dibatalkan') return `<span class="st-batal"><i class="fa-solid fa-ban" style="font-size:9px"></i> Dibatalkan</span>`;
  if (!tglHabis) return '<span style="color:#64748b;font-size:11px">—</span>';
  const today = new Date(); today.setHours(0,0,0,0);
  const habis = new Date(tglHabis); habis.setHours(0,0,0,0);
  return habis >= today
    ? `<span class="st-aktif"><i class="fa-solid fa-circle-dot" style="font-size:7px;vertical-align:middle"></i> Aktif</span>`
    : `<span class="st-expired"><i class="fa-solid fa-circle-xmark" style="font-size:7px;vertical-align:middle"></i> Kadaluarsa</span>`;
}

function renderSPStats(data) {
  document.getElementById('sp-stat-total').textContent   = data.length;
  document.getElementById('sp-stat-aktif').textContent   = data.filter(r => r.status === 'proses').length;
  document.getElementById('sp-stat-selesai').textContent = data.filter(r => r.status === 'selesai').length;
  document.getElementById('sp-stat-berat').textContent   = data.filter(r => SP_BERAT.has(r.level_sp)).length;
}

function renderSPRows(data) {
  const tbody = document.getElementById('sp-tbody');
  if (!data.length) {
    tbody.innerHTML = `<tr><td colspan="12" class="empty-state">
      <i class="fa-solid fa-inbox"></i>Tidak ada riwayat pelanggaran untuk karyawan ini.</td></tr>`;
    return;
  }
  tbody.innerHTML = data.map((r, i) => {
    const spCls = SP_CLASS_MAP[r.level_sp] || 'sp-lisan';
    const stCls = r.status === 'dibatalkan' ? 'st-batal' : r.status === 'selesai' ? 'st-selesai' : 'st-proses';
    const stLbl = r.status === 'dibatalkan' ? 'Dibatalkan' : r.status === 'selesai' ? 'Selesai HR' : 'Belum Proses HR';
    const td = `padding:9px 12px;border-top:1px solid var(--line)`;
    return `<tr onmouseover="this.style.background='rgba(99,102,241,.07)'" onmouseout="this.style.background=''">
      <td style="${td};color:var(--muted)">${i+1}</td>
      <td style="${td};white-space:nowrap">${fmtTgl(r.tanggal_pelanggaran)}</td>
      <td style="${td};color:var(--pri);font-weight:700">${r.nik}</td>
      <td style="${td};font-weight:600;white-space:nowrap">${r.nama||'—'}</td>
      <td style="${td}">${r.departemen||'—'}</td>
      <td style="${td}"><span class="sp-badge ${spCls}">${r.level_sp}</span></td>
      <td style="${td};font-size:11.5px;color:var(--muted)">${r.no_surat||'—'}</td>
      <td style="${td};font-size:11.5px">${r.kategori_pelanggaran||'—'}</td>
      <td style="${td}"><span class="${stCls}">${stLbl}</span></td>
      <td style="${td}">${masaBadge(r.tanggal_habis, r.status)}</td>
      <td style="${td};font-size:11.5px;color:var(--muted)">${fmtTgl(r.tanggal_habis)}</td>
      <td style="${td};font-size:11.5px;color:var(--muted)">${r.created_by_nama||r.created_by||'—'}</td>
    </tr>`;
  }).join('');
}

/* Init */
updateNikCount();
</script>
<script src="assets/autologout.js"></script>
</body>
</html>
