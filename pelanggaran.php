<?php
require __DIR__ . '/auth.php';
require_login();
$me           = current_user();
$isSupervisor = is_supervisor();
$cssV         = @filemtime(__DIR__ . '/assets/style.css') ?: time();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>PT JHONLIN BARATAMA · Pelanggaran / SP</title>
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

/* ── Action bar ── */
.action-bar{display:flex;align-items:center;gap:10px;margin-bottom:16px;flex-wrap:wrap}
.action-bar .btn-new{font-size:13.5px;font-weight:800;padding:10px 20px;
  background:var(--pri);border-color:var(--pri);color:#fff}
.action-bar .btn-new:hover{background:#4f46e5;border-color:#4f46e5}
.action-bar .btn-upload-toggle{font-size:13px;font-weight:700;padding:10px 16px}
.action-bar .btn-dedup{font-size:12px;font-weight:700;padding:10px 14px;
  border-color:rgba(251,191,36,.4);color:#fbbf24}
.action-bar .btn-dedup:hover{background:rgba(251,191,36,.1);border-color:#fbbf24}

/* ── Upload ── */
.upload-card{background:var(--card);border:1px solid var(--line);border-radius:var(--radius);padding:20px}
.drop-zone{border:2px dashed var(--line);border-radius:12px;padding:36px 20px;text-align:center;
  cursor:pointer;transition:.2s;background:var(--bg)}
.drop-zone:hover,.drop-zone.dragover{border-color:var(--pri);background:rgba(99,102,241,.06)}
.drop-zone i{font-size:32px;color:var(--muted);margin-bottom:10px;display:block}
#file-input{display:none}
.preview-scroll{max-height:220px;overflow:auto;border:1px solid var(--line);border-radius:10px;margin-top:10px}
.preview-scroll table{width:100%;border-collapse:collapse;font-size:11.5px}
.preview-scroll thead th{background:#1a2740;padding:7px 9px;text-align:left;font-weight:700;
  white-space:nowrap;position:sticky;top:0}
.preview-scroll tbody td{padding:6px 9px;border-top:1px solid var(--line);white-space:nowrap}

/* ── Filter bar ── */
.filter-bar{display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end;
  background:var(--card);border:1px solid var(--line);border-radius:var(--radius);padding:14px 16px;margin-bottom:12px}
.filter-bar .f{flex:1;min-width:130px}
.filter-bar .f input,.filter-bar .f select{width:100%;background:var(--bg);border:1px solid var(--line);
  color:var(--txt);padding:8px 11px;border-radius:9px;font-size:13px}
.filter-bar .f input:focus,.filter-bar .f select:focus{outline:none;border-color:var(--pri)}
.dl-bar{display:flex;align-items:center;gap:8px;margin-bottom:12px}
.dl-label{font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.5px}
.btn-dl{font-size:12px;font-weight:700;padding:7px 13px}
.btn-dl.excel{border-color:rgba(34,197,94,.4);color:#4ade80}
.btn-dl.excel:hover{background:rgba(34,197,94,.1);border-color:#4ade80}
.btn-dl.csv{border-color:rgba(251,191,36,.4);color:#fbbf24}
.btn-dl.csv:hover{background:rgba(251,191,36,.1);border-color:#fbbf24}

/* ── Tabs ── */
.tabs-bar{display:flex;gap:4px;border-bottom:1px solid var(--line);margin-bottom:14px}
.tab-btn{padding:9px 18px;font-size:13px;font-weight:700;background:none;border:none;
  color:var(--muted);cursor:pointer;border-bottom:3px solid transparent;margin-bottom:-1px;
  transition:.15s;display:flex;align-items:center;gap:6px}
.tab-btn:hover{color:var(--txt)}
.tab-btn.active{color:var(--pri);border-bottom-color:var(--pri)}
.tab-count{background:rgba(99,102,241,.18);color:#a5b4fc;font-size:10.5px;font-weight:700;
  padding:1px 6px;border-radius:20px}
.tab-panel{display:none}
.tab-panel.active{display:block}

/* ── SP badges ── */
.sp-badge{display:inline-flex;align-items:center;gap:4px;padding:3px 9px;
  border-radius:20px;font-size:11px;font-weight:700;white-space:nowrap}
.sp-lisan  {background:rgba(100,116,139,.2);color:#cbd5e1}
.sp-st     {background:rgba(100,116,139,.2);color:#cbd5e1}
.sp-sp1    {background:rgba(245,158,11,.2) ;color:#fbbf24}
.sp-sp2    {background:rgba(249,115,22,.2) ;color:#fb923c}
.sp-sp3    {background:rgba(239,68,68,.2)  ;color:#f87171}
.sp-sppt   {background:rgba(239,68,68,.25) ;color:#fca5a5;border:1px solid rgba(239,68,68,.3)}
.sp-skors  {background:rgba(168,85,247,.2) ;color:#d8b4fe}
.sp-phk    {background:rgba(220,38,38,.35) ;color:#fecaca;border:1px solid rgba(239,68,68,.4)}
.status-badge{display:inline-flex;align-items:center;gap:4px;padding:2px 8px;
  border-radius:20px;font-size:10.5px;font-weight:700}
.st-proses   {background:rgba(245,158,11,.18);color:#fbbf24}
.st-selesai  {background:rgba(34,197,94,.18) ;color:#4ade80}
.st-aktif    {background:rgba(34,197,94,.15) ;color:#4ade80}
.st-expired  {background:rgba(100,116,139,.18);color:#94a3b8}
.st-batal    {background:rgba(239,68,68,.15) ;color:#f87171;text-decoration:line-through}

/* ── Result table ── */
.res-wrap{background:var(--card);border:1px solid var(--line);border-radius:var(--radius);overflow:hidden}
.res-scroll{max-height:520px;overflow:auto}
.res-scroll table{width:100%;border-collapse:collapse;font-size:12px}
.res-scroll thead th{position:sticky;top:0;background:#1a2740;padding:9px 11px;
  text-align:left;font-weight:700;white-space:nowrap;z-index:2}
.res-scroll tbody td{padding:6px 9px;border-top:1px solid var(--line);vertical-align:middle}
.res-scroll tbody td:last-child{white-space:nowrap;width:1%}
.res-scroll tbody tr:hover{background:rgba(99,102,241,.05)}
.act-btn{border:1px solid var(--line);background:var(--bg);color:var(--muted);
  width:24px;height:24px;border-radius:6px;cursor:pointer;font-size:10px;display:inline-flex;
  align-items:center;justify-content:center;transition:.12s;flex-shrink:0}
.act-btn.edit:hover  {border-color:var(--pri);color:var(--pri)}
.act-btn.del:hover   {border-color:var(--bad);color:var(--bad)}
.act-btn.print       {border-color:rgba(34,197,94,.4);color:#4ade80}
.act-btn.print:hover {background:rgba(34,197,94,.1)}
.act-btn.call        {border-color:rgba(251,191,36,.4);color:#fbbf24}
.act-btn.call:hover  {background:rgba(251,191,36,.1)}
.act-btn.done        {border-color:rgba(34,197,94,.4);color:#4ade80}
.act-btn.done:hover  {background:rgba(34,197,94,.1)}
.act-btn.detail      {border-color:rgba(99,102,241,.4);color:#a5b4fc}
.act-btn.detail:hover{background:rgba(99,102,241,.1);border-color:var(--pri)}
.act-btn.abort       {border-color:rgba(239,68,68,.4);color:#f87171}
.act-btn.abort:hover {background:rgba(239,68,68,.1);border-color:var(--bad)}

/* ── Detail SP Modal ── */
.detail-modal-box{max-width:780px}
.dm-section{margin-bottom:14px}
.dm-label{font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--muted);margin-bottom:3px}
.dm-val{font-size:13px;color:var(--txt);word-break:break-word}
.dm-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px 20px;margin-bottom:12px}
.dm-divider{border:none;border-top:1px solid var(--line);margin:12px 0}
.dm-karyawan{font-size:16px;font-weight:800;margin-bottom:4px}
.dm-sub{font-size:12px;color:var(--muted)}
.dm-batal-box{background:rgba(239,68,68,.08);border:1px solid rgba(239,68,68,.25);
  border-radius:10px;padding:12px 14px;margin-bottom:12px}
.dm-batal-title{font-size:11px;font-weight:800;color:#f87171;text-transform:uppercase;
  letter-spacing:.5px;margin-bottom:5px;display:flex;align-items:center;gap:6px}
.empty-row td{text-align:center;padding:28px;color:var(--muted);font-size:13px}
.rekap-bar{height:5px;background:var(--line);border-radius:4px;overflow:hidden;width:60px;display:inline-block}
.rekap-bar-fill{height:100%;border-radius:4px;background:var(--bad)}

/* ── Detail panel (drawer) ── */
.detail-panel{position:fixed;right:0;top:0;bottom:0;width:480px;background:var(--bg);
  border-left:1px solid var(--line);z-index:80;overflow:auto;padding:24px;
  transform:translateX(100%);transition:.25s cubic-bezier(.4,0,.2,1);
  box-shadow:-20px 0 60px rgba(0,0,0,.5)}
.detail-panel.open{transform:translateX(0)}
.dp-overlay{position:fixed;inset:0;background:rgba(2,6,23,.5);z-index:79;display:none}
.dp-overlay.open{display:block}
.dp-title{font-size:16px;font-weight:800;margin-bottom:16px;display:flex;align-items:center;gap:8px}
.dp-close{margin-left:auto;background:var(--bg2);border:1px solid var(--line);color:var(--txt);
  width:34px;height:34px;border-radius:9px;cursor:pointer;display:flex;align-items:center;justify-content:center}
.dp-close:hover{border-color:var(--bad);color:var(--bad)}
.dp-section{margin-bottom:16px}
.dp-label{font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;
  color:var(--muted);margin-bottom:4px}
.dp-val{font-size:13px;color:var(--txt);word-break:break-word}
.dp-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.dp-row{margin-bottom:10px}
.dp-divider{border:none;border-top:1px solid var(--line);margin:14px 0}

/* panggilan list */
.panggilan-list{margin-top:10px}
.panggilan-item{background:var(--bg2);border:1px solid var(--line);border-radius:9px;
  padding:10px 12px;margin-bottom:8px;display:flex;align-items:flex-start;gap:10px}
.panggilan-dot{width:8px;height:8px;border-radius:50%;background:var(--warn);margin-top:4px;flex-shrink:0}
.panggilan-info{flex:1;font-size:12.5px}
.panggilan-tgl{font-weight:700;color:var(--txt)}
.panggilan-ket{color:var(--muted);font-size:11.5px;margin-top:2px}
.panggilan-del{background:none;border:none;color:var(--muted);cursor:pointer;font-size:12px;padding:3px 6px}
.panggilan-del:hover{color:var(--bad)}
.add-panggilan{display:flex;gap:8px;margin-top:10px}
.add-panggilan input{flex:1;background:var(--bg);border:1px solid var(--line);color:var(--txt);
  padding:8px 10px;border-radius:8px;font-size:12.5px}
.add-panggilan input:focus{outline:none;border-color:var(--pri)}

/* ── Form grid (edit modal) ── */
.form-section-title{font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.8px;
  color:var(--muted);margin:16px 0 8px;padding-bottom:6px;border-bottom:1px solid var(--line)}
.form-section-title:first-child{margin-top:0}
.form-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}
.fg{display:flex;flex-direction:column;gap:5px}
.span2{grid-column:span 2}
.span3{grid-column:1/-1}
.fg label{display:block;font-size:11px;font-weight:700;text-transform:uppercase;
  letter-spacing:.5px;color:var(--muted)}
.fg input,.fg select,.fg textarea{width:100%;background:var(--bg2);border:1px solid var(--line);
  border-radius:9px;padding:9px 11px;font-size:13px;color:var(--txt);font-family:inherit}
.fg input:focus,.fg select:focus,.fg textarea:focus{outline:none;border-color:var(--pri)}
.fg textarea{resize:vertical;min-height:62px}
.fg .req{color:var(--bad)}

/* ── Badge warna level SP ── */
.pb-lisan{background:rgba(100,116,139,.2);color:#94a3b8}
.pb-sp1  {background:rgba(245,158,11,.2) ;color:#fbbf24}
.pb-sppt {background:rgba(249,115,22,.2) ;color:#fb923c}
.pb-phk  {background:rgba(239,68,68,.2)  ;color:#f87171}

/* ── Pasal autocomplete (edit modal) ── */
.ep-pasal-wrap{position:relative}
.ep-pasal-drop{position:absolute;top:calc(100%+4px);left:0;right:0;background:var(--bg2);
  border:1px solid var(--line);border-radius:10px;z-index:200;max-height:240px;overflow-y:auto;box-shadow:0 8px 24px rgba(0,0,0,.4)}
.ep-pasal-drop.hidden{display:none}
.ep-pasal-item{padding:9px 13px;cursor:pointer;border-bottom:1px solid var(--line)}
.ep-pasal-item:last-child{border-bottom:none}
.ep-pasal-item:hover{background:rgba(99,102,241,.1)}
.ep-pasal-text{font-size:12px;color:var(--txt);margin-bottom:2px}
.ep-pasal-meta{font-size:10.5px;color:var(--muted)}
.ep-pasal-badge{display:inline-block;padding:1px 7px;border-radius:20px;font-size:10px;font-weight:700;margin-left:6px}

/* ── Edit modal ── */
.modal{position:fixed;inset:0;background:rgba(2,6,23,.75);backdrop-filter:blur(4px);
  z-index:90;display:flex;align-items:flex-start;justify-content:center;
  padding:30px 16px;overflow:auto}
.modal.hidden{display:none}
.modal-box{background:var(--bg);border:1px solid var(--line);border-radius:18px;
  width:100%;max-width:860px;padding:26px;position:relative;box-shadow:0 20px 70px rgba(0,0,0,.6)}
.modal-title{font-size:16px;font-weight:800;margin-bottom:16px;display:flex;align-items:center;gap:10px}
.modal-close{position:absolute;right:16px;top:16px;background:var(--bg2);border:1px solid var(--line);
  color:var(--txt);width:34px;height:34px;border-radius:9px;cursor:pointer;font-size:15px;
  display:flex;align-items:center;justify-content:center}
.modal-close:hover{border-color:var(--bad);color:var(--bad)}
.form-actions{margin-top:14px;display:flex;align-items:center;gap:10px;flex-wrap:wrap}

/* ── Check Import Modal ── */
.check-modal-box{max-width:1000px}
.check-tabs{display:flex;gap:4px;border-bottom:1px solid var(--line);margin-bottom:14px}
.ck-tab-btn{padding:8px 16px;font-size:13px;font-weight:700;background:none;border:none;
  color:var(--muted);cursor:pointer;border-bottom:3px solid transparent;margin-bottom:-1px;transition:.15s;
  display:flex;align-items:center;gap:6px}
.ck-tab-btn:hover{color:var(--txt)}
.ck-tab-btn.active{border-bottom-color:var(--pri);color:var(--txt)}
.ck-tab-panel{display:none}
.ck-tab-panel.active{display:block}
.ck-count-badge{display:inline-flex;align-items:center;gap:6px;padding:4px 12px;
  border-radius:20px;font-size:12.5px;font-weight:700}
.ck-note-warn{font-size:12px;color:var(--warn);margin-bottom:8px;
  background:rgba(245,158,11,.08);border:1px solid rgba(245,158,11,.2);
  border-radius:9px;padding:8px 12px}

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
<?php
$PAGE_SUBTITLE = 'Pelanggaran &amp; Surat Peringatan (SP)';
require __DIR__ . '/navbar.php';
?>

<!-- ── PAGE HEADER ── -->
<div class="pg-header">
  <div class="pg-icon"><i class="fa-solid fa-gavel"></i></div>
  <div>
    <h2>Pelanggaran &amp; Surat Peringatan (SP)</h2>
    <p>Catat, kelola, dan cetak Surat Peringatan — Lisan / ST / SP 1 / SP 2 / SP 3 / Skorsing / PHK.</p>
  </div>
</div>

<!-- ══════════════════════════════
     SECTION: AKSI (INPUT / UPLOAD)
══════════════════════════════ -->
<div class="section">
  <div class="action-bar">
    <a href="pelanggaran_input.php" class="btn btn-new">
      <i class="fa-solid fa-plus"></i> Input Baru
    </a>
    <button class="btn btn-upload-toggle" onclick="toggleUpload()" id="btn-toggle-upload">
      <i class="fa-solid fa-file-arrow-up"></i> Upload Excel
    </button>
    <?php if ($isSupervisor): ?>
    <button class="btn btn-dedup" onclick="dedup()" title="Hapus baris duplikat otomatis (Supervisor only)">
      <i class="fa-solid fa-filter-circle-xmark"></i> Bersihkan Duplikat
    </button>
    <?php endif; ?>
  </div>

  <!-- ── UPLOAD EXCEL ── -->
  <div id="panel-upload" class="upload-card" style="display:none">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px">
      <span style="font-size:13px;color:var(--muted)">
        <i class="fa-solid fa-circle-info"></i>
        Wajib: <b>NIK</b>, <b>Tanggal Pelanggaran</b>, <b>Level SP</b>
      </span>
      <button class="btn" onclick="downloadTemplate()" style="white-space:nowrap;margin-left:14px">
        <i class="fa-solid fa-file-arrow-down" style="color:#4ade80"></i> Download Template
      </button>
    </div>
    <div class="drop-zone" id="drop-zone" onclick="$id('file-input').click()"
      ondrop="onDrop(event)" ondragover="onDragOver(event)" ondragleave="onDragLeave(event)">
      <i class="fa-solid fa-cloud-arrow-up"></i>
      <p>Drag &amp; drop file Excel di sini, atau klik untuk pilih</p>
      <small style="color:var(--muted)">Format: .xlsx · Maks 5 MB</small>
    </div>
    <input type="file" id="file-input" accept=".xlsx,.xls" onchange="onFileSelect(event)">
    <div id="preview-box" style="display:none">
      <div style="display:flex;align-items:center;gap:10px;margin:10px 0 6px;font-size:13px;font-weight:600">
        <i class="fa-solid fa-table" style="color:var(--pri)"></i>
        <span id="preview-label"></span>
        <span id="preview-warn" style="color:var(--warn);font-size:11.5px"></span>
      </div>
      <div class="preview-scroll">
        <table><thead><tr id="preview-thead"></tr></thead><tbody id="preview-tbody"></tbody></table>
      </div>
      <div class="form-actions" style="margin-top:10px">
        <button class="btn primary" onclick="doCheck()" style="font-size:13.5px;font-weight:800;padding:11px 22px">
          <i class="fa-solid fa-magnifying-glass"></i> Cek Data
        </button>
        <button class="btn" onclick="clearUpload()"><i class="fa-solid fa-xmark"></i> Batal</button>
      </div>
    </div>
  </div>
</div>

<!-- ══════════════════════════════
     SECTION: DATA
══════════════════════════════ -->
<div class="section">
  <!-- Filter -->
  <div class="filter-bar">
    <div class="f"><label style="font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;display:block;margin-bottom:4px">Cari NIK / Nama</label>
      <input type="text" id="flt-cari" placeholder="NIK atau nama…" oninput="debounceLoad()"></div>
    <div class="f"><label style="font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;display:block;margin-bottom:4px">Level SP</label>
      <select id="flt-level" onchange="loadData()">
        <option value="">Semua Level</option>
        <option value="Lisan">Lisan</option><option value="ST">ST</option>
        <option value="SP 1">SP 1</option><option value="SP 2">SP 2</option>
        <option value="SP 3">SP 3</option><option value="SP PERTAMA & TERAKHIR">SP P&T</option>
        <option value="Skorsing">Skorsing</option><option value="PHK">PHK</option>
      </select></div>
    <div class="f"><label style="font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;display:block;margin-bottom:4px">Kategori</label>
      <select id="flt-kategori" onchange="loadData()">
        <option value="">Semua Kategori</option>
        <option>Absensi</option><option>Accident</option><option>Indisipliner</option>
        <option>Kinerja</option><option>Keuangan/Aset</option><option>Hubungan Kerja</option>
        <option>Konfidensial</option><option>IT</option><option>K3</option><option>ETIKA&amp;MORAL</option>
      </select></div>
    <div class="f"><label style="font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;display:block;margin-bottom:4px">Status</label>
      <select id="flt-status" onchange="loadData()">
        <option value="">Semua</option>
        <option value="proses">Proses</option><option value="selesai">Selesai</option>
      </select></div>
    <div class="f"><label style="font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;display:block;margin-bottom:4px">Dari</label>
      <input type="date" id="flt-from" onchange="loadData()"></div>
    <div class="f"><label style="font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;display:block;margin-bottom:4px">Sampai</label>
      <input type="date" id="flt-to" onchange="loadData()"></div>
    <div class="f" style="flex:0;min-width:auto;align-self:flex-end">
      <div style="display:flex;gap:7px">
        <button class="btn primary" onclick="loadData()" style="padding:8px 14px"><i class="fa-solid fa-filter"></i></button>
        <button class="btn" onclick="resetFilter()" style="padding:8px 12px"><i class="fa-solid fa-xmark"></i></button>
      </div>
    </div>
  </div>

  <!-- Download bar -->
  <div class="dl-bar">
    <span class="dl-label"><i class="fa-solid fa-download"></i> Download</span>
    <button class="btn btn-dl excel" onclick="downloadExcel()"><i class="fa-solid fa-file-excel"></i> Excel</button>
    <button class="btn btn-dl csv"   onclick="downloadCSV()"><i class="fa-solid fa-file-csv"></i> CSV</button>
    <span id="data-count" style="margin-left:auto;font-size:12px;color:var(--muted)"></span>
  </div>

  <!-- Tabs -->
  <div class="tabs-bar">
    <button class="tab-btn active" id="tab-btn-riwayat" onclick="switchTab('riwayat')">
      <i class="fa-solid fa-list"></i> Riwayat <span class="tab-count" id="cnt-riwayat">0</span>
    </button>
    <button class="tab-btn" id="tab-btn-rekap" onclick="switchTab('rekap')">
      <i class="fa-solid fa-chart-bar"></i> Rekap per Karyawan <span class="tab-count" id="cnt-rekap">0</span>
    </button>
  </div>

  <!-- Tab Riwayat -->
  <div class="tab-panel active" id="tab-riwayat">
    <div class="res-wrap">
      <div class="res-scroll">
        <table>
          <thead><tr>
            <th>#</th><th>Tgl Issue</th><th>NIK</th><th>Nama</th><th>Dept</th>
            <th>Level SP</th><th>No. Surat</th><th>Kategori</th><th>Status HR</th>
            <th>Masa Berlaku</th><th>Berlaku s/d</th><th>Panggilan</th><th>Input</th><th>Aksi</th>
          </tr></thead>
          <tbody id="tbody-riwayat"><tr class="empty-row"><td colspan="14">Memuat data…</td></tr></tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Tab Rekap -->
  <div class="tab-panel" id="tab-rekap">
    <div class="res-wrap">
      <div class="res-scroll">
        <table>
          <thead><tr>
            <th>#</th><th>NIK</th><th>Nama</th><th>Dept</th><th>Lokasi</th>
            <th title="Lisan/ST">L/ST</th><th>SP1</th><th>SP2</th><th>SP3</th>
            <th title="SP Pertama &amp; Terakhir">SP P&T</th><th>Skors</th><th>PHK</th>
            <th>Total</th><th>Level Terberat</th><th>Terakhir</th><th>Aksi</th>
          </tr></thead>
          <tbody id="tbody-rekap"><tr class="empty-row"><td colspan="16">Memuat data…</td></tr></tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- ── DETAIL PANEL (drawer) ── -->
<div class="dp-overlay" id="dp-overlay" onclick="closeDetail()"></div>
<div class="detail-panel" id="detail-panel">
  <div class="dp-title">
    <i class="fa-solid fa-file-contract" style="color:var(--pri)"></i>
    Detail SP
    <button class="dp-close" onclick="closeDetail()"><i class="fa-solid fa-xmark"></i></button>
  </div>
  <div id="dp-content"></div>
</div>

<!-- ── EDIT MODAL ── -->
<div id="edit-modal" class="modal hidden">
  <div class="modal-box">
    <button class="modal-close" onclick="closeEditModal()"><i class="fa-solid fa-xmark"></i></button>
    <div class="modal-title"><i class="fa-solid fa-pen-to-square" style="color:var(--pri)"></i> Edit Pelanggaran</div>
    <input type="hidden" id="e-id">

    <div class="form-section-title"><i class="fa-solid fa-user"></i> Karyawan</div>
    <div class="form-grid">
      <div class="fg"><label>NIK</label><input type="text" id="e-nik" readonly style="color:var(--muted)"></div>
      <div class="fg"><label>Nama</label><input type="text" id="e-nama" readonly style="color:var(--muted)"></div>
      <div class="fg"><label>Site</label><input type="text" id="e-site"></div>
    </div>

    <div class="form-section-title"><i class="fa-solid fa-gavel"></i> SP</div>
    <div class="form-grid">
      <div class="fg"><label>Tgl Kejadian</label><input type="date" id="e-tgl-kejadian"></div>
      <div class="fg"><label>Jam Kejadian</label><input type="time" id="e-jam-kejadian"></div>
      <div class="fg"><label>Tgl Issue SP <span class="req">*</span></label><input type="date" id="e-tgl"></div>
      <div class="fg">
        <label>Kategori</label>
        <select id="e-kategori">
          <option value="">— Pilih Kategori —</option>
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
        <select id="e-level">
          <option value="Lisan">Lisan</option><option value="ST">ST</option>
          <option value="SP 1">SP 1</option><option value="SP 2">SP 2</option>
          <option value="SP 3">SP 3</option><option value="SP PERTAMA & TERAKHIR">SP P&T</option>
          <option value="Skorsing">Skorsing</option><option value="PHK">PHK</option>
        </select>
      </div>
      <div class="fg">
        <label>Status</label>
        <select id="e-status">
          <option value="proses">Proses</option><option value="selesai">Selesai</option>
        </select>
      </div>
      <div class="fg"><label>Masa Berlaku (Bln)</label><input type="number" id="e-masa" min="1" max="36"></div>
      <div class="fg"><label>Nomor Surat</label><input type="text" id="e-nosurat"></div>
      <div class="fg"><label>Unit / Alat</label><input type="text" id="e-unit"></div>
      <div class="fg"><label>Tgl Berlaku</label><input type="date" id="e-berlaku"></div>
      <div class="fg"><label>Tgl Habis</label><input type="date" id="e-habis"></div>
      <div class="fg span3">
        <label>Cari Pasal</label>
        <div class="ep-pasal-wrap">
          <input type="text" id="e-pasal-cari" placeholder="Ketik kata kunci untuk cari pasal PP (cth: mangkir, terlambat, K3)…"
            autocomplete="off" oninput="onEditPasalSearch()" onfocus="loadPasalAll()">
          <div id="ep-pasal-drop" class="ep-pasal-drop hidden"></div>
        </div>
      </div>
      <div class="fg span3"><label>Pasal yang Dilanggar</label><textarea id="e-pasal" rows="2"></textarea></div>
      <div class="fg span2"><label>Referensi</label><input type="text" id="e-referensi" placeholder="cth: PP No 2 - Terlambat masuk kerja 2 kali dalam sebulan tanpa alasan yang sah"></div>
      <div class="fg span3"><label>Keterangan</label><textarea id="e-ket" rows="2"></textarea></div>
      <div class="fg span3"><label>Isi Pelanggaran</label><textarea id="e-pelanggaran" rows="3"></textarea></div>
      <div class="fg span2"><label>Kerusakan</label><textarea id="e-kerusakan" rows="2"></textarea></div>
      <div class="fg"><label>Nilai Kerusakan</label><input type="text" id="e-nilai-kerusakan"></div>
      <div class="fg span2"><label>Tindakan Korektif</label><textarea id="e-tindakan-korektif" rows="2"></textarea></div>
      <div class="fg span2"><label>Tindakan Disiplin</label><textarea id="e-tindakan-disiplin" rows="2"></textarea></div>
      <div class="fg span3"><label>Catatan</label><textarea id="e-catatan" rows="2"></textarea></div>
      <div class="fg"><label>Nama Atasan</label><input type="text" id="e-nama-atasan"></div>
      <div class="fg"><label>Jabatan Atasan</label><input type="text" id="e-jabatan-atasan"></div>
      <div class="fg"><label>HR Manager</label><input type="text" id="e-hr-manager"></div>
      <div class="fg"><label>HR Site</label><input type="text" id="e-hr-site"></div>
    </div>
    <div class="form-actions">
      <button class="btn primary" onclick="submitEdit()" style="font-size:13.5px;font-weight:800;padding:11px 22px">
        <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
      </button>
      <button class="btn" onclick="closeEditModal()"><i class="fa-solid fa-xmark"></i> Batal</button>
    </div>
  </div>
</div>

<!-- ── DETAIL SP MODAL ── -->
<div id="detail-modal" class="modal hidden">
  <div class="modal-box detail-modal-box">
    <button class="modal-close" onclick="closeDetailModal()"><i class="fa-solid fa-xmark"></i></button>
    <div class="modal-title">
      <i class="fa-solid fa-file-contract" style="color:var(--pri)"></i>
      Detail Surat Peringatan
      <span id="dm-badges" style="display:flex;gap:6px;margin-left:8px"></span>
    </div>
    <div id="dm-content"></div>
  </div>
</div>

<!-- ── ABORT SP MODAL ── -->
<div id="abort-modal" class="modal hidden">
  <div class="modal-box" style="max-width:480px">
    <button class="modal-close" onclick="closeAbortModal()"><i class="fa-solid fa-xmark"></i></button>
    <div class="modal-title">
      <i class="fa-solid fa-ban" style="color:var(--bad)"></i> Batalkan SP
    </div>
    <input type="hidden" id="abort-id">
    <div style="font-size:13px;color:var(--muted);margin-bottom:14px;background:rgba(239,68,68,.07);border:1px solid rgba(239,68,68,.2);border-radius:10px;padding:12px 14px">
      <i class="fa-solid fa-triangle-exclamation" style="color:#f87171"></i>
      SP <b id="abort-label"></b> akan ditandai <b style="color:#f87171">DIBATALKAN</b>. Data tidak dihapus, hanya statusnya yang berubah.
    </div>
    <div style="margin-bottom:14px">
      <label style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--muted);display:block;margin-bottom:6px">
        Alasan Pembatalan <span style="color:var(--bad)">*</span>
      </label>
      <textarea id="abort-alasan" rows="3" placeholder="cth: Karyawan mengajukan banding dan terbukti tidak bersalah…"
        style="width:100%;background:var(--bg);border:1px solid var(--line);color:var(--txt);padding:10px 12px;border-radius:9px;font-size:13px;font-family:'Inter',sans-serif;resize:vertical;box-sizing:border-box"></textarea>
    </div>
    <div class="form-actions">
      <button class="btn" style="background:rgba(239,68,68,.15);border-color:rgba(239,68,68,.4);color:#f87171;font-weight:800;padding:10px 20px;font-size:13.5px" onclick="submitAbort()">
        <i class="fa-solid fa-ban"></i> Konfirmasi Batalkan
      </button>
      <button class="btn" onclick="closeAbortModal()"><i class="fa-solid fa-xmark"></i> Batal</button>
    </div>
  </div>
</div>

<!-- ── CHECK IMPORT MODAL ── -->
<div id="check-modal" class="modal hidden">
  <div class="modal-box check-modal-box">
    <button class="modal-close" onclick="closeCheckModal()"><i class="fa-solid fa-xmark"></i></button>
    <div class="modal-title">
      <i class="fa-solid fa-magnifying-glass" style="color:var(--pri)"></i> Pratinjau Import Data
    </div>

    <!-- Summary badges -->
    <div id="ck-summary" style="display:flex;gap:10px;margin-bottom:16px;flex-wrap:wrap"></div>

    <!-- Tabs -->
    <div class="check-tabs">
      <button class="ck-tab-btn active" id="ck-tab-btn-baru" onclick="switchCheckTab('baru')">
        <i class="fa-solid fa-plus-circle" style="color:#4ade80"></i> Baru
        <span class="tab-count" id="ck-cnt-baru">0</span>
      </button>
      <button class="ck-tab-btn" id="ck-tab-btn-duplikat" onclick="switchCheckTab('duplikat')">
        <i class="fa-solid fa-copy" style="color:#fbbf24"></i> Duplikat
        <span class="tab-count" id="ck-cnt-duplikat">0</span>
      </button>
      <button class="ck-tab-btn" id="ck-tab-btn-error" onclick="switchCheckTab('error')">
        <i class="fa-solid fa-circle-xmark" style="color:#f87171"></i> Error / Gagal
        <span class="tab-count" id="ck-cnt-error">0</span>
      </button>
    </div>

    <!-- Tab: Baru -->
    <div id="ck-tab-baru" class="ck-tab-panel active">
      <div class="preview-scroll" style="max-height:320px">
        <table><thead><tr>
          <th>#</th><th>Baris</th><th>NIK</th><th>Nama</th><th>Tanggal</th><th>Level SP</th><th>No. Surat</th><th>Keterangan</th>
        </tr></thead><tbody id="ck-tbody-baru"></tbody></table>
      </div>
    </div>

    <!-- Tab: Duplikat -->
    <div id="ck-tab-duplikat" class="ck-tab-panel">
      <div class="ck-note-warn">
        <i class="fa-solid fa-triangle-exclamation"></i>
        Data ini sudah ada di database. Saat konfirmasi import, baris duplikat tetap akan ditambahkan sebagai record baru.
      </div>
      <div class="preview-scroll" style="max-height:300px">
        <table><thead><tr>
          <th>#</th><th>Baris</th><th>NIK</th><th>Nama</th><th>Tanggal</th><th>Level SP</th><th>No. Surat</th><th>Keterangan Duplikat</th>
        </tr></thead><tbody id="ck-tbody-duplikat"></tbody></table>
      </div>
    </div>

    <!-- Tab: Error -->
    <div id="ck-tab-error" class="ck-tab-panel">
      <div class="preview-scroll" style="max-height:320px">
        <table><thead><tr>
          <th>#</th><th>Baris</th><th>NIK</th><th>Tanggal</th><th>Level SP</th><th>Alasan Error</th>
        </tr></thead><tbody id="ck-tbody-error"></tbody></table>
      </div>
    </div>

    <!-- Actions -->
    <div class="form-actions" style="margin-top:14px;border-top:1px solid var(--line);padding-top:14px;flex-wrap:wrap">
      <button class="btn primary" id="ck-btn-import" onclick="confirmImport()" style="font-size:13.5px;font-weight:800;padding:11px 22px">
        <i class="fa-solid fa-file-import"></i> <span id="ck-import-label">Konfirmasi Import</span>
      </button>
      <button class="btn" onclick="closeCheckModal()"><i class="fa-solid fa-xmark"></i> Batal</button>
      <span id="ck-error-note" style="font-size:12px;color:var(--muted);margin-left:auto;align-self:center"></span>
    </div>
  </div>
</div>

<footer class="foot" style="margin-top:30px">
  <div><b>PT JHONLIN BARATAMA</b> · Pelanggaran &amp; Surat Peringatan</div>
  <div class="dev">Dikembangkan oleh: <b>Mursalim AK</b> — Supervisor HR Operation</div>
</footer>

<div id="loader" class="loader hidden">
  <div class="loader-inner">
    <img src="assets/logo.png" onerror="this.src='assets/logo.svg'" class="loader-logo" alt="JB">
    <div class="loader-text">MEMPROSES...</div>
  </div>
</div>
<div id="toast"></div>

<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
<script>
/* ═══════════════════════════════════════════════════
   CONST & STATE
═══════════════════════════════════════════════════ */
const API      = 'pelanggaran_api.php';
const KARY_API = 'api.php';
const IS_SUPER     = <?= $isSupervisor ? 'true' : 'false' ?>;
const CURRENT_USER = <?= json_encode($me['username'] ?? '') ?>;

/** Boleh edit/hapus: supervisor atau pembuat record */
function canEdit(r) { return IS_SUPER || r.created_by === CURRENT_USER; }

const SP_CLASS = {
  'Lisan':'sp-lisan','ST':'sp-st','SP 1':'sp-sp1','SP 2':'sp-sp2','SP 3':'sp-sp3',
  'SP PERTAMA & TERAKHIR':'sp-sppt','Skorsing':'sp-skors','PHK':'sp-phk'
};

/* Flash message dari redirect pelanggaran_input.php */
(function() {
  const p = new URLSearchParams(location.search);
  const id = p.get('added');
  if (id) { window.addEventListener('DOMContentLoaded', () => toast(`SP berhasil disimpan (ID #${id})`)); }
  // Bersihkan URL tanpa reload
  if (p.has('added')) history.replaceState({}, '', 'pelanggaran.php');
})();

let _riwayatData = [], _rekapData = [], _uploadRows = [];
let _curDetailId = null;
let _debTimer;
let _pasalAll = [], _pasalTimer;

/* ── Pasal Autocomplete (shared, dipakai edit modal) ── */
async function loadPasalAll() {
  if (_pasalAll.length) return;
  try {
    const r = await fetch(`${API}?action=pasal_list`);
    _pasalAll = await r.json();
  } catch {}
}

function onEditPasalSearch() {
  clearTimeout(_pasalTimer);
  const v   = $id('e-pasal-cari').value.trim().toLowerCase();
  const box = $id('ep-pasal-drop');
  if (!v) { box.classList.add('hidden'); return; }
  _pasalTimer = setTimeout(() => {
    const matches = _pasalAll.filter(p =>
      (p.jenis_pelanggaran||'').toLowerCase().includes(v) ||
      (p.reff||'').toLowerCase().includes(v)
    ).slice(0, 15);
    if (!matches.length) {
      box.innerHTML = '<div class="ep-pasal-item" style="color:var(--muted);font-size:12px">Tidak ditemukan</div>';
      box.classList.remove('hidden'); return;
    }
    const cls = (lvl) => lvl.includes('PHK')||lvl.includes('MENDESAK') ? 'pb-phk' : lvl.includes('PERTAMA') ? 'pb-sppt' : lvl.startsWith('SP') ? 'pb-sp1' : 'pb-lisan';
    box.innerHTML = matches.map(p => `
      <div class="ep-pasal-item" data-pasal="${(p.jenis_pelanggaran||'').replace(/"/g,'&quot;')}" data-reff="${p.reff||''}" data-punishment="${p.punishment||''}">
        <div class="ep-pasal-text">${p.jenis_pelanggaran||'—'}<span class="ep-pasal-badge ${cls(p.punishment||'')}">${p.punishment||''}</span></div>
        <div class="ep-pasal-meta">${p.reff||''}</div>
      </div>`).join('');
    box.querySelectorAll('.ep-pasal-item').forEach(el => {
      el.onclick = () => {
        $id('e-pasal').value     = el.dataset.pasal;
        $id('e-referensi').value = el.dataset.reff
          ? el.dataset.reff + ' - ' + el.dataset.pasal
          : el.dataset.pasal;
        box.classList.add('hidden');
        $id('e-pasal-cari').value = '';
      };
    });
    box.classList.remove('hidden');
  }, 200);
}

const $id = id => document.getElementById(id);

/* ═══════════════════════════════════════════════════
   TOAST
═══════════════════════════════════════════════════ */
function toast(msg, type = 'ok') {
  const el = document.createElement('div');
  el.className = `toast-msg toast-${type}`;
  el.innerHTML = `<i class="fa-solid fa-${type==='ok'?'circle-check':type==='warn'?'triangle-exclamation':'circle-xmark'}"></i> ${msg}`;
  $id('toast').appendChild(el);
  setTimeout(() => el.remove(), 3800);
}

/* ═══════════════════════════════════════════════════
   UPLOAD TOGGLE
═══════════════════════════════════════════════════ */
function toggleUpload() {
  const panel = $id('panel-upload');
  const btn   = $id('btn-toggle-upload');
  const open  = panel.style.display === 'none' || panel.style.display === '';
  panel.style.display = open ? 'block' : 'none';
  btn.classList.toggle('active', open);
  if (!open) clearUpload();
}

/* ═══════════════════════════════════════════════════
   UPLOAD
═══════════════════════════════════════════════════ */
const TMPL_COLS = ['NIK','Tanggal Pelanggaran (YYYY-MM-DD)','Level SP','Kategori','No Surat',
  'Tgl Kejadian','Unit','Keterangan','Pasal','Referensi','Masa Berlaku (Bulan)',
  'Tanggal Berlaku','Tanggal Habis','Isi Pelanggaran','Kerusakan','Nilai Kerusakan',
  'Tindakan Korektif','Tindakan Disiplin','Catatan','Nama Atasan','Jabatan Atasan',
  'HR Manager','HR Site'];
const COL_MAP = {
  'NIK':'nik','Tanggal Pelanggaran (YYYY-MM-DD)':'tanggal_pelanggaran',
  'Level SP':'level_sp','Kategori':'kategori_pelanggaran','No Surat':'no_surat',
  'Tgl Kejadian':'tgl_kejadian','Unit':'unit','Keterangan':'keterangan',
  'Pasal':'pasal','Referensi':'referensi','Masa Berlaku (Bulan)':'masa_berlaku',
  'Tanggal Berlaku':'tanggal_berlaku','Tanggal Habis':'tanggal_habis',
  'Isi Pelanggaran':'pelanggaran','Kerusakan':'kerusakan','Nilai Kerusakan':'nilai_kerusakan',
  'Tindakan Korektif':'tindakan_korektif_atasan','Tindakan Disiplin':'tindakan_disiplin',
  'Catatan':'catatan','Nama Atasan':'nama_atasan','Jabatan Atasan':'jabatan_atasan',
  'HR Manager':'hr_manager','HR Site':'hr_site'
};

function downloadTemplate() {
  const wb = XLSX.utils.book_new();
  const ws = XLSX.utils.aoa_to_sheet([
    TMPL_COLS,
    [10001,'2024-01-15','SP 1','Absensi','SP/HR/2024/001','2024-01-10','Dozer D85SS',
     'Mangkir 2x tidak berturut','ALFA/Mangkir PP No 12','PP No 12',2,
     '2024-01-15','2024-03-14','ALFA/MANGKIR 2 HARI','—','—',
     'SP dan coaching','Penundaan Promosi','—','Rio Pratama','Superintendent Mining',
     'Yuli Eka Sari','Muhammad Fauzan Abrar'],
  ]);
  ws['!cols'] = TMPL_COLS.map(() => ({wch:24}));
  XLSX.utils.book_append_sheet(wb, ws, 'Template SP');
  XLSX.writeFile(wb, 'Template_SP_Pelanggaran.xlsx');
}

function onDragOver(e)  { e.preventDefault(); $id('drop-zone').classList.add('dragover'); }
function onDragLeave()  { $id('drop-zone').classList.remove('dragover'); }
function onDrop(e)      { e.preventDefault(); onDragLeave(); processFile(e.dataTransfer.files[0]); }
function onFileSelect(e){ processFile(e.target.files[0]); e.target.value=''; }

function processFile(file) {
  if (!file || !file.name.match(/\.(xlsx?|xls)$/i)) { toast('File harus .xlsx', 'err'); return; }
  const reader = new FileReader();
  reader.onload = ev => {
    const wb   = XLSX.read(ev.target.result, {type:'array', cellDates:true});
    const ws   = wb.Sheets[wb.SheetNames[0]];
    const rows = XLSX.utils.sheet_to_json(ws, {defval:'', raw:false});
    _uploadRows = rows.map(r => {
      const out = {};
      Object.entries(r).forEach(([k,v]) => { const m = COL_MAP[k.trim()]; if (m) out[m] = String(v??'').trim(); });
      return out;
    }).filter(r => r.nik);
    renderPreview(_uploadRows);
  };
  reader.readAsArrayBuffer(file);
}

function renderPreview(rows) {
  if (!rows.length) { toast('Tidak ada baris valid', 'err'); return; }
  const keys = ['nik','tanggal_pelanggaran','level_sp','kategori_pelanggaran','no_surat','keterangan'];
  const hdrs = ['NIK','Tanggal','Level SP','Kategori','No. Surat','Keterangan'];
  $id('preview-thead').innerHTML = hdrs.map(h=>`<th>${h}</th>`).join('');
  $id('preview-tbody').innerHTML = rows.slice(0,10).map(r=>`<tr>${keys.map(k=>`<td>${r[k]??''}</td>`).join('')}</tr>`).join('');
  $id('preview-label').textContent = `${rows.length} baris`;
  $id('preview-warn').textContent  = rows.length>10 ? `(menampilkan 10)` : '';
  $id('preview-box').style.display = 'block';
}

async function doImport() {
  if (!_uploadRows.length) { toast('Tidak ada data', 'err'); return; }
  try {
    $id('loader').classList.remove('hidden');
    const r = await fetch(`${API}?action=import`, { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(_uploadRows) });
    let d;
    try {
      d = await r.json();
    } catch (_) {
      // Response bukan JSON — kemungkinan PHP fatal error
      const txt = await r.text().catch(() => '(kosong)');
      toast(`Server error ${r.status}: ${txt.substring(0, 180)}`, 'err');
      return;
    }
    if (!r.ok || d.error) { toast((d.detail ? d.error + ' — ' + d.detail : d.error) || `HTTP ${r.status}`, 'err'); return; }
    const parts = [`${d.inserted} ditambahkan`];
    if (d.skipped)       parts.push(`${d.skipped} duplikat dilewati`);
    if (d.errors?.length) parts.push(`${d.errors.length} error`);
    toast(`Import selesai: ${parts.join(', ')}.`, (d.errors?.length ? 'warn' : 'ok'));
    if (d.errors?.length) console.warn('Import errors:', d.errors);
    clearUpload(); loadData();
  } catch (e) { toast('Import gagal: ' + e.message, 'err'); }
  finally { $id('loader').classList.add('hidden'); }
}

function clearUpload() { _uploadRows=[]; $id('preview-box').style.display='none'; $id('preview-tbody').innerHTML=''; }

async function dedup() {
  if (!confirm('Hapus semua baris duplikat otomatis?\n\nSistem akan mempertahankan data dengan ID tertinggi (terbaru) dari setiap grup duplikat.\n\nLanjutkan?')) return;
  try {
    $id('loader').classList.remove('hidden');
    const r = await fetch(`${API}?action=dedup`, { method:'POST', headers:{'Content-Type':'application/json'}, body:'{}' });
    const d = await r.json();
    if (!r.ok || d.error) { toast(d.error || `HTTP ${r.status}`, 'err'); return; }
    toast(d.deleted ? `${d.deleted} baris duplikat dihapus.` : 'Tidak ada duplikat ditemukan.', d.deleted ? 'ok' : 'warn');
    if (d.deleted) loadData();
  } catch (e) { toast('Gagal: ' + e.message, 'err'); }
  finally { $id('loader').classList.add('hidden'); }
}

/* ═══════════════════════════════════════════════════
   LOAD DATA
═══════════════════════════════════════════════════ */
function buildQS() {
  const p = new URLSearchParams();
  const cari     = $id('flt-cari').value.trim();
  const level    = $id('flt-level').value;
  const kategori = $id('flt-kategori').value;
  const status   = $id('flt-status').value;
  const from     = $id('flt-from').value;
  const to       = $id('flt-to').value;
  if (cari)     p.set('cari', cari);
  if (level)    p.set('level_sp', level);
  if (kategori) p.set('kategori', kategori);
  if (status)   p.set('status', status);
  if (from)     p.set('from', from);
  if (to)       p.set('to', to);
  return p.toString();
}

async function loadData() {
  const qs = buildQS();
  try {
    $id('loader').classList.remove('hidden');
    const [riwayat, rekap] = await Promise.all([
      fetch(`${API}?action=list&${qs}`).then(r=>r.json()),
      fetch(`${API}?action=rekap&${qs}`).then(r=>r.json()),
    ]);
    _riwayatData = riwayat; _rekapData = rekap;
    renderRiwayat(riwayat);
    renderRekap(rekap);
    $id('cnt-riwayat').textContent = riwayat.length;
    $id('cnt-rekap').textContent   = rekap.length;
    $id('data-count').textContent  = `${riwayat.length} record`;
  } catch (e) { toast('Gagal memuat: ' + e.message, 'err'); }
  finally { $id('loader').classList.add('hidden'); }
}

function debounceLoad() { clearTimeout(_debTimer); _debTimer = setTimeout(loadData, 350); }
function resetFilter()  { ['flt-cari','flt-from','flt-to'].forEach(id=>$id(id).value=''); $id('flt-level').value=''; $id('flt-kategori').value=''; $id('flt-status').value=''; loadData(); }

/* ═══════════════════════════════════════════════════
   RENDER RIWAYAT
═══════════════════════════════════════════════════ */
function spBadge(lv) { return `<span class="sp-badge ${SP_CLASS[lv]??'sp-lisan'}">${lv}</span>`; }
function stBadge(st) {
  if (st === 'selesai')    return `<span class="status-badge st-selesai">Selesai HR</span>`;
  if (st === 'dibatalkan') return `<span class="status-badge st-batal"><i class="fa-solid fa-ban" style="font-size:9px"></i> Dibatalkan</span>`;
  return `<span class="status-badge st-proses">Belum Proses HR</span>`;
}
/* Format tanggal YYYY-MM-DD → DD/MM/YYYY (display only, DB tidak disentuh) */
function fmtTgl(str) {
  if (!str) return '—';
  const s = String(str).trim();
  const p = s.split('-');
  if (p.length === 3 && p[0].length === 4) return `${p[2]}/${p[1]}/${p[0]}`;
  return s;
}

function masaBadge(tglHabis, status) {
  if (status === 'dibatalkan') return `<span class="status-badge st-batal"><i class="fa-solid fa-ban" style="font-size:9px"></i> Dibatalkan</span>`;
  if (!tglHabis) return '<span style="color:var(--muted);font-size:11px">—</span>';
  const today = new Date(); today.setHours(0,0,0,0);
  const habis = new Date(tglHabis); habis.setHours(0,0,0,0);
  return habis >= today
    ? `<span class="status-badge st-aktif"><i class="fa-solid fa-circle-dot" style="font-size:7px;vertical-align:middle"></i> Aktif</span>`
    : `<span class="status-badge st-expired"><i class="fa-solid fa-circle-xmark" style="font-size:7px;vertical-align:middle"></i> Kadaluarsa</span>`;
}

function renderRiwayat(data) {
  const tbody = $id('tbody-riwayat');
  if (!data.length) { tbody.innerHTML='<tr class="empty-row"><td colspan="14"><i class="fa-solid fa-inbox"></i> Tidak ada data.</td></tr>'; return; }
  tbody.innerHTML = data.map((r,i) => {
    const habis = fmtTgl(r.tanggal_habis || r.tanggal_berlaku || '');
    const call  = +r.jml_panggilan > 0
      ? `<span style="color:var(--warn);font-weight:700">${r.jml_panggilan}×</span>`
      : '<span style="color:var(--muted)">—</span>';
    const aksi = `
      <button class="act-btn detail" title="Detail SP"   onclick="openDetailModal(${r.id})"><i class="fa-solid fa-eye"></i></button>
      <button class="act-btn print"  title="Cetak SP"    onclick="cetakSP(${r.id})"><i class="fa-solid fa-print"></i></button>
      <button class="act-btn call"   title="Panggilan"   onclick="openDetail(${r.id})"><i class="fa-solid fa-phone"></i></button>
      ${canEdit(r) ? `
        <button class="act-btn edit"  title="Edit SP"    onclick="openEditModal(${r.id})"><i class="fa-solid fa-pen"></i></button>
        <button class="act-btn del"   title="Hapus SP"   onclick="deleteRecord(${r.id})"><i class="fa-solid fa-trash"></i></button>
        ${r.status !== 'dibatalkan' ? `<button class="act-btn abort" title="Batalkan SP" onclick="openAbortModal(${r.id})"><i class="fa-solid fa-ban"></i></button>` : ''}
      ` : ''}`;
    return `<tr${r.status==='dibatalkan'?' style="opacity:.55"':''}>
      <td style="color:var(--muted)">${i+1}</td>
      <td style="font-weight:600;white-space:nowrap">${fmtTgl(r.tanggal_pelanggaran)}</td>
      <td style="color:var(--pri);font-weight:700">${r.nik}</td>
      <td class="emp-link" data-nik="${r.nik}" data-nama="${(r.nama??'').replace(/"/g,'&quot;')}" style="font-weight:600;cursor:pointer">${r.nama??'—'}</td>
      <td style="font-size:11.5px">${r.departemen??'—'}</td>
      <td>${spBadge(r.level_sp)}</td>
      <td style="font-size:11px;font-family:monospace">${r.no_surat??'—'}</td>
      <td style="font-size:11.5px">${r.kategori_pelanggaran??'—'}</td>
      <td>${stBadge(r.status)}</td>
      <td>${masaBadge(r.tanggal_habis, r.status)}</td>
      <td style="font-size:11.5px;white-space:nowrap">${habis}</td>
      <td style="text-align:center">${call}</td>
      <td style="font-size:11px;color:var(--muted)">${r.created_by_nama??r.created_by??'—'}</td>
      <td><div style="display:flex;gap:2px;flex-wrap:nowrap;align-items:center">${aksi}</div></td>
    </tr>`;
  }).join('');
}

/* ═══════════════════════════════════════════════════
   RENDER REKAP
═══════════════════════════════════════════════════ */
function renderRekap(data) {
  const tbody = $id('tbody-rekap');
  if (!data.length) { tbody.innerHTML='<tr class="empty-row"><td colspan="16"><i class="fa-solid fa-inbox"></i> Tidak ada data.</td></tr>'; return; }
  const maxT = Math.max(1, ...data.map(r=>+r.total));
  tbody.innerHTML = data.map((r,i) => {
    const pct = Math.round(+r.total/maxT*100);
    const v   = x => +x>0 ? `<b style="color:var(--bad)">${x}</b>` : `<span style="color:var(--muted)">—</span>`;
    const worst = r.level_terberat ? spBadge(r.level_terberat) : '—';
    return `<tr>
      <td style="color:var(--muted)">${i+1}</td>
      <td style="color:var(--pri);font-weight:700">${r.nik}</td>
      <td class="emp-link" data-nik="${r.nik}" data-nama="${(r.nama??'').replace(/"/g,'&quot;')}" style="font-weight:600;cursor:pointer">${r.nama??'—'}</td>
      <td>${r.departemen??'—'}</td><td>${r.lokasi??'—'}</td>
      <td>${v(r.st)}</td><td>${v(r.sp1)}</td><td>${v(r.sp2)}</td><td>${v(r.sp3)}</td>
      <td>${v(r.sppt)}</td><td>${v(r.skorsing)}</td><td>${v(r.phk)}</td>
      <td>
        <b style="font-size:14px;color:${+r.total>=3?'var(--bad)':+r.total>=2?'var(--warn)':'var(--txt)'}">${r.total}</b>
        <div class="rekap-bar"><div class="rekap-bar-fill" style="width:${pct}%"></div></div>
      </td>
      <td>${worst}</td>
      <td style="font-size:11.5px">${r.terakhir??'—'}</td>
      <td><button class="btn" style="padding:4px 10px;font-size:11px" onclick="filterByNIK('${r.nik}')"><i class="fa-solid fa-list"></i> Riwayat</button></td>
    </tr>`;
  }).join('');
}

function filterByNIK(nik) { $id('flt-cari').value=nik; switchTab('riwayat'); loadData(); }

/* ═══════════════════════════════════════════════════
   TABS
═══════════════════════════════════════════════════ */
function switchTab(name) {
  ['riwayat','rekap'].forEach(t => {
    $id('tab-'+t).classList.toggle('active', t===name);
    $id('tab-btn-'+t).classList.toggle('active', t===name);
  });
}

/* ═══════════════════════════════════════════════════
   DETAIL PANEL (panggilan + info)
═══════════════════════════════════════════════════ */
async function openDetail(id) {
  _curDetailId = id;
  const row = _riwayatData.find(r=>r.id==id);
  if (!row) return;
  $id('dp-overlay').classList.add('open');
  $id('detail-panel').classList.add('open');
  renderDetailContent(row);
  await loadPanggilan(id);
}

function closeDetail() {
  $id('dp-overlay').classList.remove('open');
  $id('detail-panel').classList.remove('open');
  _curDetailId = null;
}

function renderDetailContent(r) {
  const sp = spBadge(r.level_sp);
  const st = stBadge(r.status);
  $id('dp-content').innerHTML = `
    <div class="dp-row">
      <div class="dp-label">Karyawan</div>
      <div class="dp-val" style="font-weight:700;font-size:15px">${r.nama??'—'}</div>
      <div style="font-size:12px;color:var(--muted)">${r.nik} · ${r.jabatan??''} · ${r.departemen??''}</div>
    </div>
    <div class="dp-grid">
      <div class="dp-row"><div class="dp-label">Tgl Issue</div><div class="dp-val">${fmtTgl(r.tanggal_pelanggaran)}</div></div>
      <div class="dp-row"><div class="dp-label">Tgl Kejadian</div><div class="dp-val">${fmtTgl(r.tgl_kejadian)} ${r.jam_kejadian??''}</div></div>
      <div class="dp-row"><div class="dp-label">Level SP</div><div class="dp-val">${sp}</div></div>
        <div class="dp-row"><div class="dp-label">Status HR</div><div class="dp-val">${st}</div></div>
      <div class="dp-row"><div class="dp-label">Masa Berlaku</div><div class="dp-val">${masaBadge(r.tanggal_habis)}</div></div>
    </div>
    <div class="dp-row"><div class="dp-label">No. Surat</div><div class="dp-val" style="font-family:monospace">${r.no_surat??'—'}</div></div>
    <div class="dp-row"><div class="dp-label">Kategori</div><div class="dp-val">${r.kategori_pelanggaran??'—'} ${r.unit?'· '+r.unit:''}</div></div>
    <div class="dp-row"><div class="dp-label">Pasal</div><div class="dp-val">${r.pasal??'—'} <span style="color:var(--muted);font-size:11px">${r.referensi??''}</span></div></div>
    <div class="dp-row"><div class="dp-label">Keterangan</div><div class="dp-val">${r.keterangan??'—'}</div></div>
    <div class="dp-row"><div class="dp-label">Isi Pelanggaran</div><div class="dp-val">${r.pelanggaran??'—'}</div></div>
    <div class="dp-row"><div class="dp-label">Tindakan Disiplin</div><div class="dp-val">${r.tindakan_disiplin??'—'}</div></div>
    <div class="dp-row"><div class="dp-label">Periode Berlaku</div><div class="dp-val">${r.masa_berlaku??'—'} bln · ${fmtTgl(r.tanggal_berlaku)} s/d ${fmtTgl(r.tanggal_habis)}</div></div>
    <div class="dp-row"><div class="dp-label">Atasan</div><div class="dp-val">${r.nama_atasan??'—'} · ${r.jabatan_atasan??''}</div></div>
    <hr class="dp-divider">
    <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px">
      <b style="font-size:13px"><i class="fa-solid fa-bell" style="color:var(--warn)"></i> Riwayat Panggilan</b>
      <button class="btn" style="margin-left:auto;padding:4px 10px;font-size:11.5px" onclick="cetakPanggilan(${r.id})">
        <i class="fa-solid fa-print"></i> Cetak Panggilan
      </button>
    </div>
    <div class="panggilan-list" id="panggilan-list"></div>
    <div class="add-panggilan">
      <input type="date" id="pg-tgl" value="${new Date().toISOString().slice(0,10)}">
      <input type="text" id="pg-ket" placeholder="Keterangan panggilan…" style="flex:2">
      <button class="btn primary" onclick="addPanggilan()" style="padding:8px 12px;font-size:12px;white-space:nowrap">
        <i class="fa-solid fa-plus"></i> Tambah
      </button>
    </div>
    <hr class="dp-divider">
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <button class="btn" onclick="cetakSP(${r.id})" style="font-size:12.5px;padding:9px 14px">
        <i class="fa-solid fa-print" style="color:#4ade80"></i> Cetak SP
      </button>
      ${canEdit(r) ? `
        <button class="btn" onclick="openEditModal(${r.id});closeDetail()" style="font-size:12.5px;padding:9px 14px">
          <i class="fa-solid fa-pen" style="color:var(--pri)"></i> Edit
        </button>
      ` : ''}
      ${IS_SUPER ? `
        <button class="btn" onclick="toggleStatus(${r.id},'${r.status}');closeDetail()" style="font-size:12.5px;padding:9px 14px">
          <i class="fa-solid fa-${r.status==='selesai'?'rotate-left':'check'}" style="color:#4ade80"></i>
          ${r.status==='selesai'?'Buka kembali':'Selesaikan'}
        </button>
      ` : ''}
    </div>
  `;
}

async function loadPanggilan(sp_id) {
  try {
    const r    = await fetch(`${API}?action=panggilan_list&sp_id=${sp_id}`);
    const list = await r.json();
    const box  = $id('panggilan-list');
    if (!box) return;
    if (!list.length) { box.innerHTML = '<div style="font-size:12px;color:var(--muted);padding:6px 0">Belum ada panggilan.</div>'; return; }
    box.innerHTML = list.map((p,i) => `
      <div class="panggilan-item">
        <div class="panggilan-dot"></div>
        <div class="panggilan-info">
          <div class="panggilan-tgl">Panggilan ke-${i+1}: ${fmtTgl(p.tanggal)}</div>
          <div class="panggilan-ket">${p.keterangan||'—'} <span style="color:var(--muted);font-size:10.5px">· ${p.created_by??''}</span></div>
        </div>
        ${IS_SUPER ? `<button class="panggilan-del" title="Hapus" onclick="deletePanggilan(${p.id})"><i class="fa-solid fa-xmark"></i></button>` : ''}
      </div>`).join('');
  } catch {}
}

async function addPanggilan() {
  const tgl = $id('pg-tgl').value;
  const ket = $id('pg-ket').value;
  if (!tgl || !_curDetailId) { toast('Tanggal wajib diisi', 'err'); return; }
  try {
    const r = await fetch(`${API}?action=panggilan_add`, { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({sp_id:_curDetailId,tanggal:tgl,keterangan:ket}) });
    const d = await r.json();
    if (d.error) { toast(d.error, 'err'); return; }
    $id('pg-ket').value = '';
    await loadPanggilan(_curDetailId);
    // update counter di tabel
    loadData();
    toast('Panggilan ditambahkan');
  } catch (e) { toast('Gagal: ' + e.message, 'err'); }
}

async function deletePanggilan(id) {
  if (!confirm('Hapus panggilan ini?')) return;
  try {
    await fetch(`${API}?action=panggilan_delete`, { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({id}) });
    await loadPanggilan(_curDetailId);
    loadData();
    toast('Panggilan dihapus');
  } catch (e) { toast('Gagal: ' + e.message, 'err'); }
}

/* ═══════════════════════════════════════════════════
   DETAIL SP MODAL
═══════════════════════════════════════════════════ */
function openDetailModal(id) {
  const r = _riwayatData.find(x => x.id == id);
  if (!r) return;

  // Badges di judul
  $id('dm-badges').innerHTML = spBadge(r.level_sp) + ' ' + stBadge(r.status);

  const row = (label, val, full) => `
    <div${full ? ' style="grid-column:1/-1"' : ''}>
      <div class="dm-label">${label}</div>
      <div class="dm-val">${val || '<span style="color:var(--muted)">—</span>'}</div>
    </div>`;

  let html = `
    <div class="dm-karyawan">${r.nama ?? '—'}</div>
    <div class="dm-sub" style="margin-bottom:12px">${r.nik} · ${r.jabatan ?? ''} · ${r.departemen ?? ''}</div>
    <hr class="dm-divider">`;

  // Kotak merah jika dibatalkan
  if (r.status === 'dibatalkan') {
    html += `<div class="dm-batal-box">
      <div class="dm-batal-title"><i class="fa-solid fa-ban"></i> SP Ini Telah Dibatalkan</div>
      <div style="font-size:13px;color:var(--txt)">${r.alasan_batal || '(tidak ada alasan tercatat)'}</div>
    </div>`;
  }

  html += `<div class="dm-grid">
    ${row('Tanggal Issue SP', fmtTgl(r.tanggal_pelanggaran))}
    ${row('Tgl Kejadian', (fmtTgl(r.tgl_kejadian)) + (r.jam_kejadian ? ' ' + r.jam_kejadian : ''))}
    ${row('No. Surat', `<span style="font-family:monospace;font-size:12px">${r.no_surat ?? '—'}</span>`)}
    ${row('Kategori', r.kategori_pelanggaran)}
    ${row('Unit / Alat', r.unit)}
    ${row('Masa Berlaku', r.masa_berlaku ? r.masa_berlaku + ' bulan' : null)}
    ${row('Berlaku', r.tanggal_berlaku ? fmtTgl(r.tanggal_berlaku) + ' s/d ' + fmtTgl(r.tanggal_habis) : null)}
    ${row('Masa SP', masaBadge(r.tanggal_habis))}
  </div>
  <hr class="dm-divider">
  <div class="dm-grid">
    ${row('Pasal yang Dilanggar', r.pasal, true)}
    ${row('Referensi', r.referensi)}
    ${row('Keterangan', r.keterangan, true)}
    ${row('Isi Pelanggaran', r.pelanggaran, true)}
    ${row('Kerusakan', r.kerusakan)}
    ${row('Nilai Kerusakan', r.nilai_kerusakan)}
    ${row('Tindakan Korektif Atasan', r.tindakan_korektif_atasan, true)}
    ${row('Tindakan Disiplin', r.tindakan_disiplin, true)}
    ${row('Catatan', r.catatan, true)}
  </div>
  <hr class="dm-divider">
  <div class="dm-grid">
    ${row('Nama Atasan', r.nama_atasan)}
    ${row('Jabatan Atasan', r.jabatan_atasan)}
    ${row('HR Manager', r.hr_manager)}
    ${row('HR Site', r.hr_site)}
    ${row('Input Oleh', r.created_by_nama ?? r.created_by)}
  </div>
  <hr class="dm-divider">
  <div class="form-actions" style="flex-wrap:wrap">
    <button class="btn print" style="border-color:rgba(34,197,94,.4);color:#4ade80;padding:9px 16px;font-size:13px" onclick="cetakSP(${r.id})">
      <i class="fa-solid fa-print"></i> Cetak SP
    </button>
    <button class="btn" style="padding:9px 16px;font-size:13px" onclick="openPanggilan(${r.id});closeDetailModal()">
      <i class="fa-solid fa-phone" style="color:#fbbf24"></i> Panggilan
    </button>
    ${canEdit(r) && r.status !== 'dibatalkan' ? `
      <button class="btn" style="padding:9px 16px;font-size:13px" onclick="openEditModal(${r.id});closeDetailModal()">
        <i class="fa-solid fa-pen" style="color:var(--pri)"></i> Edit
      </button>
      <button class="btn" style="border-color:rgba(239,68,68,.4);color:#f87171;padding:9px 16px;font-size:13px" onclick="openAbortModal(${r.id});closeDetailModal()">
        <i class="fa-solid fa-ban"></i> Batalkan SP
      </button>
    ` : ''}
    ${IS_SUPER ? `
      <button class="btn" style="padding:9px 16px;font-size:13px" onclick="toggleStatusFromDetail(${r.id},'${r.status}')">
        <i class="fa-solid fa-${r.status==='selesai'?'rotate-left':'check'}" style="color:#4ade80"></i>
        ${r.status==='selesai' ? 'Buka Kembali' : r.status==='dibatalkan' ? 'Pulihkan SP' : 'Selesaikan'}
      </button>
    ` : ''}
  </div>`;

  $id('dm-content').innerHTML = html;
  $id('detail-modal').classList.remove('hidden');
}

function closeDetailModal() { $id('detail-modal').classList.add('hidden'); }

/* ═══════════════════════════════════════════════════
   ABORT SP MODAL
═══════════════════════════════════════════════════ */
function openAbortModal(id) {
  const r = _riwayatData.find(x => x.id == id);
  $id('abort-id').value    = id;
  $id('abort-alasan').value = '';
  $id('abort-label').textContent = r ? `#${r.id} · ${r.nama ?? ''} · ${r.level_sp}` : `#${id}`;
  $id('abort-modal').classList.remove('hidden');
}

function closeAbortModal() { $id('abort-modal').classList.add('hidden'); }

async function submitAbort() {
  const id     = $id('abort-id').value;
  const alasan = $id('abort-alasan').value.trim();
  if (!alasan) { toast('Alasan pembatalan wajib diisi', 'err'); return; }
  try {
    $id('loader').classList.remove('hidden');
    const r = await fetch(`${API}?action=abort`, {
      method: 'POST', headers: {'Content-Type':'application/json'},
      body: JSON.stringify({ id: parseInt(id), alasan_batal: alasan })
    });
    const d = await r.json();
    if (d.error) { toast(d.error, 'err'); return; }
    toast('SP berhasil dibatalkan.', 'warn');
    closeAbortModal();
    loadData();
  } catch (e) { toast('Gagal: ' + e.message, 'err'); }
  finally { $id('loader').classList.add('hidden'); }
}

/* ═══════════════════════════════════════════════════
   CETAK SP & PANGGILAN
═══════════════════════════════════════════════════ */
function cetakSP(id)        { window.open(`sp_cetak.php?id=${id}`, '_blank'); }
function cetakPanggilan(id) { window.open(`sp_cetak_panggilan.php?id=${id}`, '_blank'); }

/* alias untuk tombol di detail modal */
function openPanggilan(id) { openDetail(id); }

/* ═══════════════════════════════════════════════════
   STATUS TOGGLE
═══════════════════════════════════════════════════ */
async function toggleStatus(id, curStatus) {
  const newStatus = curStatus === 'selesai' ? 'proses'
                  : curStatus === 'dibatalkan' ? 'proses' : 'selesai';
  try {
    const r = await fetch(`${API}?action=status`, { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({id, status:newStatus}) });
    const d = await r.json();
    if (d.error) { toast(d.error, 'err'); return; }
    toast(`Status diubah ke "${newStatus}"`);
    loadData();
  } catch (e) { toast('Gagal: ' + e.message, 'err'); }
}

async function toggleStatusFromDetail(id, curStatus) {
  await toggleStatus(id, curStatus);
  closeDetailModal();
}

/* ═══════════════════════════════════════════════════
   EDIT MODAL
═══════════════════════════════════════════════════ */
async function openEditModal(id) {
  try {
    const r = await fetch(`${API}?action=get&id=${id}`);
    const d = await r.json();
    if (!d) { toast('Data tidak ditemukan', 'err'); return; }
    $id('e-id').value             = d.id;
    $id('e-nik').value            = d.nik;
    $id('e-nama').value           = d.nama ?? '';
    $id('e-site').value           = d.site ?? '';
    $id('e-tgl-kejadian').value   = d.tgl_kejadian ?? '';
    $id('e-jam-kejadian').value   = d.jam_kejadian ?? '';
    $id('e-tgl').value            = d.tanggal_pelanggaran ?? '';
    $id('e-kategori').value       = d.kategori_pelanggaran ?? '';
    $id('e-level').value          = d.level_sp ?? '';
    $id('e-status').value         = d.status ?? 'proses';
    $id('e-masa').value           = d.masa_berlaku ?? '';
    $id('e-nosurat').value        = d.no_surat ?? '';
    $id('e-unit').value           = d.unit ?? '';
    $id('e-berlaku').value        = d.tanggal_berlaku ?? '';
    $id('e-habis').value          = d.tanggal_habis ?? '';
    $id('e-pasal').value          = d.pasal ?? '';
    $id('e-referensi').value      = d.referensi ?? '';
    $id('e-ket').value            = d.keterangan ?? '';
    $id('e-pelanggaran').value    = d.pelanggaran ?? '';
    $id('e-kerusakan').value      = d.kerusakan ?? '';
    $id('e-nilai-kerusakan').value= d.nilai_kerusakan ?? '';
    $id('e-tindakan-korektif').value = d.tindakan_korektif_atasan ?? '';
    $id('e-tindakan-disiplin').value = d.tindakan_disiplin ?? '';
    $id('e-catatan').value        = d.catatan ?? '';
    $id('e-nama-atasan').value    = d.nama_atasan ?? '';
    $id('e-jabatan-atasan').value = d.jabatan_atasan ?? '';
    $id('e-hr-manager').value     = d.hr_manager ?? '';
    $id('e-hr-site').value        = d.hr_site ?? '';
    $id('e-pasal-cari').value = '';
    $id('ep-pasal-drop').classList.add('hidden');
    loadPasalAll();
    $id('edit-modal').classList.remove('hidden');
  } catch (e) { toast('Gagal memuat: ' + e.message, 'err'); }
}

function closeEditModal() {
  $id('edit-modal').classList.add('hidden');
  $id('e-pasal-cari').value = '';
  $id('ep-pasal-drop').classList.add('hidden');
}

/* Auto-hitung Tgl Habis = Tgl Berlaku + Masa Berlaku (bulan).
   Tgl Berlaku TIDAK pernah diisi/ditimpa otomatis di sini — murni manual,
   karena di mode edit nilainya sudah ada dan bisa sengaja beda dari Tgl Issue. */
function recalcHabisEdit() {
  const masa    = parseInt($id('e-masa').value);
  const berlaku = $id('e-berlaku').value || $id('e-tgl').value;
  if (!masa || !berlaku) return;
  const tgl = new Date(berlaku);
  tgl.setMonth(tgl.getMonth() + masa);
  $id('e-habis').value = tgl.toISOString().slice(0,10);
}
$id('e-masa').addEventListener('change', recalcHabisEdit);
$id('e-berlaku').addEventListener('change', recalcHabisEdit);

async function submitEdit() {
  const id = $id('e-id').value;
  if (!$id('e-tgl').value)   { toast('Tanggal wajib', 'err'); return; }
  if (!$id('e-level').value) { toast('Level SP wajib', 'err'); return; }
  const body = {
    id:                      parseInt(id),
    nik:                     parseInt($id('e-nik').value),
    tgl_kejadian:            $id('e-tgl-kejadian').value,
    jam_kejadian:            $id('e-jam-kejadian').value,
    tanggal_pelanggaran:     $id('e-tgl').value,
    kategori_pelanggaran:    $id('e-kategori').value,
    unit:                    $id('e-unit').value,
    keterangan:              $id('e-ket').value,
    kerusakan:               $id('e-kerusakan').value,
    nilai_kerusakan:         $id('e-nilai-kerusakan').value,
    pasal:                   $id('e-pasal').value,
    referensi:               $id('e-referensi').value,
    pelanggaran:             $id('e-pelanggaran').value,
    level_sp:                $id('e-level').value,
    no_surat:                $id('e-nosurat').value,
    status:                  $id('e-status').value,
    masa_berlaku:            $id('e-masa').value,
    tanggal_berlaku:         $id('e-berlaku').value,
    tanggal_habis:           $id('e-habis').value,
    tindakan_korektif_atasan:$id('e-tindakan-korektif').value,
    tindakan_disiplin:       $id('e-tindakan-disiplin').value,
    catatan:                 $id('e-catatan').value,
    nik_atasan:              '',
    nama_atasan:             $id('e-nama-atasan').value,
    jabatan_atasan:          $id('e-jabatan-atasan').value,
    hr_manager:              $id('e-hr-manager').value,
    hr_site:                 $id('e-hr-site').value,
  };
  try {
    $id('loader').classList.remove('hidden');
    const r = await fetch(`${API}?action=edit`, { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(body) });
    const d = await r.json();
    if (d.error) { toast(d.error, 'err'); return; }
    toast('Perubahan disimpan.');
    closeEditModal(); loadData();
  } catch (e) { toast('Gagal: ' + e.message, 'err'); }
  finally { $id('loader').classList.add('hidden'); }
}

/* ═══════════════════════════════════════════════════
   DELETE
═══════════════════════════════════════════════════ */
async function deleteRecord(id) {
  const row = _riwayatData.find(r=>r.id==id);
  const label = row ? `${row.nama} · ${row.level_sp} · ${row.tanggal_pelanggaran}` : `ID #${id}`;
  if (!confirm(`Hapus record:\n"${label}"\n\nYakin?`)) return;
  try {
    $id('loader').classList.remove('hidden');
    const r = await fetch(`${API}?action=delete`, { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({id}) });
    const d = await r.json();
    if (d.error) { toast(d.error, 'err'); return; }
    toast('Record dihapus.'); loadData();
  } catch (e) { toast('Gagal: ' + e.message, 'err'); }
  finally { $id('loader').classList.add('hidden'); }
}

/* ═══════════════════════════════════════════════════
   DOWNLOAD
   Kolom sheet/CSV "Detail" mengikuti urutan PERSIS
   format referensi HR (33 kolom, No s/d Created By).
   Jangan ubah urutan tanpa konfirmasi ulang ke user.
═══════════════════════════════════════════════════ */
const DETAIL_HEADERS = [
  'No','No Surat','Tanggal Kejadian','Jam Kejadian','NIK','Personal Number',
  'Nama\nKaryawan','Jabatan','Departemen','Site','Unit','Kategori Pelanggaran',
  'Pasal','Referensi\n(PP, IM, SKD)','Punishment','Masa Berlaku','Mulai','Berakhir',
  'Pelanggaran','Keterangan','Kerusakan','Nilai Kerusakan','Tindakan Korektif Atasan',
  'Tindakan Disiplin','Catatan','NIK Atasan','Nama Atasan','Jabatan Atasan',
  'Approve HR Manager','HR Site','Status','Issue Date','Created By'
];

function statusLabelSP(status) {
  return status === 'dibatalkan' ? 'Dibatalkan' : status === 'selesai' ? 'Selesai' : 'Proses';
}

function detailRow(r, i) {
  return [
    i + 1, r.no_surat, r.tgl_kejadian, r.jam_kejadian, r.nik, r.nik_sap,
    r.nama, r.jabatan, r.departemen, r.site, r.unit, r.kategori_pelanggaran,
    r.pasal, r.referensi, r.level_sp, r.masa_berlaku, r.tanggal_berlaku, r.tanggal_habis,
    r.pelanggaran, r.keterangan, r.kerusakan, r.nilai_kerusakan, r.tindakan_korektif_atasan,
    r.tindakan_disiplin, r.catatan, r.nik_atasan, r.nama_atasan, r.jabatan_atasan,
    r.hr_manager, r.hr_site, statusLabelSP(r.status), r.tanggal_pelanggaran,
    r.created_by_nama ?? r.created_by,
  ];
}

function downloadExcel() {
  if (!_riwayatData.length && !_rekapData.length) { toast('Tidak ada data','err'); return; }
  const wb = XLSX.utils.book_new();
  const stamp = new Date().toISOString().slice(0,10);

  /* Rekap */
  const rH = ['NIK','Nama','Dept','Lokasi','L/ST','SP1','SP2','SP3','SP P&T','Skors','PHK','Total','Level Terberat','Terakhir'];
  const rR = _rekapData.map(r=>[r.nik,r.nama,r.departemen,r.lokasi,r.st,r.sp1,r.sp2,r.sp3,r.sppt,r.skorsing,r.phk,r.total,r.level_terberat,r.terakhir]);
  const wsR = XLSX.utils.aoa_to_sheet([['Rekap Pelanggaran — '+stamp],[],rH,...rR]);
  wsR['!cols'] = [{wch:12},{wch:28},{wch:20},{wch:14},...Array(10).fill({wch:8}),{wch:20},{wch:12}];
  XLSX.utils.book_append_sheet(wb, wsR, 'Rekap');

  /* Detail — urutan kolom sama persis dengan format referensi HR */
  const dR = _riwayatData.map((r,i) => detailRow(r,i));
  const wsD = XLSX.utils.aoa_to_sheet([DETAIL_HEADERS, ...dR]);
  wsD['!cols'] = Array(DETAIL_HEADERS.length).fill({wch:18});
  XLSX.utils.book_append_sheet(wb, wsD, 'Detail');

  XLSX.writeFile(wb, `Pelanggaran_SP_${stamp}.xlsx`);
}

function downloadCSV() {
  const isRekap = document.querySelector('.tab-btn.active')?.id === 'tab-btn-rekap';
  let rows, headers, filename;
  if (isRekap) {
    headers = ['NIK','Nama','Dept','Lokasi','L/ST','SP1','SP2','SP3','SP P&T','Skors','PHK','Total','Level Terberat','Terakhir'];
    rows    = _rekapData.map(r=>[r.nik,r.nama,r.departemen,r.lokasi,r.st,r.sp1,r.sp2,r.sp3,r.sppt,r.skorsing,r.phk,r.total,r.level_terberat,r.terakhir]);
    filename = 'Rekap_Pelanggaran';
  } else {
    headers  = DETAIL_HEADERS;
    rows     = _riwayatData.map((r,i) => detailRow(r,i));
    filename = 'Riwayat_Pelanggaran';
  }
  if (!rows.length) { toast('Tidak ada data','err'); return; }
  const csv = [headers,...rows].map(row=>
    row.map(v=>{const s=v==null?'':String(v);return s.includes(',')||s.includes('"')||s.includes('\n')?`"${s.replace(/"/g,'""')}"`:s;}).join(',')
  ).join('\r\n');
  const blob = new Blob(['﻿'+csv],{type:'text/csv;charset=utf-8'});
  const a    = Object.assign(document.createElement('a'),{href:URL.createObjectURL(blob),download:`${filename}_${new Date().toISOString().slice(0,10)}.csv`});
  document.body.appendChild(a); a.click(); document.body.removeChild(a);
}

/* ═══════════════════════════════════════════════════
   GLOBAL CLICKS
═══════════════════════════════════════════════════ */
document.addEventListener('click', e => {
  const link = e.target.closest('.emp-link');
  if (link) {
    const fltFrom = $id('flt-from')?.value;
    const fltTo   = $id('flt-to')?.value;
    const p = new URLSearchParams({ niks: link.dataset.nik });
    if (fltFrom) p.set('from', fltFrom);
    if (fltTo)   p.set('to',   fltTo);
    window.open('cek-record.php?' + p.toString(), '_blank');
  }
  if (e.target.id === 'edit-modal') closeEditModal();
  if (!e.target.closest('.ep-pasal-wrap')) $id('ep-pasal-drop')?.classList.add('hidden');
});

document.addEventListener('keydown', e => { if (e.key === 'Escape') { closeEditModal(); closeDetail(); closeCheckModal(); closeDetailModal(); closeAbortModal(); } });

/* ═══════════════════════════════════════════════════
   CHECK IMPORT (dry-run sebelum masuk DB)
═══════════════════════════════════════════════════ */
let _checkResult = null;

async function doCheck() {
  if (!_uploadRows.length) { toast('Tidak ada data', 'err'); return; }
  try {
    $id('loader').classList.remove('hidden');
    const r = await fetch(`${API}?action=check_import`, {
      method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify(_uploadRows)
    });
    const d = await r.json();
    // d.error bisa berupa string (fatal error) ATAU array (kategori error baris) — bedakan keduanya
    if (typeof d.error === 'string') { toast(d.error, 'err'); return; }
    if (!Array.isArray(d.baru)) { toast('Response tidak valid dari server', 'err'); return; }
    _checkResult = d;
    showCheckModal(d);
  } catch (e) { toast('Gagal cek: ' + e.message, 'err'); }
  finally { $id('loader').classList.add('hidden'); }
}

function showCheckModal(d) {
  const totalImport = d.baru.length + d.duplikat.length;

  // Summary badges
  $id('ck-summary').innerHTML = `
    <span class="ck-count-badge" style="background:rgba(34,197,94,.15);color:#4ade80">
      <i class="fa-solid fa-plus-circle"></i> ${d.baru.length} Baru (akan ditambah)
    </span>
    <span class="ck-count-badge" style="background:rgba(245,158,11,.18);color:#fbbf24">
      <i class="fa-solid fa-copy"></i> ${d.duplikat.length} Duplikat (peringatan)
    </span>
    <span class="ck-count-badge" style="background:rgba(239,68,68,.2);color:#f87171">
      <i class="fa-solid fa-circle-xmark"></i> ${d.error.length} Error (tidak diimport)
    </span>`;

  // Tab counts
  $id('ck-cnt-baru').textContent     = d.baru.length;
  $id('ck-cnt-duplikat').textContent = d.duplikat.length;
  $id('ck-cnt-error').textContent    = d.error.length;

  // Tab: Baru
  $id('ck-tbody-baru').innerHTML = d.baru.length
    ? d.baru.map((r,i) => `<tr>
        <td style="color:var(--muted)">${i+1}</td>
        <td style="color:var(--muted)">Baris ${r.row_no}</td>
        <td style="color:var(--pri);font-weight:700">${r.nik}</td>
        <td style="font-weight:600">${r.nama||'—'}</td>
        <td>${r.tanggal_pelanggaran||'—'}</td>
        <td>${spBadge(r.level_sp)}</td>
        <td style="font-size:11px;font-family:monospace">${r.no_surat||'—'}</td>
        <td style="font-size:11.5px">${r.keterangan||'—'}</td>
      </tr>`).join('')
    : '<tr class="empty-row"><td colspan="8"><i class="fa-solid fa-inbox"></i> Tidak ada baris baru.</td></tr>';

  // Tab: Duplikat
  $id('ck-tbody-duplikat').innerHTML = d.duplikat.length
    ? d.duplikat.map((r,i) => `<tr>
        <td style="color:var(--muted)">${i+1}</td>
        <td style="color:var(--muted)">Baris ${r.row_no}</td>
        <td style="color:var(--pri);font-weight:700">${r.nik}</td>
        <td style="font-weight:600">${r.nama||'—'}</td>
        <td>${r.tanggal_pelanggaran||'—'}</td>
        <td>${spBadge(r.level_sp)}</td>
        <td style="font-size:11px;font-family:monospace">${r.no_surat||'—'}</td>
        <td style="font-size:11.5px;color:var(--warn)"><i class="fa-solid fa-triangle-exclamation"></i> ${r.reason||'—'}</td>
      </tr>`).join('')
    : '<tr class="empty-row"><td colspan="8"><i class="fa-solid fa-circle-check" style="color:#4ade80"></i> Tidak ada duplikat.</td></tr>';

  // Tab: Error
  $id('ck-tbody-error').innerHTML = d.error.length
    ? d.error.map((r,i) => `<tr>
        <td style="color:var(--muted)">${i+1}</td>
        <td style="color:var(--muted)">Baris ${r.row_no}</td>
        <td style="color:var(--pri)">${r.nik||'—'}</td>
        <td>${r.tanggal_pelanggaran||'—'}</td>
        <td>${r.level_sp||'—'}</td>
        <td style="color:var(--bad);font-size:11.5px"><i class="fa-solid fa-circle-xmark"></i> ${r.reason}</td>
      </tr>`).join('')
    : '<tr class="empty-row"><td colspan="6"><i class="fa-solid fa-circle-check" style="color:#4ade80"></i> Tidak ada error.</td></tr>';

  // Import button
  $id('ck-import-label').textContent = `Konfirmasi Import (${totalImport} baris)`;
  $id('ck-btn-import').disabled = totalImport === 0;
  $id('ck-error-note').textContent = d.error.length
    ? `${d.error.length} baris error tidak akan diimport.` : '';

  // Auto-switch ke tab paling relevan
  if (d.baru.length)           switchCheckTab('baru');
  else if (d.duplikat.length)  switchCheckTab('duplikat');
  else                         switchCheckTab('error');

  $id('check-modal').classList.remove('hidden');
}

function switchCheckTab(name) {
  ['baru','duplikat','error'].forEach(t => {
    $id('ck-tab-' + t).classList.toggle('active', t === name);
    $id('ck-tab-btn-' + t).classList.toggle('active', t === name);
  });
}

function closeCheckModal() { $id('check-modal').classList.add('hidden'); }

async function confirmImport() {
  closeCheckModal();
  await doImport();
}

/* ── INIT ── */
loadData();
</script>
<script src="assets/autologout.js"></script>
</body>
</html>
