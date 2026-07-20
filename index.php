<?php
require __DIR__ . '/auth.php';
require_login();                       // wajib login untuk akses dashboard
$me = current_user();

/* Cache-busting otomatis: ?v=<waktu-modifikasi-file>, jadi browser selalu
   ambil versi terbaru begitu file diubah (tanpa perlu hard-refresh manual). */
$cssV = @filemtime(__DIR__ . '/assets/style.css')    ?: time();
$jsV  = @filemtime(__DIR__ . '/assets/dashboard.js')  ?: time();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>PT JHONLIN BARATAMA · Dashboard Absensi</title>
<link rel="icon" type="image/png" href="assets/logo.png">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css?v=<?= $cssV ?>">
</head>
<body>
<?php
$PAGE_SUBTITLE      = 'Dashboard Absensi Karyawan';
$PAGE_SHOW_PERIODE  = true;
require __DIR__ . '/navbar.php';
?>

<!-- Filter bar -->
<section class="filters">
    <div class="f">
        <label>Dari tanggal</label>
        <input type="date" id="f-from">
    </div>
    <div class="f">
        <label>Sampai tanggal</label>
        <input type="date" id="f-to">
    </div>
    <div class="f">
        <label>Departemen</label>
        <select id="f-dept"><option value="">Semua</option></select>
    </div>
    <div class="f">
        <label>Lokasi</label>
        <select id="f-lokasi"><option value="">Semua</option></select>
    </div>
    <div class="f">
        <label>Shift</label>
        <select id="f-shift"><option value="">Semua</option></select>
    </div>
    <div class="f f-actions">
        <button id="btn-apply" class="btn primary"><i class="fa-solid fa-filter"></i> Terapkan</button>
        <button id="btn-reset" class="btn"><i class="fa-solid fa-xmark"></i> Reset</button>
        <?php if (is_supervisor()): ?>
        <button id="btn-export-pdf" class="btn pdf" onclick="generatePDFReport()">
            <i class="fa-solid fa-file-pdf"></i> Export PDF
        </button>
        <button id="btn-export-pdf-dept" class="btn dept-pdf" onclick="generateDeptPDFReport()" title="Pilih Departemen di filter dulu">
            <i class="fa-solid fa-building-user"></i> Export PDF Departemen
        </button>
        <?php endif; ?>
    </div>
</section>

<!-- Quick Filter Bar -->
<section class="quick-filter-bar">
    <span class="qf-label"><i class="fa-solid fa-bolt"></i> Quick Filter:</span>
    <button class="btn qf-btn" onclick="setTahunIni()"><i class="fa-solid fa-calendar"></i> Tahun Ini</button>
    <button class="btn qf-btn" onclick="setPeriodeIni()"><i class="fa-solid fa-calendar-days"></i> Periode Ini (11–10)</button>
    <div class="qf-xbulan">
        <input type="number" id="f-xbulan" min="1" max="24" value="3" placeholder="3">
        <button class="btn qf-btn" onclick="setXBulan()"><i class="fa-solid fa-clock-rotate-left"></i> Bulan Terakhir</button>
    </div>
</section>

<!-- Cari karyawan -->
<section class="search-card">
    <div class="search-wrap">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" id="emp-search" placeholder="Cari karyawan (nama atau NIK) lalu klik untuk lihat statistik…" autocomplete="off">
        <div id="emp-results" class="emp-results hidden"></div>
    </div>
</section>

<!-- KPI cards -->
<section class="kpi-grid" id="kpi-grid"></section>

<!-- Kelengkapan Data -->
<section class="card kelengkapan-card">
    <h3><i class="fa-solid fa-calendar-check"></i> Data Source: Data Absensi Uploaded to Sistem
        <span style="margin-left:auto;font-size:11px;color:var(--muted);font-weight:500">2 tahun terakhir</span>
    </h3>
    <div id="kelengkapan-grid" class="kelengkapan-grid"></div>
</section>

<!-- Action Popup: pilih antara Lihat Statistik atau Cek Record Absensi -->
<div id="emp-action-popup" class="emp-action-popup hidden">
  <div class="eap-name" id="eap-name"></div>
  <div class="eap-nik"  id="eap-nik"></div>
  <div class="eap-btns">
    <button class="eap-btn eap-stat" onclick="empActionStat()">
      <i class="fa-solid fa-chart-line"></i>
      <div class="eap-btn-text">
        <span>Lihat Statistik</span>
        <small>KPI, grafik &amp; riwayat kehadiran</small>
      </div>
    </button>
    <button class="eap-btn eap-record" onclick="empActionRecord()">
      <i class="fa-solid fa-clipboard-list"></i>
      <div class="eap-btn-text">
        <span>Cek Record Absensi</span>
        <small>Alpa, Ijin, Sakit &amp; Telat — sesuai filter aktif</small>
      </div>
    </button>
  </div>
</div>

<!-- Modal statistik karyawan -->
<div id="emp-modal" class="modal hidden">
    <div class="modal-box">
        <button class="modal-close" id="emp-close"><i class="fa-solid fa-xmark"></i></button>
        <div class="emp-head" id="emp-head"></div>
        <div class="emp-range">
            <div class="f"><label>Dari tanggal</label><input type="date" id="emp-from"></div>
            <div class="f"><label>Sampai tanggal</label><input type="date" id="emp-to"></div>
            <button class="btn primary" id="emp-apply"><i class="fa-solid fa-filter"></i> Terapkan</button>
        </div>
        <div class="kpi-grid" id="emp-kpi"></div>
        <div class="emp-charts">
            <div class="card"><h3><i class="fa-solid fa-chart-pie"></i> Komposisi Kategori</h3><div class="canvas-wrap"><canvas id="emp_kategori"></canvas></div></div>
            <div class="card"><h3><i class="fa-solid fa-arrow-trend-up"></i> Tren Jam Kerja &amp; Lembur</h3><div class="canvas-wrap"><canvas id="emp_timeline"></canvas></div></div>
        </div>
        <div class="card">
            <h3><i class="fa-solid fa-table-list"></i> Riwayat Absensi</h3>
            <div class="table-scroll" style="max-height:300px">
                <table id="emp-table">
                    <thead><tr><th>Tanggal</th><th>Hari</th><th>Kode</th><th>Shift</th><th>Kategori</th><th>Jam Kerja</th><th>Keterlambatan</th><th>Lembur</th></tr></thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Top 10 Karyawan Terbaik -->
<section class="card table-card" id="section-terbaik">
    <h3><i class="fa-solid fa-star" style="color:#facc15"></i> Top 10 Karyawan Terbaik
        <span class="poin-legend">Skor Bersih: <span class="pl-ontime">OnTime +1</span> · <span class="pl-mangkir">Alfa −10</span> · <span class="pl-ijin">Ijin −3</span> · <span class="pl-terlambat">Terlambat −1</span> · <span class="pl-sakit">Sakit −0.5</span></span>
    </h3>
    <div class="table-scroll" style="max-height:420px">
        <table id="terbaik-table">
            <thead><tr>
                <th>#</th><th>Nama</th><th>NIK</th><th>Departemen</th><th>Lokasi</th>
                <th>OnTime</th><th>Alfa</th><th>Ijin</th><th>Terlambat</th><th>Sakit</th><th>Skor Bersih</th><th>Indikator</th>
            </tr></thead>
            <tbody></tbody>
        </table>
    </div>
</section>

<!-- Top 10 Absensi Kurang Ideal -->
<section class="card table-card" id="section-terburuk">
    <h3><i class="fa-solid fa-ranking-star" style="color:#ef4444"></i> Top 10 Absensi Kurang Ideal Karyawan
        <span class="poin-legend">Sistem Poin: <span class="pl-mangkir">Alfa ×10</span> · <span class="pl-ijin">Ijin ×3</span> · <span class="pl-terlambat">Terlambat ×1</span> · <span class="pl-sakit">Sakit ×0.5</span></span>
    </h3>
    <div class="table-scroll" style="max-height:420px">
        <table id="terburuk-table">
            <thead><tr>
                <th>#</th><th>Nama</th><th>NIK</th><th>Departemen</th><th>Lokasi</th>
                <th>Alfa</th><th>Ijin</th><th>Terlambat</th><th>Sakit</th><th>Skor</th><th>Indikator</th>
            </tr></thead>
            <tbody></tbody>
        </table>
    </div>
</section>

<!-- List Karyawan Alfa -->
<section class="card table-card" id="section-list-alfa">
    <h3><i class="fa-solid fa-user-xmark" style="color:#ef4444"></i> List Karyawan Alfa / Mangkir
        <span class="list-count" id="alfa-count"></span>
    </h3>
    <div class="table-scroll" style="max-height:340px">
        <table id="alfa-table">
            <thead><tr><th>#</th><th>Nama</th><th>NIK</th><th>Departemen</th><th>Lokasi</th><th>Jumlah Hari</th><th>Tanggal</th></tr></thead>
            <tbody></tbody>
        </table>
    </div>
</section>

<!-- List Karyawan Terlambat -->
<section class="card table-card" id="section-list-telat">
    <h3><i class="fa-solid fa-clock" style="color:#f59e0b"></i> List Karyawan Terlambat
        <span class="list-count" id="telat-count"></span>
    </h3>
    <div class="table-scroll" style="max-height:340px">
        <table id="telat-table">
            <thead><tr><th>#</th><th>Nama</th><th>NIK</th><th>Departemen</th><th>Lokasi</th><th>Jumlah Hari</th><th>Jenis Keterlambatan</th><th>Tanggal</th></tr></thead>
            <tbody></tbody>
        </table>
    </div>
</section>

<!-- Charts — dikelompokkan per konteks -->
<main class="grid">

    <!-- ── KEHADIRAN ── -->
    <div class="grid-section-label"><i class="fa-solid fa-user-check"></i> Kehadiran</div>
    <div class="card wide"><h3><i class="fa-solid fa-building"></i> Tingkat Kehadiran per Departemen (%)</h3><div class="canvas-wrap"><canvas id="c_dept"></canvas></div></div>
    <div class="card"><h3><i class="fa-solid fa-clock"></i> Distribusi Shift</h3><div class="canvas-wrap"><canvas id="c_shift"></canvas></div></div>
    <div class="card"><h3><i class="fa-solid fa-calendar-week"></i> Kehadiran per Hari</h3><div class="canvas-wrap"><canvas id="c_hari"></canvas></div></div>

    <!-- ── KETERLAMBATAN & PELANGGARAN ── -->
    <div class="grid-section-label"><i class="fa-solid fa-triangle-exclamation"></i> Keterlambatan &amp; Pelanggaran</div>
    <div class="card"><h3><i class="fa-solid fa-business-time"></i> Status Keterlambatan</h3><div class="canvas-wrap"><canvas id="c_telat"></canvas></div></div>
    <div class="card"><h3><i class="fa-solid fa-user-xmark"></i> Mangkir &amp; Sakit per Departemen</h3><div class="canvas-wrap"><canvas id="c_absen_dept"></canvas></div></div>
    <div class="card"><h3><i class="fa-solid fa-id-badge"></i> Top 10 Jabatan</h3><div class="canvas-wrap"><canvas id="c_jabatan"></canvas></div></div>

    <!-- ── JAM KERJA & LEMBUR ── -->
    <div class="grid-section-label"><i class="fa-solid fa-hourglass-half"></i> Jam Kerja &amp; Lembur</div>
    <div class="card full"><h3><i class="fa-solid fa-fire"></i> Top 10 Karyawan Jam Kerja Terlama</h3><div class="canvas-wrap" style="height:380px"><canvas id="c_top_jamkerja"></canvas></div></div>
    <div class="card"><h3><i class="fa-solid fa-chart-column"></i> Distribusi Jam Kerja</h3><div class="canvas-wrap"><canvas id="c_jamkerja"></canvas></div></div>
    <div class="card"><h3><i class="fa-solid fa-hourglass-half"></i> Jam Lembur per Departemen</h3><div class="canvas-wrap"><canvas id="c_lembur_dept"></canvas></div></div>
    <div class="card"><h3><i class="fa-solid fa-trophy"></i> Top 10 Karyawan Jam Lembur</h3><div class="canvas-wrap"><canvas id="c_top_lembur"></canvas></div></div>

    <!-- ── TREN WAKTU ── -->
    <div class="grid-section-label"><i class="fa-solid fa-arrow-trend-up"></i> Tren Waktu</div>
    <div class="card wide"><h3><i class="fa-solid fa-arrow-trend-up"></i> Tren Kehadiran Harian (%)</h3><div class="canvas-wrap"><canvas id="c_trend_hadir"></canvas></div></div>
    <div class="card wide"><h3><i class="fa-solid fa-arrow-trend-down"></i> Tren Mangkir / Sakit / Cuti Harian</h3><div class="canvas-wrap"><canvas id="c_trend_absen"></canvas></div></div>
    <div class="card"><h3><i class="fa-solid fa-calendar-day"></i> Kehadiran per Tanggal Kalender</h3><div class="canvas-wrap"><canvas id="c_tgl_ke"></canvas></div></div>

    <!-- ── SISTEM ── -->
    <div class="grid-section-label"><i class="fa-solid fa-database"></i> Sistem</div>
    <div class="card"><h3><i class="fa-solid fa-file-import"></i> Riwayat Impor</h3><div class="canvas-wrap"><canvas id="c_import"></canvas></div></div>

</main>

<footer class="foot">
    <div><b>PT JHONLIN BARATAMA</b> · Dashboard Absensi Karyawan</div>
    <div class="dev">Dikembangkan oleh: <b>Mursalim AK</b> — Supervisor HR Operation</div>
</footer>

<div id="loader" class="loader hidden">
    <div class="loader-inner">
        <img src="assets/logo.png" onerror="this.src='assets/logo.svg'" class="loader-logo" alt="JB">
        <div class="loader-text">HADANG STUMAT...</div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0/dist/chartjs-plugin-datalabels.min.js"></script>
<script src="assets/dashboard.js?v=<?= $jsV ?>"></script>
<script src="assets/autologout.js"></script>
<?php if (is_supervisor()): ?>
<script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jspdf-autotable@3.8.2/dist/jspdf.plugin.autotable.min.js"></script>
<script>window.CURRENT_USER = <?= json_encode(['nama' => $me['nama'] ?: $me['username'], 'role' => $me['role']]) ?>;</script>
<?php $pdfV = @filemtime(__DIR__ . '/assets/report-pdf.js') ?: time(); ?>
<script src="assets/report-pdf.js?v=<?= $pdfV ?>"></script>
<?php endif; ?>
</body>
</html>
