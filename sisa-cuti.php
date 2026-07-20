<?php
require __DIR__ . '/auth.php';
require_login();
$me   = current_user();
$cssV = @filemtime(__DIR__ . '/assets/style.css') ?: time();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>PT JHONLIN BARATAMA · Sisa Cuti Karyawan</title>
<link rel="icon" type="image/png" href="assets/logo.png">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css?v=<?= $cssV ?>">
<style>
.page-header {
  padding: 22px 26px 0;
  display: flex; align-items: center; gap: 14px;
  margin-bottom: 20px;
}
.page-header .ph-icon {
  width: 46px; height: 46px;
  background: rgba(34,197,94,.15); border-radius: 12px;
  display: flex; align-items: center; justify-content: center;
  font-size: 20px; color: #4ade80;
}
.page-header h2 { font-size: 20px; font-weight: 800; }
.page-header p  { font-size: 12.5px; color: var(--muted); margin-top: 2px; }

.setup-wrap { padding: 0 26px; display: flex; flex-direction: column; gap: 16px; }
.panel {
  background: var(--card); border: 1px solid var(--line);
  border-radius: var(--radius); padding: 18px 20px;
}
.panel-title {
  font-size: 12px; font-weight: 800;
  text-transform: uppercase; letter-spacing: .6px;
  color: var(--muted); margin-bottom: 14px;
  display: flex; align-items: center; gap: 8px;
}
.panel-title i { color: #4ade80; font-size: 13px; }

#nik-input {
  width: 100%; min-height: 110px;
  background: var(--bg); border: 1px solid var(--line);
  color: var(--txt); padding: 12px 14px;
  border-radius: 10px; font-size: 13px;
  font-family: 'Inter', monospace; resize: vertical; line-height: 1.7;
}
#nik-input:focus { outline: none; border-color: #4ade80; }
.nik-meta { margin-top: 8px; display: flex; align-items: center; gap: 12px; font-size: 12px; color: var(--muted); }
.nik-count { background: rgba(34,197,94,.15); color: #4ade80; font-weight: 700; padding: 2px 10px; border-radius: 20px; font-size: 11.5px; }

.check-bar { padding: 0 26px; display: flex; align-items: center; gap: 14px; margin-top: 18px; }
.btn-cuti { font-size: 14px; font-weight: 800; padding: 12px 28px; border-color: rgba(34,197,94,.5); color: #4ade80; }
.btn-cuti:hover { background: rgba(34,197,94,.1); }

/* Results */
#results-section { padding: 22px 26px 40px; display: none; }
#results-section.visible { display: block; }

.info-bar {
  background: rgba(34,197,94,.08); border: 1px solid rgba(34,197,94,.2);
  border-radius: 12px; padding: 12px 16px; font-size: 13px;
  display: flex; flex-wrap: wrap; align-items: center; gap: 10px;
  margin-bottom: 16px;
}
.info-bar i { color: #4ade80; }

.not-found-box {
  background: rgba(239,68,68,.1); border: 1px solid rgba(239,68,68,.25);
  border-radius: 10px; padding: 10px 14px;
  font-size: 12.5px; color: #fca5a5; margin-bottom: 16px; display: none;
}
.not-found-box.visible { display: block; }

/* Download bar */
.download-bar { display: flex; align-items: center; gap: 10px; margin-bottom: 16px; }
.download-bar .label { font-size: 12px; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: .5px; }
.btn-dl { font-size: 12.5px; font-weight: 700; padding: 8px 16px; }
.btn-dl.excel { border-color: rgba(34,197,94,.4); color: #4ade80; }
.btn-dl.excel:hover { background: rgba(34,197,94,.12); border-color: #4ade80; }
.btn-dl.pdf   { border-color: rgba(239,68,68,.4);  color: #f87171; }
.btn-dl.pdf:hover   { background: rgba(239,68,68,.08); }

/* Summary cards */
.sum-cards {
  display: grid; grid-template-columns: repeat(4,1fr); gap: 12px; margin-bottom: 18px;
}
@media(max-width:860px){ .sum-cards { grid-template-columns: repeat(2,1fr); } }
.sum-card {
  background: var(--card); border: 1px solid var(--line);
  border-radius: 12px; padding: 14px 16px;
}
.sum-card .sc-label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; color: var(--muted); margin-bottom: 8px; }
.sum-card .sc-val   { font-size: 28px; font-weight: 800; line-height: 1; }
.sum-card .sc-sub   { font-size: 11.5px; color: var(--muted); margin-top: 4px; }

/* Table */
.res-table-wrap {
  background: var(--card); border: 1px solid var(--line);
  border-radius: var(--radius); overflow: hidden;
}
.res-table-scroll { max-height: 520px; overflow: auto; }
.res-table-scroll table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
.res-table-scroll thead th {
  position: sticky; top: 0; background: #1a2740;
  padding: 10px 12px; text-align: left; font-weight: 700; white-space: nowrap; z-index: 2;
}
.res-table-scroll tbody td {
  padding: 9px 12px; border-top: 1px solid var(--line); white-space: nowrap;
}
.res-table-scroll tbody tr:hover { background: rgba(34,197,94,.05); }

/* Progress bar for sisa cuti */
.sisa-bar-wrap { display: flex; align-items: center; gap: 8px; }
.sisa-bar { width: 70px; height: 6px; background: var(--line); border-radius: 4px; overflow: hidden; }
.sisa-fill { height: 100%; border-radius: 4px; }

/* Status badges */
.st-aktif   { background:rgba(34,197,94,.15);  color:#4ade80; padding:2px 9px; border-radius:20px; font-size:11px; font-weight:700; }
.st-expired { background:rgba(100,116,139,.18); color:#94a3b8; padding:2px 9px; border-radius:20px; font-size:11px; font-weight:700; }
.st-grace   { background:rgba(251,191,36,.15);  color:#fbbf24; padding:2px 9px; border-radius:20px; font-size:11px; font-weight:700; }
.st-belum   { background:rgba(148,163,184,.12); color:#64748b; padding:2px 9px; border-radius:20px; font-size:11px; }
.st-nodata  { background:rgba(239,68,68,.12);   color:#f87171; padding:2px 9px; border-radius:20px; font-size:11px; }

.empty-state { text-align:center; padding:48px 20px; color:var(--muted); font-size:14px; }
.empty-state i { font-size:36px; margin-bottom:14px; display:block; opacity:.4; }

/* Terpakai clickable */
.terpakai-link {
  color: #f87171; font-weight: 700;
  cursor: pointer; text-decoration: underline dotted;
  transition: color .15s;
}
.terpakai-link:hover { color: #fca5a5; }
.terpakai-link.zero  { color: var(--muted); cursor: default; text-decoration: none; }

/* Modal histori table */
.modal-tbl { width:100%; border-collapse:collapse; font-size:12.5px; }
.modal-tbl thead th {
  background:#1a2740; padding:8px 12px;
  text-align:left; font-weight:700; white-space:nowrap;
  position:sticky; top:0;
}
.modal-tbl tbody td { padding:8px 12px; border-top:1px solid var(--line); white-space:nowrap; }
.modal-tbl tbody tr:hover { background:rgba(34,197,94,.05); }

/* Search in table */
.res-table-top {
  padding: 12px 14px; border-bottom: 1px solid var(--line);
  display: flex; align-items: center; gap: 10px;
}
#tbl-search { background:var(--bg); border:1px solid var(--line); color:var(--txt); padding:7px 12px 7px 32px; border-radius:9px; font-size:13px; width:220px; }
#tbl-search:focus { outline:none; border-color:#4ade80; }
.tbl-search-wrap { position:relative; margin-left:auto; }
.tbl-search-wrap i { position:absolute; left:10px; top:50%; transform:translateY(-50%); color:var(--muted); font-size:12px; }
</style>
</head>
<body>

<!-- TOPBAR -->
<?php
$PAGE_SUBTITLE = 'Sisa Cuti Tahunan Karyawan';
require __DIR__ . '/navbar.php';
?>

<!-- PAGE HEADER -->
<div class="page-header">
  <div class="ph-icon"><i class="fa-solid fa-umbrella-beach"></i></div>
  <div>
    <h2>Sisa Cuti Tahunan (CT) Karyawan</h2>
    <p>Hitung sisa cuti per anniversary (TMK → TMK+1). Hanya karyawan bersistem CT yang ditampilkan.</p>
  </div>
</div>

<!-- INPUT PANEL -->
<div class="setup-wrap">
  <div class="panel">
    <div class="panel-title"><i class="fa-solid fa-id-card"></i> Input NIK Karyawan</div>
    <textarea id="nik-input" placeholder="Paste NIK karyawan di sini — pisahkan dengan Enter, koma, atau spasi.&#10;Contoh:&#10;10001&#10;10002, 10003"></textarea>
    <div class="nik-meta">
      <i class="fa-solid fa-circle-info"></i>
      Hanya karyawan dengan sistem CT yang akan tampil di hasil.
      <span class="nik-count" id="nik-count">0 NIK terdeteksi</span>
    </div>
  </div>
</div>

<!-- CHECK BUTTON -->
<div class="check-bar">
  <button class="btn btn-cuti" id="btn-cek" onclick="doCek()">
    <i class="fa-solid fa-magnifying-glass"></i> Cek Sisa Cuti
  </button>
  <button class="btn" onclick="resetAll()" style="color:var(--muted)">
    <i class="fa-solid fa-rotate-left"></i> Reset
  </button>
  <span id="cek-status" style="font-size:12.5px;color:var(--muted)"></span>
  <a href="kelola-tipe-karyawan.php" class="btn" style="margin-left:auto;font-size:12.5px;color:var(--muted)">
    <i class="fa-solid fa-users-gear"></i> Belum ada data? Isi tipe karyawan dulu
  </a>
</div>

<!-- RESULTS -->
<section id="results-section">

  <div class="info-bar" id="info-bar">
    <i class="fa-solid fa-circle-check"></i>
    <span id="info-text"></span>
  </div>

  <div class="not-found-box" id="not-found-box">
    <i class="fa-solid fa-triangle-exclamation"></i>
    <b>NIK tidak ditemukan / bukan sistem CT:</b> <span id="not-found-list"></span>
  </div>

  <!-- Summary cards -->
  <div class="sum-cards">
    <div class="sum-card">
      <div class="sc-label"><i class="fa-solid fa-users"></i> Total CT</div>
      <div class="sc-val" id="sc-total">0</div>
      <div class="sc-sub">karyawan ditemukan</div>
    </div>
    <div class="sum-card">
      <div class="sc-label" style="color:#4ade80"><i class="fa-solid fa-circle-check"></i> Masih Punya Sisa</div>
      <div class="sc-val" id="sc-ada-sisa" style="color:#4ade80">0</div>
      <div class="sc-sub">sisa cuti > 0</div>
    </div>
    <div class="sum-card">
      <div class="sc-label" style="color:#f87171"><i class="fa-solid fa-circle-xmark"></i> Cuti Habis</div>
      <div class="sc-val" id="sc-habis" style="color:#f87171">0</div>
      <div class="sc-sub">sisa = 0 hari</div>
    </div>
    <div class="sum-card">
      <div class="sc-label" style="color:#fbbf24"><i class="fa-solid fa-hourglass-half"></i> Rata-rata Sisa</div>
      <div class="sc-val" id="sc-rata" style="color:#fbbf24">0</div>
      <div class="sc-sub">hari per karyawan</div>
    </div>
  </div>

  <!-- Download -->
  <div class="download-bar">
    <span class="label"><i class="fa-solid fa-download"></i> Download</span>
    <button class="btn btn-dl excel" onclick="downloadExcel()">
      <i class="fa-solid fa-file-excel"></i> Excel (.xlsx)
    </button>
    <button class="btn btn-dl pdf" onclick="downloadPDF()">
      <i class="fa-solid fa-file-pdf"></i> PDF Formal
    </button>
  </div>

  <!-- Table -->
  <div class="res-table-wrap">
    <div class="res-table-top">
      <i class="fa-solid fa-umbrella-beach" style="color:#4ade80"></i>
      <span style="font-size:13px;font-weight:700">Rincian Sisa Cuti per Karyawan</span>
      <div class="tbl-search-wrap">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" id="tbl-search" placeholder="Cari nama / NIK…" oninput="filterTable()">
      </div>
    </div>
    <div class="res-table-scroll">
      <table id="main-table">
        <thead>
          <tr>
            <th>#</th>
            <th>NIK</th>
            <th>Nama</th>
            <th>Departemen</th>
            <th>Lokasi</th>
            <th>Tipe</th>
            <th>TMK</th>
            <th>Masa Kerja</th>
            <th>Periode Anniversary</th>
            <th>Jatah</th>
            <th>Terpakai</th>
            <th>Sisa</th>
            <th>Indikator</th>
            <th>Expired</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody id="main-tbody"></tbody>
      </table>
    </div>
  </div>

</section>

<!-- FOOTER -->
<footer class="foot" style="margin-top:34px">
  <div><b>PT JHONLIN BARATAMA</b> · Sisa Cuti Tahunan Karyawan</div>
  <div class="dev">Dikembangkan oleh: <b>Mursalim AK</b> — Supervisor HR Operation</div>
</footer>

<!-- MODAL HISTORI CT -->
<div id="ct-modal-overlay" onclick="closeCtModal()" style="
  display:none; position:fixed; inset:0; z-index:200;
  background:rgba(0,0,0,.6); backdrop-filter:blur(3px);
  align-items:center; justify-content:center;
"></div>
<div id="ct-modal" style="
  display:none; position:fixed; z-index:201;
  top:50%; left:50%; transform:translate(-50%,-50%);
  width:min(640px,94vw);
  background:var(--card); border:1px solid var(--line);
  border-radius:16px; overflow:hidden;
  box-shadow:0 24px 64px rgba(0,0,0,.5);
">
  <!-- Header -->
  <div style="background:#1a2740; padding:16px 20px; display:flex; align-items:center; gap:12px; border-bottom:1px solid var(--line)">
    <div style="width:36px;height:36px;background:rgba(34,197,94,.15);border-radius:10px;display:flex;align-items:center;justify-content:center">
      <i class="fa-solid fa-umbrella-beach" style="color:#4ade80;font-size:15px"></i>
    </div>
    <div>
      <div id="modal-title" style="font-size:14px;font-weight:800"></div>
      <div id="modal-subtitle" style="font-size:11.5px;color:var(--muted);margin-top:2px"></div>
    </div>
    <button onclick="closeCtModal()" style="margin-left:auto;background:none;border:none;color:var(--muted);font-size:18px;cursor:pointer;padding:4px 8px;border-radius:6px">
      <i class="fa-solid fa-xmark"></i>
    </button>
  </div>
  <!-- Body -->
  <div style="max-height:420px; overflow:auto; padding:16px 20px">
    <div id="modal-body"></div>
  </div>
</div>

<!-- LOADER -->
<div id="loader" class="loader hidden">
  <div class="loader-inner">
    <img src="assets/logo.png" onerror="this.src='assets/logo.svg'" class="loader-logo" alt="JB">
    <div class="loader-text">MEMUAT DATA...</div>
  </div>
</div>

<!-- SheetJS -->
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
<!-- jsPDF -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
<script>
const ME_NAMA = <?= json_encode($me['nama'] ?: $me['username']) ?>;

let _data     = [];
let _filtered = [];

/* ── NIK input ── */
document.getElementById('nik-input').addEventListener('input', updateNikCount);

function parseNIKs() {
  const raw = document.getElementById('nik-input').value;
  return [...new Set(
    raw.split(/[\s,;]+/).map(s => s.trim()).filter(s => /^\d+$/.test(s)).map(Number)
  )].filter(n => n > 0);
}

function updateNikCount() {
  const n  = parseNIKs().length;
  const el = document.getElementById('nik-count');
  el.textContent = n + ' NIK terdeteksi';
  el.style.background = n > 0 ? 'rgba(34,197,94,.15)' : 'rgba(239,68,68,.18)';
  el.style.color      = n > 0 ? '#4ade80' : '#fca5a5';
}

/* ── Main check ── */
async function doCek() {
  const niks = parseNIKs();
  if (!niks.length) { alert('Masukkan minimal 1 NIK.'); return; }

  showLoader(true);
  document.getElementById('btn-cek').disabled   = true;
  document.getElementById('cek-status').textContent = 'Memuat…';

  try {
    const res  = await fetch('api.php?action=sisa_cuti&niks=' + niks.join(','));
    const data = await res.json();
    if (data.error) { alert('Error: ' + data.error); return; }

    _data     = data.result || [];
    _filtered = _data;

    renderInfoBar(data, niks.length);
    renderSummaryCards(_data);
    renderTable(_data);

    document.getElementById('results-section').classList.add('visible');
    document.getElementById('results-section').scrollIntoView({ behavior: 'smooth', block: 'start' });
    document.getElementById('cek-status').textContent = 'Selesai.';

  } catch(e) {
    alert('Gagal memuat data. Periksa koneksi.');
    console.error(e);
  } finally {
    showLoader(false);
    document.getElementById('btn-cek').disabled = false;
  }
}

function renderInfoBar(data, totalInput) {
  const found    = (data.result || []).length;
  const nf       = data.not_found || [];
  document.getElementById('info-text').innerHTML =
    `<b>${found}</b> karyawan CT ditemukan dari <b>${totalInput}</b> NIK yang diinput`;

  const nfBox = document.getElementById('not-found-box');
  if (nf.length) {
    document.getElementById('not-found-list').textContent = nf.join(', ');
    nfBox.classList.add('visible');
  } else {
    nfBox.classList.remove('visible');
  }
}

function renderSummaryCards(data) {
  // Satu karyawan bisa punya 2 baris (grace + berjalan) — kelompokkan per NIK dulu supaya tidak double-count
  const grouped = new Map();
  data.forEach(r => {
    if (!grouped.has(r.nik)) grouped.set(r.nik, []);
    grouped.get(r.nik).push(r);
  });

  let ctCount = 0, adaSisa = 0, habis = 0, sumSisa = 0;
  grouped.forEach(rows => {
    if (rows[0].status === 'belum_berhak') return;
    ctCount++;
    const totalSisa = rows.reduce((s,r) => s + (r.sisa ?? 0), 0);
    if (totalSisa > 0) adaSisa++; else habis++;
    sumSisa += totalSisa;
  });
  const rata = ctCount ? (sumSisa / ctCount).toFixed(1) : 0;

  document.getElementById('sc-total').textContent   = grouped.size;
  document.getElementById('sc-ada-sisa').textContent = adaSisa;
  document.getElementById('sc-habis').textContent    = habis;
  document.getElementById('sc-rata').textContent     = rata;
}

function renderTable(data) {
  const tbody = document.getElementById('main-tbody');
  if (!data.length) {
    tbody.innerHTML = `<tr><td colspan="15" class="empty-state">
      <i class="fa-solid fa-inbox"></i>Tidak ada data.</td></tr>`;
    return;
  }

  tbody.innerHTML = data.map((r, i) => {
    if (r.status === 'belum_berhak') {
      return `<tr>
        <td style="color:var(--muted)">${i+1}</td>
        <td style="color:var(--pri);font-weight:700">${r.nik}</td>
        <td style="font-weight:600">${r.nama||'—'}</td>
        <td>${r.departemen||'—'}</td>
        <td>${r.lokasi||'—'}</td>
        <td>${tipeBadge(r.tipe_karyawan)}</td>
        <td>${fmtTgl(r.tmk)}</td>
        <td style="color:var(--muted)">${r.masa_kerja} bulan</td>
        <td colspan="6" style="color:var(--muted);font-style:italic">Belum genap 1 tahun masa kerja</td>
        <td><span class="st-belum">Belum Berhak</span></td>
      </tr>`;
    }

    const jatah    = r.jatah    || 0;
    const terpakai = r.terpakai || 0;
    const sisa     = r.sisa     ?? 0;
    const isOver   = sisa < 0;
    const pct      = jatah > 0 ? Math.max(0, Math.round(sisa / jatah * 100)) : 0;
    const fillColor = isOver ? '#f87171' : sisa === 0 ? '#f87171' : sisa <= 3 ? '#fbbf24' : '#4ade80';
    const sisaColor = isOver ? '#f87171' : sisa === 0 ? '#f87171' : sisa <= 3 ? '#fbbf24' : '#4ade80';

    const periodeLabel = r.periode_tipe === 'grace' ? '<span style="color:#fbbf24;font-weight:700">[Lalu] </span>'
      : r.periode_tipe === 'berjalan' ? '<span style="color:#4ade80;font-weight:700">[Berjalan] </span>' : '';
    const periodeStr = r.periode_dari && r.periode_sd
      ? `${periodeLabel}${fmtTgl(r.periode_dari)} s/d ${fmtTgl(r.periode_sd)}` : '—';
    const jatahStr = (r.periode_tipe === 'berjalan' && r.jatah_penuh && r.jatah_penuh !== jatah)
      ? `${jatah} <span style="color:var(--muted);font-size:10px">/ ${r.jatah_penuh}</span>` : `${jatah}`;

    const masaThn = Math.floor(r.masa_kerja / 12);
    const masaBln = r.masa_kerja % 12;
    const masaStr = masaThn + ' thn' + (masaBln ? ` ${masaBln} bln` : '');

    let stBadge;
    if (r.periode_tipe === 'grace') {
      stBadge = '<span class="st-grace"><i class="fa-solid fa-hourglass-half" style="font-size:9px"></i> Grace Period</span>';
    } else if (r.status === 'expired') {
      stBadge = '<span class="st-expired"><i class="fa-solid fa-circle-xmark" style="font-size:9px"></i> Expired</span>';
    } else {
      stBadge = '<span class="st-aktif"><i class="fa-solid fa-circle-dot" style="font-size:9px"></i> Aktif</span>';
    }

    return `<tr>
      <td style="color:var(--muted)">${i+1}</td>
      <td style="color:var(--pri);font-weight:700">${r.nik}</td>
      <td style="font-weight:600">${r.nama||'—'}</td>
      <td>${r.departemen||'—'}</td>
      <td>${r.lokasi||'—'}</td>
      <td>${tipeBadge(r.tipe_karyawan)}</td>
      <td>${fmtTgl(r.tmk)}</td>
      <td>${masaStr}</td>
      <td style="font-size:11.5px;color:var(--muted)">${periodeStr}</td>
      <td style="font-weight:700">${jatahStr}</td>
      <td>
        <span class="terpakai-link ${terpakai === 0 ? 'zero' : ''}"
          ${terpakai > 0 ? `onclick="showCtHistory(${r.nik},'${r.nama}','${r.periode_dari}','${r.periode_sd}')"` : ''}>
          ${terpakai}
        </span>
      </td>
      <td style="color:${sisaColor};font-weight:800;font-size:14px">
        ${isOver ? `<span title="Melebihi jatah">${sisa} ⚠</span>` : sisa}
      </td>
      <td>
        <div class="sisa-bar-wrap">
          <div class="sisa-bar">
            <div class="sisa-fill" style="width:${pct}%;background:${fillColor}"></div>
          </div>
          <span style="font-size:11px;color:var(--muted)">${pct}%</span>
        </div>
      </td>
      <td style="font-size:11.5px;color:var(--muted)">${fmtTgl(r.expired)}</td>
      <td>${stBadge}</td>
    </tr>`;
  }).join('');
}

function tipeBadge(tipe) {
  if (tipe === 'Lokal')     return '<span style="background:rgba(99,102,241,.18);color:#a5b4fc;padding:2px 8px;border-radius:20px;font-size:11px;font-weight:700">Lokal</span>';
  if (tipe === 'Non-Lokal') return '<span style="background:rgba(251,191,36,.18);color:#fbbf24;padding:2px 8px;border-radius:20px;font-size:11px;font-weight:700">Non-Lokal</span>';
  return '<span style="color:var(--muted);font-size:11px">—</span>';
}

function fmtTgl(s) {
  if (!s) return '—';
  return new Date(s).toLocaleDateString('id-ID', { day:'numeric', month:'short', year:'numeric' });
}

/* ── Filter ── */
function filterTable() {
  const q = document.getElementById('tbl-search').value.toLowerCase();
  _filtered = q
    ? _data.filter(r => (r.nama||'').toLowerCase().includes(q) || String(r.nik).includes(q))
    : _data;
  renderTable(_filtered);
}

/* ── Reset ── */
function resetAll() {
  document.getElementById('nik-input').value = '';
  updateNikCount();
  _data = []; _filtered = [];
  document.getElementById('results-section').classList.remove('visible');
  document.getElementById('cek-status').textContent = '';
}

/* ── Loader ── */
function showLoader(show) {
  document.getElementById('loader').classList.toggle('hidden', !show);
}

/* ═══════════════════════════════════════════
   DOWNLOAD EXCEL
═══════════════════════════════════════════ */
function downloadExcel() {
  if (!_data.length) { alert('Tidak ada data.'); return; }
  const wb = XLSX.utils.book_new();
  const headers = ['NIK','Nama','Departemen','Lokasi','Tipe','TMK','Masa Kerja','Periode Tipe',
    'Periode Dari','Periode SD','Jatah (hari)','Terpakai','Sisa','Expired','Status'];
  const rows = _data.map(r => {
    const masaThn = Math.floor(r.masa_kerja/12);
    const masaBln = r.masa_kerja%12;
    return [
      r.nik, r.nama, r.departemen, r.lokasi, r.tipe_karyawan||'—',
      r.tmk||'—',
      masaThn+'thn'+(masaBln?` ${masaBln}bln`:''),
      r.periode_tipe === 'grace' ? 'Periode Lalu (Grace)' : r.periode_tipe === 'berjalan' ? 'Periode Berjalan' : '—',
      r.periode_dari||'—', r.periode_sd||'—',
      r.jatah||0, r.terpakai||0, r.sisa||0,
      r.expired||'—',
      r.status==='belum_berhak' ? 'Belum Berhak' :
      r.periode_tipe==='grace'  ? 'Grace Period' :
      r.status==='expired'      ? 'Expired'       : 'Aktif',
    ];
  });
  const ws = XLSX.utils.aoa_to_sheet([
    [`Laporan Sisa Cuti Tahunan (CT) — PT JHONLIN BARATAMA`],
    [`Dicetak: ${new Date().toLocaleDateString('id-ID')}`],
    [],
    headers, ...rows,
  ]);
  ws['!cols'] = [{wch:12},{wch:28},{wch:20},{wch:14},{wch:12},{wch:14},
    {wch:12},{wch:16},{wch:14},{wch:14},{wch:12},{wch:10},{wch:8},{wch:14},{wch:14}];
  XLSX.utils.book_append_sheet(wb, ws, 'Sisa Cuti CT');
  XLSX.writeFile(wb, `Sisa_Cuti_CT_${new Date().toISOString().slice(0,10)}.xlsx`);
}

/* ═══════════════════════════════════════════
   DOWNLOAD PDF
═══════════════════════════════════════════ */
async function downloadPDF() {
  if (!_data.length) { alert('Tidak ada data.'); return; }
  showLoader(true);
  try {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });
    const PW = doc.internal.pageSize.getWidth();
    const PH = doc.internal.pageSize.getHeight();
    const MG = 12;

    let logoB64 = null;
    try {
      const resp = await fetch('assets/logo.png');
      const blob = await resp.blob();
      logoB64 = await new Promise(res => {
        const fr = new FileReader(); fr.onload = () => res(fr.result); fr.readAsDataURL(blob);
      });
    } catch(_) {}

    const pagesWithHdr = new Set();
    function drawHeader() {
      const pg = doc.internal.getCurrentPageInfo().pageNumber;
      if (pagesWithHdr.has(pg)) return;
      pagesWithHdr.add(pg);
      doc.setFillColor(15,23,42); doc.rect(0,0,PW,26,'F');
      doc.setFillColor(34,197,94); doc.rect(0,26,PW,0.8,'F');
      let txtX = MG;
      if (logoB64) { doc.addImage(logoB64,'PNG',MG,5,16,16); txtX = MG+19; }
      doc.setFont('helvetica','bold'); doc.setFontSize(11); doc.setTextColor(248,250,252);
      doc.text('PT JHONLIN BARATAMA', txtX, 12);
      doc.setFont('helvetica','normal'); doc.setFontSize(8); doc.setTextColor(148,163,184);
      doc.text('Laporan Sisa Cuti Tahunan (CT) Karyawan', txtX, 19);
      const now = new Date();
      const tgl = now.toLocaleDateString('id-ID',{day:'numeric',month:'long',year:'numeric'});
      const jam = now.toLocaleTimeString('id-ID',{hour:'2-digit',minute:'2-digit'});
      doc.setFontSize(7.5); doc.setTextColor(134,239,172);
      doc.text(`Dicetak oleh : ${ME_NAMA}`, PW-MG, 10, {align:'right'});
      doc.text(`Tanggal / Jam : ${tgl}, ${jam}`, PW-MG, 16, {align:'right'});
    }

    drawHeader();
    doc.autoTable({
      margin: {left:MG, right:MG, top:30},
      styles: {fontSize:7.5, cellPadding:1.8, overflow:'linebreak', textColor:[30,41,59]},
      headStyles: {fillColor:[20,83,45], textColor:255, fontStyle:'bold', fontSize:8},
      alternateRowStyles: {fillColor:[240,253,244]},
      tableLineColor:[209,250,229], tableLineWidth:0.1,
      didDrawPage: () => drawHeader(),
      head: [['#','NIK','Nama','Departemen','Lokasi','Tipe','TMK','Masa Kerja','Periode',
              'Periode Anniversary','Jatah','Terpakai','Sisa','Expired','Status']],
      body: _data.map((r,i) => {
        const masaThn = Math.floor(r.masa_kerja/12);
        const masaBln = r.masa_kerja%12;
        const periodeStr = r.periode_dari && r.periode_sd
          ? `${r.periode_dari} s/d ${r.periode_sd}` : '—';
        return [
          i+1, r.nik, r.nama||'—', r.departemen||'—', r.lokasi||'—',
          r.tipe_karyawan||'—', r.tmk||'—',
          masaThn+'thn'+(masaBln?` ${masaBln}bln`:''),
          r.periode_tipe === 'grace' ? 'Lalu (Grace)' : r.periode_tipe === 'berjalan' ? 'Berjalan' : '—',
          periodeStr,
          r.jatah||0, r.terpakai||0, r.sisa||0,
          r.expired||'—',
          r.status==='belum_berhak' ? 'Belum Berhak' :
          r.periode_tipe==='grace'  ? 'Grace Period' :
          r.status==='expired'      ? 'Expired'       : 'Aktif',
        ];
      }),
      columnStyles: {0:{cellWidth:7},1:{cellWidth:16},2:{cellWidth:30},9:{cellWidth:26}},
    });

    const totalPg = doc.internal.getNumberOfPages();
    for (let pg=1; pg<=totalPg; pg++) {
      doc.setPage(pg);
      doc.setFontSize(7.5); doc.setTextColor(150);
      doc.text(`Halaman ${pg}/${totalPg}`, PW/2, PH-4, {align:'center'});
      doc.text('PT JHONLIN BARATAMA — Laporan Resmi · Sistem HR', MG, PH-4);
    }

    doc.save(`Sisa_Cuti_CT_${new Date().toISOString().slice(0,10)}.pdf`);
  } catch(e) {
    alert('Gagal generate PDF: ' + e.message);
  } finally {
    showLoader(false);
  }
}

/* ═══════════════════════════════════════════
   MODAL HISTORI CT
═══════════════════════════════════════════ */
async function showCtHistory(nik, nama, dari, sd) {
  // Tampilkan modal dengan loading
  document.getElementById('modal-title').textContent    = nama;
  document.getElementById('modal-subtitle').textContent = `NIK ${nik} · Periode: ${fmtTgl(dari)} s/d ${fmtTgl(sd)}`;
  document.getElementById('modal-body').innerHTML =
    '<div style="text-align:center;padding:32px;color:var(--muted)"><i class="fa-solid fa-spinner fa-spin"></i> Memuat…</div>';
  document.getElementById('ct-modal-overlay').style.display = 'flex';
  document.getElementById('ct-modal').style.display         = 'block';

  try {
    const params = new URLSearchParams({ action: 'ct_history', nik, dari, sd });
    const res  = await fetch('api.php?' + params);
    const data = await res.json();

    if (data.error) {
      document.getElementById('modal-body').innerHTML =
        `<div style="color:#f87171;text-align:center;padding:24px">${data.error}</div>`;
      return;
    }

    if (!data.length) {
      document.getElementById('modal-body').innerHTML =
        '<div style="text-align:center;padding:32px;color:var(--muted)"><i class="fa-solid fa-inbox"></i><br>Tidak ada record CT ditemukan.</div>';
      return;
    }

    document.getElementById('modal-body').innerHTML = `
      <div style="margin-bottom:10px;font-size:12px;color:var(--muted)">
        <i class="fa-solid fa-circle-check" style="color:#4ade80"></i>
        <b style="color:#4ade80">${data.length}</b> hari cuti digunakan
      </div>
      <table class="modal-tbl">
        <thead>
          <tr>
            <th>#</th><th>Tanggal</th><th>Hari</th><th>Shift</th><th>Keterangan</th>
          </tr>
        </thead>
        <tbody>
          ${data.map((r, i) => `<tr>
            <td style="color:var(--muted)">${i + 1}</td>
            <td style="font-weight:600;color:#4ade80">${fmtTgl(r.tanggal)}</td>
            <td>${r.hari || '—'}</td>
            <td>${r.shift || '—'}</td>
            <td style="color:var(--muted);font-size:12px">${r.deskripsi_absen || r.kategori_absen || '—'}</td>
          </tr>`).join('')}
        </tbody>
      </table>
    `;
  } catch(e) {
    document.getElementById('modal-body').innerHTML =
      `<div style="color:#f87171;text-align:center;padding:24px">Gagal memuat: ${e.message}</div>`;
  }
}

function closeCtModal() {
  document.getElementById('ct-modal-overlay').style.display = 'none';
  document.getElementById('ct-modal').style.display         = 'none';
}

// Tutup modal dengan Escape
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeCtModal(); });

/* Init */
updateNikCount();
</script>
<script src="assets/autologout.js"></script>
</body>
</html>
