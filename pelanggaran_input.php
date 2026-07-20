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
<title>PT JHONLIN BARATAMA · Input SP Baru</title>
<link rel="icon" type="image/png" href="assets/logo.png">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css?v=<?= $cssV ?>">
<style>
/* ── Page header ── */
.pg-header{padding:22px 26px 0;display:flex;align-items:center;gap:14px;margin-bottom:20px}
.pg-icon{width:46px;height:46px;background:rgba(239,68,68,.18);border-radius:12px;
  display:flex;align-items:center;justify-content:center;font-size:20px;color:var(--bad)}
.pg-header h2{font-size:20px;font-weight:800}
.pg-header p{font-size:12.5px;color:var(--muted);margin-top:2px}
.section{padding:0 26px;margin-bottom:22px}

/* ── Form card ── */
.form-card{background:var(--card);border:1px solid var(--line);border-radius:var(--radius);padding:20px 22px}
.form-section-title{font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.8px;
  color:var(--muted);margin:18px 0 10px;padding-bottom:6px;border-bottom:1px solid var(--line);
  display:flex;align-items:center;gap:6px}
.form-section-title:first-child{margin-top:0}
.form-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}
@media(max-width:900px){.form-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:600px){.form-grid{grid-template-columns:1fr}}
.span2{grid-column:span 2}
.span3{grid-column:1/-1}
.fg label{display:block;font-size:11px;font-weight:700;text-transform:uppercase;
  letter-spacing:.5px;color:var(--muted);margin-bottom:5px}
.fg input,.fg select,.fg textarea{
  width:100%;background:var(--bg);border:1px solid var(--line);color:var(--txt);
  padding:9px 11px;border-radius:9px;font-size:13px;font-family:'Inter',sans-serif;box-sizing:border-box}
.fg input:focus,.fg select:focus,.fg textarea:focus{outline:none;border-color:var(--pri)}
.fg textarea{resize:vertical;min-height:62px}
.fg .req{color:var(--bad)}

/* ── NIK autocomplete ── */
.nik-wrap{position:relative}
.nik-drop{position:absolute;top:calc(100%+4px);left:0;right:0;background:var(--bg2);
  border:1px solid var(--line);border-radius:10px;z-index:50;max-height:220px;overflow:auto;
  box-shadow:0 10px 30px rgba(0,0,0,.4)}
.nik-drop.hidden{display:none}
.nik-item{padding:9px 13px;cursor:pointer;border-bottom:1px solid var(--line);font-size:13px}
.nik-item:last-child{border-bottom:none}
.nik-item:hover{background:rgba(99,102,241,.1)}
.nik-item .nm{font-weight:600}
.nik-item .sub{font-size:11px;color:var(--muted)}

/* ── Pasal autocomplete ── */
.pasal-drop{position:absolute;top:calc(100%+4px);left:0;right:0;background:var(--bg2);
  border:1px solid var(--line);border-radius:10px;z-index:50;max-height:260px;overflow:auto;
  box-shadow:0 10px 30px rgba(0,0,0,.4)}
.pasal-drop.hidden{display:none}
.pasal-item{padding:9px 13px;cursor:pointer;border-bottom:1px solid var(--line)}
.pasal-item:last-child{border-bottom:none}
.pasal-item:hover{background:rgba(99,102,241,.1)}
.pasal-text{font-size:12px;color:var(--txt);margin-bottom:2px}
.pasal-meta{font-size:10.5px;color:var(--muted)}
.pasal-badge{display:inline-block;padding:1px 7px;border-radius:20px;font-size:10px;font-weight:700;margin-left:6px}
.pb-lisan{background:rgba(100,116,139,.2);color:#94a3b8}
.pb-sp1  {background:rgba(245,158,11,.2) ;color:#fbbf24}
.pb-sppt {background:rgba(249,115,22,.2) ;color:#fb923c}
.pb-phk  {background:rgba(239,68,68,.2)  ;color:#f87171}

/* ── Form actions ── */
.form-actions{margin-top:14px;display:flex;align-items:center;gap:10px;flex-wrap:wrap}

/* ── Back link ── */
.back-bar{padding:14px 26px 0;display:flex;align-items:center;gap:10px}
.back-btn{display:inline-flex;align-items:center;gap:7px;font-size:12.5px;font-weight:700;
  color:var(--muted);text-decoration:none;border:1px solid var(--line);background:var(--bg2);
  padding:7px 14px;border-radius:9px;transition:.15s}
.back-btn:hover{color:var(--txt);border-color:var(--pri)}

/* ── Toast ── */
#toast{position:fixed;bottom:24px;right:24px;z-index:300;display:flex;flex-direction:column;gap:8px}
.toast-msg{padding:11px 16px;border-radius:11px;font-size:13px;font-weight:600;
  box-shadow:0 8px 30px rgba(0,0,0,.4);animation:slideIn .2s ease;max-width:320px}
.toast-ok {background:#052e16;color:#4ade80;border:1px solid rgba(34,197,94,.3)}
.toast-err{background:#450a0a;color:#f87171;border:1px solid rgba(239,68,68,.3)}
.toast-warn{background:#422006;color:#fbbf24;border:1px solid rgba(245,158,11,.3)}
@keyframes slideIn{from{transform:translateX(100%);opacity:0}to{transform:translateX(0);opacity:1}}
</style>
</head>
<body>

<!-- ── TOPBAR ── -->
<header class="topbar">
  <div class="brand">
    <img src="assets/logo.png" onerror="this.onerror=null;this.src='assets/logo.svg'" class="brand-logo" alt="JB">
    <div>
      <h1>PT JHONLIN BARATAMA</h1>
      <span class="subtitle">Pelanggaran &amp; Surat Peringatan (SP)</span>
    </div>
  </div>
  <div class="topbar-actions">
    <span class="who">
      <i class="fa-solid fa-user-shield"></i>
      <?= htmlspecialchars($me['nama'] ?: $me['username']) ?>
    </span>
    <a href="pelanggaran.php" class="btn"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
    <a href="index.php"       class="btn"><i class="fa-solid fa-chart-line"></i> Dashboard</a>
    <a href="logout.php"      class="btn"><i class="fa-solid fa-right-from-bracket"></i> Keluar</a>
  </div>
</header>

<!-- ── PAGE HEADER ── -->
<div class="pg-header">
  <div class="pg-icon"><i class="fa-solid fa-gavel"></i></div>
  <div>
    <h2>Input Surat Peringatan Baru</h2>
    <p>Isi form di bawah untuk mencatat pelanggaran &amp; menerbitkan SP — Lisan / ST / SP 1 / SP 2 / SP 3 / Skorsing / PHK.</p>
  </div>
</div>

<!-- ── FORM ── -->
<div class="section">
  <div class="form-card">

    <!-- Karyawan -->
    <div class="form-section-title"><i class="fa-solid fa-user"></i> Data Karyawan</div>
    <div class="form-grid">
      <div class="fg">
        <label>NIK <span class="req">*</span></label>
        <div class="nik-wrap">
          <input type="text" id="f-nik" placeholder="Ketik NIK atau nama…" autocomplete="off"
            oninput="onNIKInput('f-nik','f-nik-val','f-nama','f-jabatan','f-departemen','f-site','nik-drop')">
          <div id="nik-drop" class="nik-drop hidden"></div>
        </div>
        <input type="hidden" id="f-nik-val">
      </div>
      <div class="fg"><label>Nama</label><input type="text" id="f-nama" readonly style="color:var(--muted)"></div>
      <div class="fg"><label>Jabatan</label><input type="text" id="f-jabatan" readonly style="color:var(--muted)"></div>
      <div class="fg"><label>Departemen</label><input type="text" id="f-departemen" readonly style="color:var(--muted)"></div>
      <div class="fg"><label>Site / Lokasi</label><input type="text" id="f-site" placeholder="Isi manual jika perlu"></div>
    </div>

    <!-- Atasan -->
    <div class="form-section-title"><i class="fa-solid fa-user-tie"></i> Data Atasan</div>
    <div class="form-grid">
      <div class="fg">
        <label>NIK Atasan</label>
        <div class="nik-wrap">
          <input type="text" id="f-nik-atasan" placeholder="Ketik NIK atau nama atasan…" autocomplete="off"
            oninput="onNIKInput('f-nik-atasan','f-nik-atasan-val','f-nama-atasan','f-jabatan-atasan',null,null,'nik-atasan-drop')">
          <div id="nik-atasan-drop" class="nik-drop hidden"></div>
        </div>
        <input type="hidden" id="f-nik-atasan-val">
      </div>
      <div class="fg"><label>Nama Atasan</label><input type="text" id="f-nama-atasan" placeholder="(otomatis atau isi manual)"></div>
      <div class="fg"><label>Jabatan Atasan</label><input type="text" id="f-jabatan-atasan" placeholder="(otomatis atau isi manual)"></div>
    </div>

    <!-- Kejadian & SP -->
    <div class="form-section-title"><i class="fa-solid fa-triangle-exclamation"></i> Detail Kejadian &amp; SP</div>
    <div class="form-grid">
      <div class="fg"><label>Tgl Kejadian</label><input type="date" id="f-tgl-kejadian"></div>
      <div class="fg"><label>Jam Kejadian</label><input type="time" id="f-jam-kejadian"></div>
      <div class="fg"><label>Tanggal Issue SP <span class="req">*</span></label><input type="date" id="f-tgl" value="<?= date('Y-m-d') ?>"></div>
      <div class="fg">
        <label>Kategori Pelanggaran</label>
        <select id="f-kategori">
          <option value="">Pilih Kategori</option>
          <option>Absensi</option>
          <option>Accident</option>
          <option>Indisipliner</option>
          <option>Kinerja</option>
          <option>Keuangan/Aset</option>
          <option>Hubungan Kerja</option>
          <option>Konfidensial</option>
          <option>IT</option>
          <option>K3</option>
          <option>ETIKA&amp;MORAL</option>
        </select>
      </div>
      <div class="fg">
        <label>Level SP <span class="req">*</span></label>
        <select id="f-level" onchange="onLevelChange()">
          <option value="">— Pilih Level —</option>
          <option value="Lisan">Lisan (Peringatan Lisan)</option>
          <option value="ST">ST — Surat Teguran</option>
          <option value="SP 1">SP 1 — Surat Peringatan 1</option>
          <option value="SP 2">SP 2 — Surat Peringatan 2</option>
          <option value="SP 3">SP 3 — Surat Peringatan 3</option>
          <option value="SP PERTAMA & TERAKHIR">SP Pertama &amp; Terakhir</option>
          <option value="Skorsing">Skorsing</option>
          <option value="PHK">PHK</option>
        </select>
      </div>
      <div class="fg"><label>Masa Berlaku (Bulan)</label><input type="number" id="f-masa" min="1" max="36" placeholder="cth: 6"></div>
      <div class="fg"><label>Nomor Surat</label><input type="text" id="f-nosurat" placeholder="cth: 754/SP/JB-HRD/S2/F/VII/2025"></div>
      <div class="fg"><label>Unit / Alat</label><input type="text" id="f-unit" placeholder="cth: Dozer D85SS, HDC 777"></div>
      <div class="fg"><label>Tgl Berlaku</label><input type="date" id="f-berlaku"></div>
      <div class="fg"><label>Tgl Habis Berlaku</label><input type="date" id="f-habis"></div>
    </div>

    <!-- Pasal -->
    <div class="form-section-title"><i class="fa-solid fa-book-open"></i> Pasal Peraturan Perusahaan</div>
    <div class="form-grid">
      <div class="fg span3">
        <label>Cari Pasal</label>
        <div class="nik-wrap">
          <input type="text" id="f-pasal-cari" placeholder="Ketik kata kunci untuk cari pasal PP (cth: mangkir, terlambat, K3)…"
            autocomplete="off" oninput="onPasalSearch()">
          <div id="pasal-drop" class="pasal-drop hidden"></div>
        </div>
      </div>
      <div class="fg span3"><label>Pasal yang Dilanggar</label><textarea id="f-pasal" rows="2" placeholder="(terisi otomatis saat pilih pasal, atau ketik manual)"></textarea></div>
      <div class="fg span2"><label>Referensi</label><input type="text" id="f-referensi" placeholder="cth: PP No 2 - Terlambat masuk kerja 2 kali dalam sebulan tanpa alasan yang sah"></div>
    </div>

    <!-- Isi pelanggaran & tindakan -->
    <div class="form-section-title"><i class="fa-solid fa-align-left"></i> Keterangan &amp; Tindakan</div>
    <div class="form-grid">
      <div class="fg span3"><label>Keterangan Singkat</label><textarea id="f-ket" rows="2" placeholder="cth: 18, 26 Juni dan 7 Juli 2025"></textarea></div>
      <div class="fg span3"><label>Isi Pelanggaran (Detail)</label><textarea id="f-pelanggaran" rows="3" placeholder="Uraian lengkap pelanggaran yang dilakukan…"></textarea></div>
      <div class="fg span2"><label>Kerusakan</label><textarea id="f-kerusakan" rows="2" placeholder="(jika ada kerusakan aset)"></textarea></div>
      <div class="fg"><label>Nilai Kerusakan</label><input type="text" id="f-nilai-kerusakan" placeholder="cth: Rp 5.000.000"></div>
      <div class="fg span2"><label>Tindakan Korektif Atasan</label><textarea id="f-tindakan-korektif" rows="2" placeholder="cth: SP dan coaching"></textarea></div>
      <div class="fg span2">
        <label>Tindakan Disiplin <span class="req">*</span></label>
        <select id="f-tindakan-disiplin">
          <option value="">-- Pilih Tindakan Disiplin --</option>
          <option>Penundaan Promosi, Penundaan perubahan Upah</option>
          <option>Penundaan Promosi dan Penundaan Perubahan Upah dan 1x Pemotongan 25% dari Gaji Pokok</option>
          <option>Penggantian Kerugian Perusahaan (Material)</option>
          <option>Pengurangan / Penghapusan Fasilitas</option>
          <option>Pemindahan / Penurunan Jabatan</option>
          <option>PHK</option>
        </select>
      </div>
      <div class="fg"><label>Catatan Tambahan</label><textarea id="f-catatan" rows="2"></textarea></div>
    </div>

    <!-- HR -->
    <div class="form-section-title"><i class="fa-solid fa-id-badge"></i> HR Manager &amp; Site</div>
    <div class="form-grid">
      <div class="fg"><label>HR Manager</label><input type="text" id="f-hr-manager" placeholder="cth: Yuli Eka Sari"></div>
      <div class="fg"><label>HR Site</label><input type="text" id="f-hr-site" value="<?= htmlspecialchars($me['nama'] ?: $me['username']) ?>"></div>
    </div>

    <div class="form-actions">
      <button class="btn primary" onclick="submitForm(false)" style="font-size:13.5px;font-weight:800;padding:11px 22px">
        <i class="fa-solid fa-floppy-disk"></i> Simpan &amp; Kembali
      </button>
      <button class="btn" onclick="submitForm(true)" style="font-size:13px;padding:11px 18px">
        <i class="fa-solid fa-plus"></i> Simpan &amp; Tambah Lagi
      </button>
      <button class="btn" onclick="resetForm()"><i class="fa-solid fa-rotate-left"></i> Reset</button>
    </div>
  </div>
</div>

<footer class="foot" style="margin-top:30px">
  <div><b>PT JHONLIN BARATAMA</b> · Input Pelanggaran &amp; Surat Peringatan</div>
  <div class="dev">Dikembangkan oleh: <b>Mursalim AK</b> — Supervisor HR Operation</div>
</footer>

<div id="loader" class="loader hidden">
  <div class="loader-inner">
    <img src="assets/logo.png" onerror="this.src='assets/logo.svg'" class="loader-logo" alt="JB">
    <div class="loader-text">MENYIMPAN...</div>
  </div>
</div>
<div id="toast"></div>

<script>
const API           = 'pelanggaran_api.php';
const KARY_API      = 'api.php';
const LEVEL_MASA    = {'Lisan':1,'ST':1,'SP 1':2,'SP 2':3,'SP 3':6,'SP PERTAMA & TERAKHIR':6,'Skorsing':0,'PHK':0};
const CURRENT_NAMA  = <?= json_encode($me['nama'] ?: $me['username']) ?>;

let _pasalAll = [], _nikTimer, _pasalTimer;
const $id = id => document.getElementById(id);

/* ── Toast ── */
function toast(msg, type = 'ok') {
  const el = document.createElement('div');
  el.className = `toast-msg toast-${type}`;
  el.innerHTML = `<i class="fa-solid fa-${type==='ok'?'circle-check':type==='warn'?'triangle-exclamation':'circle-xmark'}"></i> ${msg}`;
  $id('toast').appendChild(el);
  setTimeout(() => el.remove(), 3800);
}

/* ── NIK Autocomplete ── */
function onNIKInput(nikId, nikValId, namaId, jabId, deptId, siteId, dropId) {
  clearTimeout(_nikTimer);
  const v = $id(nikId).value.trim();
  $id(nikValId).value = '';
  if (namaId) $id(namaId).value = '';
  if (jabId)  $id(jabId).value  = '';
  if (deptId) $id(deptId).value = '';
  if (v.length < 2) { $id(dropId).classList.add('hidden'); return; }
  _nikTimer = setTimeout(async () => {
    try {
      const r    = await fetch(`${KARY_API}?action=search_karyawan&cari=${encodeURIComponent(v)}`);
      const list = await r.json();
      const box  = $id(dropId);
      if (list.error) {
        box.innerHTML = `<div class="nik-item" style="color:#f87171">Error: ${list.error}</div>`;
        box.classList.remove('hidden'); return;
      }
      if (!Array.isArray(list) || !list.length) {
        box.innerHTML = '<div class="nik-item" style="color:var(--muted)">Tidak ditemukan</div>';
        box.classList.remove('hidden'); return;
      }
      box.innerHTML = list.map(k => `
        <div class="nik-item"
          data-nik="${k.nik}"
          data-nama="${(k.nama||'').replace(/"/g,'&quot;')}"
          data-jabatan="${(k.jabatan||'').replace(/"/g,'&quot;')}"
          data-dept="${(k.departemen||'').replace(/"/g,'&quot;')}"
          data-sub_area="${(k.sub_area||k.lokasi||'').replace(/"/g,'&quot;')}">
          <div class="nm">${k.nama??'-'} · <span style="color:var(--pri)">${k.nik}</span></div>
          <div class="sub">${k.jabatan??'-'} — ${k.departemen??'-'}</div>
        </div>`).join('');
      box.querySelectorAll('.nik-item').forEach(el => {
        if (!el.dataset.nik) return;
        el.onclick = () => {
          $id(nikId).value    = el.dataset.nik;
          $id(nikValId).value = el.dataset.nik;
          if (namaId) $id(namaId).value = el.dataset.nama;
          if (jabId)  $id(jabId).value  = el.dataset.jabatan;
          if (deptId) $id(deptId).value = el.dataset.dept;
          if (siteId) $id(siteId).value = el.dataset.sub_area || '';
          box.classList.add('hidden');
        };
      });
      box.classList.remove('hidden');
    } catch(err) { console.error('[NIK search]', err); }
  }, 260);
}

document.addEventListener('click', e => {
  if (!e.target.closest('.nik-wrap')) {
    document.querySelectorAll('.nik-drop,.pasal-drop').forEach(d => d.classList.add('hidden'));
  }
});

/* ── Pasal Autocomplete ── */
async function loadPasalAll() {
  if (_pasalAll.length) return;
  try {
    const r = await fetch(`${API}?action=pasal_list`);
    _pasalAll = await r.json();
  } catch {}
}

function onPasalSearch() {
  clearTimeout(_pasalTimer);
  const v   = $id('f-pasal-cari').value.trim().toLowerCase();
  const box = $id('pasal-drop');
  if (!v) { box.classList.add('hidden'); return; }
  _pasalTimer = setTimeout(() => {
    const matches = _pasalAll.filter(p =>
      (p.jenis_pelanggaran||'').toLowerCase().includes(v) ||
      (p.reff||'').toLowerCase().includes(v)
    ).slice(0, 15);
    if (!matches.length) {
      box.innerHTML = '<div class="pasal-item" style="color:var(--muted);font-size:12px">Tidak ditemukan</div>';
      box.classList.remove('hidden'); return;
    }
    const cls = (lvl) => lvl.includes('PHK')||lvl.includes('MENDESAK') ? 'pb-phk' : lvl.includes('PERTAMA') ? 'pb-sppt' : lvl.startsWith('SP') ? 'pb-sp1' : 'pb-lisan';
    box.innerHTML = matches.map(p => `
      <div class="pasal-item" data-pasal="${(p.jenis_pelanggaran||'').replace(/"/g,'&quot;')}" data-reff="${p.reff||''}" data-punishment="${p.punishment||''}">
        <div class="pasal-text">${p.jenis_pelanggaran||'—'}<span class="pasal-badge ${cls(p.punishment||'')}">${p.punishment||''}</span></div>
        <div class="pasal-meta">${p.reff||''}</div>
      </div>`).join('');
    box.querySelectorAll('.pasal-item').forEach(el => {
      el.onclick = () => {
        $id('f-pasal').value     = el.dataset.pasal;
        $id('f-referensi').value = el.dataset.reff
          ? el.dataset.reff + ' - ' + el.dataset.pasal
          : el.dataset.pasal;
        if (!$id('f-level').value) {
          const pm = el.dataset.punishment;
          let lv = '';
          if (pm.includes('PHK')||pm.includes('MENDESAK')) lv = 'PHK';
          else if (pm.includes('PERTAMA')) lv = 'SP PERTAMA & TERAKHIR';
          else if (pm==='SP 1') lv = 'SP 1';
          else if (pm==='SP 2') lv = 'SP 2';
          else if (pm==='SP 3') lv = 'SP 3';
          else lv = 'Lisan';
          if (lv) { $id('f-level').value = lv; onLevelChange(); }
        }
        box.classList.add('hidden');
        $id('f-pasal-cari').value = '';
      };
    });
    box.classList.remove('hidden');
  }, 200);
}

/* ── Level & Tanggal ── */
let _berlakuManual = false; // true jika user sudah edit Tgl Berlaku secara manual

function onLevelChange() {
  const lv  = $id('f-level').value;
  const bln = LEVEL_MASA[lv];
  if (bln !== undefined && bln > 0) $id('f-masa').value = bln;
  autoFillTanggal();
}

function autoFillTanggal() {
  const issue = $id('f-tgl').value;
  const masa  = parseInt($id('f-masa').value);
  if (!issue || !masa) return;
  // Tgl Berlaku hanya di-auto-fill dari Tgl Issue selama belum diedit manual oleh user.
  if (!_berlakuManual) {
    $id('f-berlaku').value = new Date(issue).toISOString().slice(0,10);
  }
  const berlaku = $id('f-berlaku').value || issue;
  const tgl = new Date(berlaku);
  tgl.setMonth(tgl.getMonth() + masa);
  $id('f-habis').value = tgl.toISOString().slice(0,10);
}
$id('f-tgl').addEventListener('change', autoFillTanggal);
$id('f-masa').addEventListener('change', autoFillTanggal);
$id('f-berlaku').addEventListener('input', () => {
  _berlakuManual = true;
  const masa = parseInt($id('f-masa').value);
  const berlaku = $id('f-berlaku').value;
  if (!masa || !berlaku) return;
  const tgl = new Date(berlaku);
  tgl.setMonth(tgl.getMonth() + masa);
  $id('f-habis').value = tgl.toISOString().slice(0,10);
});

/* ── Submit ── */
async function submitForm(stayOnPage) {
  const nik = $id('f-nik-val').value || $id('f-nik').value;
  if (!nik)                   { toast('NIK belum dipilih dari daftar', 'err'); return; }
  if (!$id('f-tgl').value)    { toast('Tanggal Issue SP wajib diisi', 'err'); return; }
  if (!$id('f-level').value)  { toast('Level SP wajib dipilih', 'err'); return; }

  const body = {
    nik:                      parseInt(nik),
    nama:                     $id('f-nama').value || null,
    jabatan:                  $id('f-jabatan').value || null,
    departemen:               $id('f-departemen').value || null,
    site:                     $id('f-site').value || null,
    tgl_kejadian:             $id('f-tgl-kejadian').value || null,
    jam_kejadian:             $id('f-jam-kejadian').value || null,
    tanggal_pelanggaran:      $id('f-tgl').value,
    kategori_pelanggaran:     $id('f-kategori').value,
    unit:                     $id('f-unit').value,
    keterangan:               $id('f-ket').value,
    kerusakan:                $id('f-kerusakan').value,
    nilai_kerusakan:          $id('f-nilai-kerusakan').value,
    pasal:                    $id('f-pasal').value,
    referensi:                $id('f-referensi').value,
    pelanggaran:              $id('f-pelanggaran').value,
    level_sp:                 $id('f-level').value,
    no_surat:                 $id('f-nosurat').value,
    status:                   'proses',
    masa_berlaku:             $id('f-masa').value,
    tanggal_berlaku:          $id('f-berlaku').value,
    tanggal_habis:            $id('f-habis').value,
    tindakan_korektif_atasan: $id('f-tindakan-korektif').value,
    tindakan_disiplin:        $id('f-tindakan-disiplin').value,
    catatan:                  $id('f-catatan').value,
    nik_atasan:               $id('f-nik-atasan-val').value || $id('f-nik-atasan').value,
    nama_atasan:              $id('f-nama-atasan').value,
    jabatan_atasan:           $id('f-jabatan-atasan').value,
    hr_manager:               $id('f-hr-manager').value,
    hr_site:                  $id('f-hr-site').value,
  };

  try {
    $id('loader').classList.remove('hidden');
    const r = await fetch(`${API}?action=add`, {
      method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify(body)
    });
    const d = await r.json();
    if (d.error) { toast(d.error, 'err'); return; }
    if (stayOnPage) {
      toast(`SP berhasil disimpan (ID #${d.id}) — form direset untuk input baru.`);
      resetForm();
    } else {
      window.location.href = 'pelanggaran.php?added=' + d.id;
    }
  } catch (e) { toast('Gagal: ' + e.message, 'err'); }
  finally { $id('loader').classList.add('hidden'); }
}

function resetForm() {
  ['f-nik','f-nik-val','f-nama','f-jabatan','f-departemen','f-site',
   'f-nik-atasan','f-nik-atasan-val','f-nama-atasan','f-jabatan-atasan',
   'f-tgl-kejadian','f-jam-kejadian','f-unit','f-ket','f-kerusakan','f-nilai-kerusakan',
   'f-pasal','f-referensi','f-pasal-cari','f-pelanggaran','f-tindakan-korektif',
   'f-catatan','f-nosurat','f-masa','f-berlaku','f-habis',
   'f-hr-manager'].forEach(id => $id(id).value = '');
  $id('f-tgl').value              = new Date().toISOString().slice(0,10);
  $id('f-level').value            = '';
  $id('f-kategori').value         = '';
  $id('f-tindakan-disiplin').value = '';
  $id('f-hr-site').value          = CURRENT_NAMA;
  $id('f-nik').focus();
}

/* ── Init ── */
loadPasalAll();
</script>
<script src="assets/autologout.js"></script>
</body>
</html>
