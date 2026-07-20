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
<title>PT JHONLIN BARATAMA · Kelola Tipe Karyawan</title>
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
  background: rgba(99,102,241,.18); border-radius: 12px;
  display: flex; align-items: center; justify-content: center;
  font-size: 20px; color: var(--pri);
}
.page-header h2 { font-size: 20px; font-weight: 800; }
.page-header p  { font-size: 12.5px; color: var(--muted); margin-top: 2px; }

.toolbar {
  padding: 0 26px;
  display: flex; align-items: center; gap: 10px;
  flex-wrap: wrap; margin-bottom: 16px;
}
.toolbar input[type=text], .toolbar select {
  background: var(--card); border: 1px solid var(--line);
  color: var(--txt); padding: 8px 12px;
  border-radius: 9px; font-size: 13px; font-family: 'Inter', sans-serif;
}
.toolbar input[type=text] { width: 220px; }
.toolbar input[type=text]:focus, .toolbar select:focus {
  outline: none; border-color: var(--pri);
}

.table-wrap {
  margin: 0 26px 32px;
  background: var(--card); border: 1px solid var(--line);
  border-radius: var(--radius); overflow: hidden;
}
.table-scroll { max-height: 600px; overflow: auto; }
.ktable { width: 100%; border-collapse: collapse; font-size: 13px; }
.ktable thead th {
  position: sticky; top: 0; background: #1a2740;
  padding: 10px 12px; text-align: left;
  font-weight: 700; white-space: nowrap; z-index: 2;
}
.ktable thead th.cb-col { width: 36px; text-align: center; }
.ktable tbody td {
  padding: 9px 12px; border-top: 1px solid var(--line);
  white-space: nowrap;
}
.ktable tbody tr:hover { background: rgba(99,102,241,.06); }
.ktable tbody tr.dirty { background: rgba(251,191,36,.06); }

/* Inline select */
.sel-tipe, .sel-sc {
  background: var(--bg); border: 1px solid var(--line);
  color: var(--txt); padding: 5px 8px;
  border-radius: 7px; font-size: 12px; font-family: 'Inter', sans-serif;
  cursor: pointer;
}
.sel-tipe:focus, .sel-sc:focus { outline: none; border-color: var(--pri); }

/* Badge pills (static display) */
.badge-lokal    { background:rgba(99,102,241,.18); color:#a5b4fc; padding:2px 9px; border-radius:20px; font-size:11px; font-weight:700; }
.badge-nonlokal { background:rgba(251,191,36,.18);  color:#fbbf24; padding:2px 9px; border-radius:20px; font-size:11px; font-weight:700; }
.badge-ct  { background:rgba(34,197,94,.15);  color:#4ade80; padding:2px 9px; border-radius:20px; font-size:11px; font-weight:700; }
.badge-fb  { background:rgba(56,189,248,.15); color:#38bdf8; padding:2px 9px; border-radius:20px; font-size:11px; font-weight:700; }
.badge-nil { background:rgba(148,163,184,.12); color:#64748b; padding:2px 9px; border-radius:20px; font-size:11px; }

/* Stat bar */
.stat-bar {
  padding: 10px 26px 14px;
  display: flex; gap: 20px; flex-wrap: wrap;
  font-size: 12.5px; color: var(--muted);
}
.stat-bar b { color: var(--txt); }

/* Bulk bar */
.bulk-bar {
  padding: 10px 26px;
  display: none; align-items: center; gap: 10px;
  background: rgba(99,102,241,.08);
  border-top: 1px solid rgba(99,102,241,.2);
  flex-wrap: wrap;
}
.bulk-bar.visible { display: flex; }
.bulk-bar .label { font-size: 12.5px; font-weight: 700; color: #a5b4fc; }

/* Save bar */
.save-bar {
  position: fixed; bottom: 0; left: 0; right: 0;
  background: var(--card); border-top: 1px solid var(--line);
  padding: 12px 26px; display: none;
  align-items: center; gap: 14px; z-index: 100;
}
.save-bar.visible { display: flex; }
.save-bar .dirty-count { font-size: 13px; color: #fbbf24; font-weight: 700; }

/* Empty */
.empty-row td { text-align: center; padding: 48px; color: var(--muted); }
</style>
</head>
<body>

<!-- TOPBAR -->
<header class="topbar">
  <div class="brand">
    <img src="assets/logo.png" onerror="this.onerror=null;this.src='assets/logo.svg'" class="brand-logo" alt="JB">
    <div>
      <h1>PT JHONLIN BARATAMA</h1>
      <span class="subtitle">Kelola Tipe & Sistem Cuti Karyawan</span>
    </div>
  </div>
  <div class="topbar-actions">
    <span class="who">
      <i class="fa-solid fa-user-shield"></i>
      <?= htmlspecialchars($me['nama'] ?: $me['username']) ?>
      <span class="badge <?= $me['role'] === 'supervisor' ? 'absen' : 'hadir' ?>"><?= $me['role'] ?></span>
    </span>
    <a href="index.php"       class="btn"><i class="fa-solid fa-chart-line"></i> Dashboard</a>
    <a href="sisa-cuti.php"   class="btn" style="border-color:rgba(34,197,94,.4);color:#4ade80"><i class="fa-solid fa-umbrella-beach"></i> Sisa Cuti</a>
    <a href="cek-record.php"  class="btn"><i class="fa-solid fa-clipboard-list"></i> Cek Record</a>
    <a href="logout.php"      class="btn"><i class="fa-solid fa-right-from-bracket"></i> Keluar</a>
  </div>
</header>

<!-- PAGE HEADER -->
<div class="page-header">
  <div class="ph-icon"><i class="fa-solid fa-users-gear"></i></div>
  <div>
    <h2>Kelola Tipe &amp; Sistem Cuti Karyawan</h2>
    <p>Atur status Lokal/Non-Lokal dan sistem cuti (CT/FB) per karyawan. Perubahan tersimpan ke database master.</p>
  </div>
</div>

<!-- STAT BAR -->
<div class="stat-bar" id="stat-bar">
  <span>Memuat data…</span>
</div>

<!-- TOOLBAR -->
<div class="toolbar">
  <div style="position:relative">
    <i class="fa-solid fa-magnifying-glass" style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--muted);font-size:12px"></i>
    <input type="text" id="q-input" placeholder="Cari nama / NIK…" style="padding-left:30px" oninput="debounceLoad()">
  </div>
  <select id="dept-filter" onchange="loadData()">
    <option value="">Semua Departemen</option>
  </select>
  <select id="lokasi-filter" onchange="loadData()">
    <option value="">Semua Lokasi</option>
  </select>
  <select id="filter-tipe" onchange="loadData()">
    <option value="">Semua Tipe</option>
    <option value="Lokal">Lokal</option>
    <option value="Non-Lokal">Non-Lokal</option>
    <option value="__EMPTY__">— Belum diisi</option>
  </select>
  <select id="filter-sc" onchange="loadData()">
    <option value="">Semua Sistem Cuti</option>
    <option value="CT">CT</option>
    <option value="FB">FB</option>
    <option value="__EMPTY__">— Belum ada FB/CT</option>
  </select>
  <button class="btn primary" onclick="saveAll()" id="btn-save" style="display:none;margin-left:auto">
    <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
  </button>
<span id="save-status" style="font-size:12px;color:var(--muted)"></span>
</div>

<!-- BULK BAR -->
<div class="bulk-bar" id="bulk-bar">
  <span class="label"><i class="fa-solid fa-check-square"></i> <span id="bulk-count">0</span> dipilih</span>
  <span style="color:var(--muted);font-size:12px">Set semua ke:</span>
  <button class="btn" onclick="bulkSet('tipe','Lokal')" style="font-size:12px;padding:6px 12px">Lokal</button>
  <button class="btn" onclick="bulkSet('tipe','Non-Lokal')" style="font-size:12px;padding:6px 12px">Non-Lokal</button>
  <span style="color:var(--line)">|</span>
  <button class="btn" onclick="bulkSet('sc','CT')" style="font-size:12px;padding:6px 12px;border-color:rgba(34,197,94,.4);color:#4ade80">CT</button>
  <button class="btn" onclick="bulkSet('sc','FB')" style="font-size:12px;padding:6px 12px;border-color:rgba(56,189,248,.4);color:#38bdf8">FB</button>
  <span style="color:var(--line)">|</span>
  <button class="btn" onclick="clearSelection()" style="font-size:12px;padding:6px 12px;color:var(--muted)"><i class="fa-solid fa-xmark"></i> Batal</button>
</div>

<!-- TABLE -->
<div class="table-wrap">
  <div class="table-scroll">
    <table class="ktable" id="ktable">
      <thead>
        <tr>
          <th class="cb-col"><input type="checkbox" id="cb-all" onchange="toggleAll(this)"></th>
          <th>#</th>
          <th>NIK</th>
          <th>Nama</th>
          <th>Departemen</th>
          <th>Lokasi</th>
          <th>Jabatan</th>
          <th>Tipe Karyawan</th>
          <th>Sistem Cuti</th>
        </tr>
      </thead>
      <tbody id="ktbody">
        <tr class="empty-row"><td colspan="9"><i class="fa-solid fa-spinner fa-spin"></i> Memuat…</td></tr>
      </tbody>
    </table>
  </div>
</div>

<!-- SAVE BAR (fixed bottom) -->
<div class="save-bar" id="save-bar">
  <i class="fa-solid fa-circle-dot" style="color:#fbbf24"></i>
  <span class="dirty-count" id="dirty-label">0 perubahan belum disimpan</span>
  <button class="btn primary btn-check" onclick="saveAll()">
    <i class="fa-solid fa-floppy-disk"></i> Simpan Semua
  </button>
  <button class="btn" onclick="discardChanges()" style="color:var(--muted)">
    <i class="fa-solid fa-rotate-left"></i> Buang Perubahan
  </button>
</div>

<!-- LOADER -->
<div id="loader" class="loader hidden">
  <div class="loader-inner">
    <img src="assets/logo.png" onerror="this.src='assets/logo.svg'" class="loader-logo" alt="JB">
    <div class="loader-text">MEMUAT DATA...</div>
  </div>
</div>

<script>
/* ═══════════════════════════════════
   STATE
═══════════════════════════════════ */
let _allRows   = [];   // raw from API (max 500 ditampilkan)
let _viewRows  = [];   // after client filter
let _dirty     = {};   // { nik: { tipe, sc } }
let _selected  = new Set();
let _deptList  = [];
let _lokasiList = [];
let _totals    = null; // stat real dari DB (tanpa limit)

/* ═══════════════════════════════════
   INIT
═══════════════════════════════════ */
(async function init() {
  // Migration kolom tipe_karyawan/sistem_cuti sudah tidak dijalankan otomatis
  // di setiap page load — kolom sudah ada di tabel karyawan sejak awal.
  // Tiap page load lama membuka 3 koneksi DB terpisah (migration + meta + list);
  // sekarang jadi 2, untuk menghemat kuota max_connections_per_hour di hosting.
  // Panggil runMigration() manual dari console browser kalau memang perlu
  // re-cek skema kolom (misal setelah restore DB baru).
  await loadDepts();
  await loadData();
})();

async function runMigration() {
  try {
    const r = await fetch('api.php?action=migrate_tipe_karyawan');
    const d = await r.json();
    if (d.error) console.warn('Migration:', d.error);
  } catch(e) { console.warn('Migration fetch error', e); }
}

async function loadDepts() {
  try {
    const r = await fetch('api.php?action=meta');
    const d = await r.json();
    _deptList = d.departemen || [];
    const sel = document.getElementById('dept-filter');
    _deptList.forEach(dep => {
      const o = document.createElement('option');
      o.value = dep; o.textContent = dep;
      sel.appendChild(o);
    });

    _lokasiList = d.lokasi_karyawan || [];
    const selLok = document.getElementById('lokasi-filter');
    _lokasiList.forEach(lok => {
      const o = document.createElement('option');
      o.value = lok; o.textContent = lok;
      selLok.appendChild(o);
    });
  } catch(e) {}
}

let _debTimer = null;
function debounceLoad() {
  clearTimeout(_debTimer);
  _debTimer = setTimeout(loadData, 350);
}

async function loadData() {
  const q      = document.getElementById('q-input').value.trim();
  const dept   = document.getElementById('dept-filter').value;
  const lokasi = document.getElementById('lokasi-filter').value;
  const ft     = document.getElementById('filter-tipe').value;
  const fs     = document.getElementById('filter-sc').value;
  const params = new URLSearchParams({ action: 'tipe_karyawan_list' });
  if (q)      params.set('q', q);
  if (dept)   params.set('dept', dept);
  if (lokasi) params.set('lokasi', lokasi);
  if (ft)     params.set('tipe', ft);
  if (fs)     params.set('sc', fs);

  document.getElementById('ktbody').innerHTML =
    '<tr class="empty-row"><td colspan="9"><i class="fa-solid fa-spinner fa-spin"></i> Memuat…</td></tr>';

  try {
    const res = await fetch('api.php?' + params);
    const data = await res.json();
    if (data.error) { alert(data.error); return; }
    _allRows = data.rows || [];
    _totals  = data.totals || null;
    applyClientFilter();
    updateStatBar();
  } catch(e) {
    document.getElementById('ktbody').innerHTML =
      '<tr class="empty-row"><td colspan="9" style="color:#f87171">Gagal memuat data.</td></tr>';
  }
}

function applyClientFilter() {
  const ft = document.getElementById('filter-tipe').value;
  const fs = document.getElementById('filter-sc').value;
  _viewRows = _allRows.filter(r => {
    const tipe = _dirty[r.nik]?.tipe ?? r.tipe_karyawan ?? '';
    const sc   = _dirty[r.nik]?.sc   ?? r.sistem_cuti   ?? '';
    if (ft === '__EMPTY__') { if (tipe) return false; }
    else if (ft && tipe !== ft) return false;
    if (fs === '__EMPTY__') { if (sc) return false; }
    else if (fs && sc !== fs) return false;
    return true;
  });
  renderTable();
}

/* ═══════════════════════════════════
   RENDER
═══════════════════════════════════ */
function renderTable() {
  const tbody = document.getElementById('ktbody');
  if (!_viewRows.length) {
    tbody.innerHTML = '<tr class="empty-row"><td colspan="9"><i class="fa-solid fa-inbox"></i> Tidak ada data.</td></tr>';
    return;
  }

  tbody.innerHTML = _viewRows.map((r, i) => {
    const tipe = _dirty[r.nik]?.tipe ?? r.tipe_karyawan ?? '';
    const sc   = _dirty[r.nik]?.sc   ?? r.sistem_cuti   ?? '';
    const isDirty = !!_dirty[r.nik];
    const isSel   = _selected.has(String(r.nik));

    return `<tr id="row-${r.nik}" class="${isDirty ? 'dirty' : ''}">
      <td style="text-align:center">
        <input type="checkbox" class="row-cb" data-nik="${r.nik}" ${isSel ? 'checked' : ''}
          onchange="toggleRow(this)">
      </td>
      <td style="color:var(--muted)">${i + 1}</td>
      <td style="color:var(--pri);font-weight:700">${r.nik}</td>
      <td style="font-weight:600">${r.nama || '—'}</td>
      <td>${r.departemen || '—'}</td>
      <td>${r.lokasi || '—'}</td>
      <td style="font-size:12px;color:var(--muted)">${r.jabatan || '—'}</td>
      <td>
        <select class="sel-tipe" data-nik="${r.nik}" onchange="markDirty(this,'tipe')">
          <option value="" ${!tipe ? 'selected' : ''}>— Belum diisi —</option>
          <option value="Lokal"     ${tipe==='Lokal'     ? 'selected' : ''}>Lokal</option>
          <option value="Non-Lokal" ${tipe==='Non-Lokal' ? 'selected' : ''}>Non-Lokal</option>
        </select>
      </td>
      <td>
        <select class="sel-sc" data-nik="${r.nik}" onchange="markDirty(this,'sc')">
          <option value="" ${!sc ? 'selected' : ''}>— Belum diisi —</option>
          <option value="CT" ${sc==='CT' ? 'selected' : ''}>CT (Cuti Tahunan)</option>
          <option value="FB" ${sc==='FB' ? 'selected' : ''}>FB (Field Break)</option>
        </select>
      </td>
    </tr>`;
  }).join('');

  updateDirtyUI();
}

// Hitung stat efektif: mulai dari total DB (_totals), lalu koreksi dengan
// perubahan yang belum disimpan (_dirty) pada baris yang sedang termuat,
// supaya angka di stat-bar selalu mencerminkan kondisi terkini di layar.
function computeEffectiveStats() {
  const base = _totals ? { ..._totals } : {
    total:     _allRows.length,
    lokal:     _allRows.filter(r => r.tipe_karyawan === 'Lokal').length,
    non_lokal: _allRows.filter(r => r.tipe_karyawan === 'Non-Lokal').length,
    ct:        _allRows.filter(r => r.sistem_cuti === 'CT').length,
    fb:        _allRows.filter(r => r.sistem_cuti === 'FB').length,
    kosong:    _allRows.filter(r => !r.tipe_karyawan || !r.sistem_cuti).length,
    sc_kosong: _allRows.filter(r => !r.sistem_cuti).length,
  };
  // Data lama (_totals dari server) mungkin belum punya field sc_kosong
  if (base.sc_kosong == null) {
    base.sc_kosong = _allRows.filter(r => !r.sistem_cuti).length;
  }

  Object.keys(_dirty).forEach(nik => {
    const orig = _allRows.find(r => String(r.nik) === String(nik));
    if (!orig) return;
    const oldTipe = orig.tipe_karyawan || '';
    const oldSc   = orig.sistem_cuti   || '';
    const newTipe = _dirty[nik].tipe || '';
    const newSc   = _dirty[nik].sc   || '';

    if (oldTipe !== newTipe) {
      if (oldTipe === 'Lokal')      base.lokal--;
      if (oldTipe === 'Non-Lokal')  base.non_lokal--;
      if (newTipe === 'Lokal')      base.lokal++;
      if (newTipe === 'Non-Lokal')  base.non_lokal++;
    }
    if (oldSc !== newSc) {
      if (oldSc === 'CT') base.ct--;
      if (oldSc === 'FB') base.fb--;
      if (newSc === 'CT') base.ct++;
      if (newSc === 'FB') base.fb++;
    }
    const oldKosong = !oldTipe || !oldSc;
    const newKosong = !newTipe || !newSc;
    if (oldKosong !== newKosong) base.kosong += newKosong ? 1 : -1;

    const oldScKosong = !oldSc;
    const newScKosong = !newSc;
    if (oldScKosong !== newScKosong) base.sc_kosong += newScKosong ? 1 : -1;
  });

  return base;
}

function updateStatBar() {
  const s = computeEffectiveStats();
  const scopedTotal = s.filtered_total ?? s.total;
  const showing = _allRows.length < scopedTotal ? ` <span style="color:var(--muted);font-size:11px">(menampilkan ${_allRows.length} dari ${scopedTotal})</span>` : '';
  document.getElementById('stat-bar').innerHTML = `
    <span>Total: <b>${s.total}</b>${showing}</span>
    <span style="color:#a5b4fc">Lokal: <b>${s.lokal}</b></span>
    <span style="color:#fbbf24">Non-Lokal: <b>${s.non_lokal}</b></span>
    <span style="color:#4ade80">CT: <b>${s.ct}</b></span>
    <span style="color:#38bdf8">FB: <b>${s.fb}</b></span>
    ${s.kosong > 0 ? `<span style="color:#f87171"><i class="fa-solid fa-triangle-exclamation"></i> Belum diisi (Tipe/Cuti): <b>${s.kosong}</b></span>` : ''}
    ${s.sc_kosong > 0 ? `<span style="color:#f87171"><i class="fa-solid fa-triangle-exclamation"></i> Belum ada FB/CT: <b>${s.sc_kosong}</b></span>` : ''}
  `;
}

/* ═══════════════════════════════════
   DIRTY TRACKING
═══════════════════════════════════ */
function markDirty(sel, field) {
  const nik = sel.dataset.nik;
  const orig = _allRows.find(r => String(r.nik) === String(nik));
  if (!_dirty[nik]) _dirty[nik] = {
    tipe: orig?.tipe_karyawan ?? '',
    sc:   orig?.sistem_cuti   ?? '',
  };
  _dirty[nik][field] = sel.value;
  const row = document.getElementById('row-' + nik);
  if (row) row.classList.add('dirty');
  updateDirtyUI();
}

function updateDirtyUI() {
  const n = Object.keys(_dirty).length;
  const saveBar = document.getElementById('save-bar');
  const btnSave = document.getElementById('btn-save');
  const label   = document.getElementById('dirty-label');
  if (n > 0) {
    saveBar.classList.add('visible');
    btnSave.style.display = '';
    label.textContent = `${n} perubahan belum disimpan`;
  } else {
    saveBar.classList.remove('visible');
    btnSave.style.display = 'none';
  }
  updateStatBar();
}

/* ═══════════════════════════════════
   SELECTION & BULK
═══════════════════════════════════ */
function toggleAll(cb) {
  document.querySelectorAll('.row-cb').forEach(el => {
    el.checked = cb.checked;
    const nik = el.dataset.nik;
    if (cb.checked) _selected.add(nik); else _selected.delete(nik);
  });
  updateBulkBar();
}

function toggleRow(cb) {
  const nik = cb.dataset.nik;
  if (cb.checked) _selected.add(nik); else _selected.delete(nik);
  updateBulkBar();
}

function updateBulkBar() {
  const n = _selected.size;
  const bar = document.getElementById('bulk-bar');
  document.getElementById('bulk-count').textContent = n;
  bar.classList.toggle('visible', n > 0);
}

function clearSelection() {
  _selected.clear();
  document.querySelectorAll('.row-cb').forEach(el => el.checked = false);
  const cbAll = document.getElementById('cb-all');
  if (cbAll) cbAll.checked = false;
  updateBulkBar();
}

function bulkSet(field, value) {
  if (!_selected.size) return;
  _selected.forEach(nik => {
    const orig = _allRows.find(r => String(r.nik) === String(nik));
    if (!_dirty[nik]) _dirty[nik] = {
      tipe: orig?.tipe_karyawan ?? '',
      sc:   orig?.sistem_cuti   ?? '',
    };
    _dirty[nik][field] = value;
    // Update select in DOM
    const row = document.getElementById('row-' + nik);
    if (row) {
      row.classList.add('dirty');
      const sel = row.querySelector(field === 'tipe' ? '.sel-tipe' : '.sel-sc');
      if (sel) sel.value = value;
    }
  });
  updateDirtyUI();
}

function discardChanges() {
  if (!Object.keys(_dirty).length) return;
  if (!confirm('Buang semua perubahan yang belum disimpan?')) return;
  _dirty = {};
  renderTable();
}

/* ═══════════════════════════════════
   SAVE
═══════════════════════════════════ */
async function saveAll() {
  const updates = Object.entries(_dirty).map(([nik, v]) => ({
    nik: parseInt(nik), tipe: v.tipe, sc: v.sc,
  }));
  if (!updates.length) return;

  const statusEl = document.getElementById('save-status');
  statusEl.textContent = 'Menyimpan…';
  document.getElementById('btn-save').disabled = true;

  try {
    const res = await fetch('api.php?action=tipe_karyawan_save', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ updates }),
    });
    const data = await res.json();
    if (data.error) { alert('Error: ' + data.error); return; }

    // Patch _allRows dengan nilai baru
    updates.forEach(u => {
      const row = _allRows.find(r => String(r.nik) === String(u.nik));
      if (row) { row.tipe_karyawan = u.tipe || null; row.sistem_cuti = u.sc || null; }
    });
    _dirty = {};
    renderTable();
    updateStatBar();
    statusEl.textContent = `✓ ${data.updated} karyawan tersimpan`;
    setTimeout(() => statusEl.textContent = '', 3000);
  } catch(e) {
    alert('Gagal menyimpan: ' + e.message);
  } finally {
    document.getElementById('btn-save').disabled = false;
  }
}
</script>
<script src="assets/autologout.js"></script>
</body>
</html>
