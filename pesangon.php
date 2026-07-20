<?php
/**
 * Kalkulator Pesangon — PP No. 35 Tahun 2021 (UU Cipta Kerja)
 * Akses: Supervisor only
 */
declare(strict_types=1);
require __DIR__ . '/auth.php';
require_supervisor();

$cssV = @filemtime(__DIR__ . '/assets/style.css') ?: time();
$me   = current_user();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Kalkulator Pesangon · PT JHONLIN BARATAMA</title>
<link rel="icon" type="image/png" href="assets/logo.png">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
/* ═══════════════════════════════════════════════
   BASE & RESET
═══════════════════════════════════════════════ */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

:root {
  --bg:       #0f1117;
  --bg2:      #161820;
  --bg3:      #1e2030;
  --border:   #2a2d3e;
  --border2:  #363a52;
  --text:     #e2e8f0;
  --muted:    #8892a4;
  --accent:   #6c63ff;
  --accent2:  #818cf8;
  --green:    #22c55e;
  --red:      #ef4444;
  --yellow:   #f59e0b;
  --blue:     #3b82f6;
  --cyan:     #06b6d4;
  --gold:     #f59e0b;
  --radius:   14px;
  --shadow:   0 4px 24px rgba(0,0,0,.45);
}

body {
  font-family: 'Inter', sans-serif;
  background: var(--bg);
  color: var(--text);
  min-height: 100vh;
  line-height: 1.6;
}

/* ═══════════════════════════════════════════════
   TOP BAR
═══════════════════════════════════════════════ */
.topbar {
  background: linear-gradient(135deg, #1a1b2e 0%, #16213e 50%, #0f3460 100%);
  border-bottom: 1px solid var(--border);
  padding: 0 28px;
  height: 64px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  position: sticky;
  top: 0;
  z-index: 100;
  backdrop-filter: blur(12px);
}
.brand { display: flex; align-items: center; gap: 14px; }
.brand-logo { width: 36px; height: 36px; object-fit: contain; filter: drop-shadow(0 0 8px rgba(108,99,255,.6)); }
.brand h1 { font-size: 15px; font-weight: 700; letter-spacing: .3px; }
.brand .subtitle { font-size: 11px; color: var(--accent2); font-weight: 500; }
.topbar-actions { display: flex; gap: 8px; align-items: center; }
.btn {
  display: inline-flex; align-items: center; gap: 7px;
  padding: 7px 14px; border-radius: 8px; font-size: 12.5px; font-weight: 600;
  cursor: pointer; text-decoration: none; border: 1px solid var(--border2);
  background: rgba(255,255,255,.06); color: var(--text);
  transition: all .2s;
}
.btn:hover { background: rgba(108,99,255,.2); border-color: var(--accent); color: #fff; }
.btn.primary { background: linear-gradient(135deg, var(--accent), #4f46e5); border-color: var(--accent); color: #fff; }
.btn.primary:hover { filter: brightness(1.15); transform: translateY(-1px); }
.btn.success { background: linear-gradient(135deg, #16a34a, #15803d); border-color: var(--green); color: #fff; }
.btn.success:hover { filter: brightness(1.1); }

/* ═══════════════════════════════════════════════
   HERO
═══════════════════════════════════════════════ */
.hero {
  background: linear-gradient(135deg, #1a1b2e 0%, #0d1b3e 50%, #1a0533 100%);
  padding: 48px 32px 40px;
  text-align: center;
  position: relative;
  overflow: hidden;
  border-bottom: 1px solid var(--border);
}
.hero::before {
  content: '';
  position: absolute; inset: 0;
  background: radial-gradient(ellipse 60% 80% at 50% 0%, rgba(108,99,255,.18), transparent);
  pointer-events: none;
}
.hero-icon {
  width: 72px; height: 72px;
  background: linear-gradient(135deg, var(--accent), #4f46e5);
  border-radius: 20px;
  display: inline-flex; align-items: center; justify-content: center;
  font-size: 32px; margin-bottom: 18px;
  box-shadow: 0 8px 32px rgba(108,99,255,.4);
}
.hero h2 { font-size: 28px; font-weight: 800; letter-spacing: -.5px; }
.hero p { color: var(--muted); font-size: 14px; margin-top: 8px; }
.hero-badges { display: flex; justify-content: center; gap: 10px; margin-top: 16px; flex-wrap: wrap; }
.badge-law {
  display: inline-flex; align-items: center; gap: 6px;
  padding: 5px 12px; border-radius: 20px; font-size: 11.5px; font-weight: 600;
  background: rgba(108,99,255,.15); border: 1px solid rgba(108,99,255,.3); color: var(--accent2);
}

/* ═══════════════════════════════════════════════
   LAYOUT
═══════════════════════════════════════════════ */
.page-wrap {
  max-width: 1320px;
  margin: 0 auto;
  padding: 32px 24px 80px;
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 28px;
  align-items: start;
}
@media (max-width: 900px) { .page-wrap { grid-template-columns: 1fr; } }

/* ═══════════════════════════════════════════════
   CARDS
═══════════════════════════════════════════════ */
.card {
  background: var(--bg2);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  overflow: hidden;
  box-shadow: var(--shadow);
}
.card-header {
  padding: 18px 22px 14px;
  border-bottom: 1px solid var(--border);
  display: flex; align-items: center; gap: 10px;
}
.card-header .ch-icon {
  width: 36px; height: 36px; border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  font-size: 16px; flex-shrink: 0;
}
.card-header h3 { font-size: 14px; font-weight: 700; }
.card-header p  { font-size: 11.5px; color: var(--muted); margin-top: 1px; }
.card-body { padding: 20px 22px; }

/* ═══════════════════════════════════════════════
   SEARCH KARYAWAN
═══════════════════════════════════════════════ */
.search-wrap { position: relative; margin-bottom: 18px; }
.search-input {
  width: 100%;
  padding: 12px 44px 12px 16px;
  border-radius: 10px;
  border: 1.5px solid var(--border2);
  background: var(--bg3);
  color: var(--text);
  font-size: 14px;
  font-family: inherit;
  transition: all .2s;
  outline: none;
}
.search-input:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(108,99,255,.15); }
.search-input::placeholder { color: var(--muted); }
.search-icon {
  position: absolute; right: 14px; top: 50%; transform: translateY(-50%);
  color: var(--muted); font-size: 14px; pointer-events: none;
}
.search-spinner {
  position: absolute; right: 14px; top: 50%; transform: translateY(-50%);
  display: none;
}
.search-spinner::after {
  content: '';
  display: block; width: 16px; height: 16px;
  border: 2px solid var(--border2); border-top-color: var(--accent);
  border-radius: 50%; animation: spin .6s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }

.dropdown {
  position: absolute; top: calc(100% + 6px); left: 0; right: 0;
  background: var(--bg3); border: 1px solid var(--border2);
  border-radius: 10px; box-shadow: 0 8px 32px rgba(0,0,0,.5);
  z-index: 200; max-height: 280px; overflow-y: auto;
  display: none;
}
.dropdown.open { display: block; }
.dd-item {
  padding: 11px 16px; cursor: pointer;
  border-bottom: 1px solid var(--border);
  transition: background .15s;
  display: flex; align-items: center; gap: 12px;
}
.dd-item:last-child { border-bottom: none; }
.dd-item:hover { background: rgba(108,99,255,.12); }
.dd-nik { font-size: 11px; color: var(--accent2); font-weight: 600; font-family: monospace; }
.dd-nama { font-size: 13.5px; font-weight: 600; }
.dd-info { font-size: 11px; color: var(--muted); }
.dd-avatar {
  width: 36px; height: 36px; border-radius: 9px; flex-shrink: 0;
  background: linear-gradient(135deg, var(--accent), #4f46e5);
  display: flex; align-items: center; justify-content: center;
  font-size: 13px; font-weight: 700; color: #fff;
}
.dd-empty { padding: 20px; text-align: center; color: var(--muted); font-size: 13px; }

/* ═══════════════════════════════════════════════
   EMPLOYEE INFO CARD
═══════════════════════════════════════════════ */
.emp-info {
  background: linear-gradient(135deg, rgba(108,99,255,.1), rgba(79,70,229,.05));
  border: 1px solid rgba(108,99,255,.25);
  border-radius: 10px;
  padding: 14px 16px;
  margin-bottom: 18px;
  display: none;
}
.emp-info.show { display: flex; align-items: center; gap: 14px; }
.emp-avatar-lg {
  width: 52px; height: 52px; border-radius: 14px; flex-shrink: 0;
  background: linear-gradient(135deg, var(--accent), #4f46e5);
  display: flex; align-items: center; justify-content: center;
  font-size: 20px; font-weight: 800; color: #fff;
  box-shadow: 0 4px 12px rgba(108,99,255,.4);
}
.emp-details .emp-name { font-size: 15px; font-weight: 700; }
.emp-details .emp-meta { font-size: 11.5px; color: var(--muted); margin-top: 3px; }
.emp-details .emp-nik  { font-size: 11px; color: var(--accent2); font-family: monospace; font-weight: 600; }
.btn-clear-emp {
  margin-left: auto; background: transparent; border: none; cursor: pointer;
  color: var(--muted); font-size: 18px; padding: 4px;
  transition: color .2s;
}
.btn-clear-emp:hover { color: var(--red); }

/* ═══════════════════════════════════════════════
   FORM
═══════════════════════════════════════════════ */
.form-section { margin-bottom: 22px; }
.form-section-title {
  font-size: 11px; font-weight: 700; text-transform: uppercase;
  letter-spacing: 1px; color: var(--accent2);
  margin-bottom: 12px; padding-bottom: 8px;
  border-bottom: 1px solid var(--border);
  display: flex; align-items: center; gap: 7px;
}
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.form-row.single { grid-template-columns: 1fr; }
.form-group { display: flex; flex-direction: column; gap: 6px; }
.form-label {
  font-size: 11.5px; font-weight: 600; color: var(--muted);
  display: flex; align-items: center; gap: 5px;
}
.form-label .req { color: var(--red); }
.form-control {
  padding: 10px 14px;
  border-radius: 9px;
  border: 1.5px solid var(--border2);
  background: var(--bg3);
  color: var(--text);
  font-size: 13.5px;
  font-family: inherit;
  transition: all .2s;
  outline: none;
  width: 100%;
}
.form-control:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(108,99,255,.12); }
.form-control::placeholder { color: var(--muted); }
.form-control[readonly] { opacity: .7; cursor: default; }
select.form-control { cursor: pointer; }
.form-hint { font-size: 11px; color: var(--muted); margin-top: 2px; }

.form-control.gaji-input {
  font-family: 'Inter', monospace;
  font-variant-numeric: tabular-nums;
}

/* PHK type cards */
.phk-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 8px;
  margin-top: 4px;
}
.phk-option {
  padding: 10px 12px;
  border-radius: 9px;
  border: 1.5px solid var(--border2);
  background: var(--bg3);
  cursor: pointer;
  transition: all .2s;
  position: relative;
}
.phk-option input[type=radio] { position: absolute; opacity: 0; width: 0; height: 0; }
.phk-option.selected { border-color: var(--accent); background: rgba(108,99,255,.1); }
.phk-option .phk-name { font-size: 12px; font-weight: 600; }
.phk-option .phk-ref  { font-size: 10px; color: var(--muted); margin-top: 2px; }
.phk-option .phk-mult { font-size: 11px; color: var(--green); font-weight: 700; margin-top: 4px; }
.phk-option:hover { border-color: var(--border2); background: rgba(255,255,255,.04); }
.phk-option.selected:hover { border-color: var(--accent); }

/* ═══════════════════════════════════════════════
   MASA KERJA DISPLAY
═══════════════════════════════════════════════ */
.masa-kerja-display {
  background: var(--bg3);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 12px 16px;
  margin-top: 8px;
  display: none;
}
.masa-kerja-display.show { display: flex; align-items: center; gap: 12px; }
.mk-num { font-size: 26px; font-weight: 800; color: var(--accent2); line-height: 1; }
.mk-label { font-size: 11px; color: var(--muted); }
.mk-detail { font-size: 12px; color: var(--text); margin-top: 2px; }
.mk-sep { width: 1px; height: 40px; background: var(--border); margin: 0 4px; }

/* ═══════════════════════════════════════════════
   RIGHT COLUMN — HASIL
═══════════════════════════════════════════════ */
.result-panel { grid-column: 2; }
@media (max-width: 900px) { .result-panel { grid-column: 1; } }

.empty-state {
  text-align: center; padding: 56px 24px;
  color: var(--muted);
}
.empty-state i { font-size: 48px; opacity: .25; display: block; margin-bottom: 16px; }
.empty-state p { font-size: 13px; }

/* Summary boxes */
.summary-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
  margin-bottom: 20px;
}
.summary-box {
  background: var(--bg3);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 14px 16px;
}
.summary-box .sb-label { font-size: 10.5px; color: var(--muted); font-weight: 600; text-transform: uppercase; letter-spacing: .5px; }
.summary-box .sb-val   { font-size: 18px; font-weight: 800; margin-top: 4px; }
.summary-box .sb-sub   { font-size: 11px; color: var(--muted); margin-top: 2px; }

/* Komponen tabel */
.komponen-table { width: 100%; border-collapse: collapse; font-size: 13px; }
.komponen-table th {
  padding: 9px 12px; text-align: left;
  font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px;
  color: var(--muted); border-bottom: 1px solid var(--border);
}
.komponen-table td {
  padding: 11px 12px; border-bottom: 1px solid var(--border);
  vertical-align: middle;
}
.komponen-table tr:last-child td { border-bottom: none; }
.komponen-table tr.total-row td {
  background: rgba(108,99,255,.07);
  border-top: 2px solid var(--accent);
  font-weight: 700; font-size: 14px;
}
.komponen-table .amt { font-family: monospace; text-align: right; }
.komponen-table .komponen-name { font-weight: 600; }
.komponen-table .komponen-sub { font-size: 11px; color: var(--muted); font-weight: 400; }
.komponen-table .mult-badge {
  display: inline-block;
  padding: 2px 8px; border-radius: 4px;
  font-size: 10.5px; font-weight: 700;
  background: rgba(108,99,255,.15); color: var(--accent2);
}

/* Total besar */
.total-highlight {
  background: linear-gradient(135deg, rgba(108,99,255,.15), rgba(79,70,229,.08));
  border: 1.5px solid rgba(108,99,255,.3);
  border-radius: 12px;
  padding: 20px;
  margin-top: 18px;
  text-align: center;
}
.total-highlight .th-label { font-size: 11px; color: var(--muted); font-weight: 600; text-transform: uppercase; letter-spacing: .8px; }
.total-highlight .th-amount {
  font-size: 32px; font-weight: 900; color: #fff;
  margin: 8px 0 4px;
  font-variant-numeric: tabular-nums;
  letter-spacing: -1px;
}
.total-highlight .th-terbilang { font-size: 12px; color: var(--accent2); font-style: italic; }

/* Legal note */
.legal-note {
  background: rgba(245,158,11,.07);
  border: 1px solid rgba(245,158,11,.2);
  border-radius: 9px;
  padding: 12px 14px;
  font-size: 11.5px;
  color: var(--muted);
  margin-top: 16px;
  display: flex;
  gap: 10px;
}
.legal-note i { color: var(--yellow); flex-shrink: 0; margin-top: 2px; }

/* Pasal referensi */
.pasal-ref {
  display: flex; align-items: center; gap: 6px;
  padding: 10px 14px;
  background: var(--bg3);
  border: 1px solid var(--border);
  border-radius: 8px;
  font-size: 12px;
  color: var(--muted);
  margin-top: 14px;
}
.pasal-ref strong { color: var(--text); }

/* Breakdown detail */
.breakdown-section {
  margin-top: 20px;
  border-top: 1px solid var(--border);
  padding-top: 18px;
}
.breakdown-title { font-size: 12px; font-weight: 700; color: var(--muted); margin-bottom: 12px; text-transform: uppercase; letter-spacing: .5px; }
.breakdown-row {
  display: flex; justify-content: space-between; align-items: center;
  padding: 7px 0; border-bottom: 1px dashed rgba(255,255,255,.05);
  font-size: 12.5px;
}
.breakdown-row:last-child { border-bottom: none; }
.breakdown-row .br-label { color: var(--muted); }
.breakdown-row .br-val   { font-family: monospace; font-weight: 600; }

/* Print button area */
.action-row {
  display: flex; gap: 10px; margin-top: 18px;
}
.action-row .btn { flex: 1; justify-content: center; }

/* ═══════════════════════════════════════════════
   TABEL ACUAN UU
═══════════════════════════════════════════════ */
.ref-panel {
  grid-column: 1 / -1;
  margin-top: 4px;
}
.tabs {
  display: flex; gap: 4px; margin-bottom: 16px;
  border-bottom: 1px solid var(--border);
  padding-bottom: 1px;
}
.tab-btn {
  padding: 8px 16px; border-radius: 8px 8px 0 0;
  font-size: 12.5px; font-weight: 600;
  background: transparent; border: none; cursor: pointer;
  color: var(--muted); transition: all .2s;
  border-bottom: 2px solid transparent;
  margin-bottom: -1px;
}
.tab-btn.active { color: var(--accent2); border-bottom-color: var(--accent); background: rgba(108,99,255,.06); }
.tab-content { display: none; }
.tab-content.active { display: block; }

.ref-table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
.ref-table th {
  padding: 9px 12px; text-align: left;
  font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px;
  color: var(--muted); background: var(--bg3);
  border-bottom: 1px solid var(--border);
}
.ref-table td { padding: 9px 12px; border-bottom: 1px solid rgba(255,255,255,.04); }
.ref-table tr:hover td { background: rgba(255,255,255,.02); }
.ref-table .highlight-row td { background: rgba(108,99,255,.07); color: var(--accent2); font-weight: 600; }
.chip {
  display: inline-block; padding: 2px 9px; border-radius: 5px;
  font-size: 10.5px; font-weight: 700;
}
.chip.green { background: rgba(34,197,94,.12); color: var(--green); }
.chip.red   { background: rgba(239,68,68,.12);  color: var(--red); }
.chip.yellow{ background: rgba(245,158,11,.12); color: var(--yellow); }
.chip.blue  { background: rgba(59,130,246,.12); color: var(--blue); }
.chip.purple{ background: rgba(108,99,255,.15); color: var(--accent2); }

/* ═══════════════════════════════════════════════
   PRINT
═══════════════════════════════════════════════ */
@media print {
  body { background: #fff !important; color: #000 !important; }
  .topbar, .hero, .form-col, .ref-panel, .action-row, .no-print { display: none !important; }
  .page-wrap { display: block !important; padding: 0 !important; }
  .result-panel { grid-column: 1 !important; }
  .card { border: 1px solid #ccc !important; box-shadow: none !important; background: #fff !important; }
  .card-header { background: #f5f5f5 !important; }
  .card-header h3, .card-header p, .card-body { color: #000 !important; }
  .komponen-table th, .komponen-table td { color: #000 !important; border-color: #ddd !important; }
  .total-highlight { background: #f0eeff !important; border-color: #9990ff !important; }
  .total-highlight .th-amount { color: #4f46e5 !important; }
  .summary-box { background: #f9f9f9 !important; border-color: #ddd !important; }
  .summary-box .sb-val { color: #000 !important; }
  .legal-note { background: #fffbeb !important; border-color: #fcd34d !important; color: #555 !important; }
  .pasal-ref { background: #f9f9f9 !important; color: #555 !important; }
  .breakdown-row .br-label, .breakdown-row .br-val { color: #333 !important; }
  .print-header { display: block !important; }
  /* Tabel pelanggaran saat print */
  [style*="border-top:1px solid var(--border)"] { border-top: 1px solid #ddd !important; }
  table td, table th { color: #000 !important; border-color: #eee !important; }
  span[style*="background:rgba"] { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
}
.print-header {
  display: none;
  text-align: center; margin-bottom: 20px; padding-bottom: 14px;
  border-bottom: 2px solid #4f46e5;
}
.print-header h2 { font-size: 18px; font-weight: 800; }
.print-header p  { font-size: 12px; color: #666; }

/* ═══════════════════════════════════════════════
   MISC
═══════════════════════════════════════════════ */
.text-green  { color: var(--green); }
.text-red    { color: var(--red); }
.text-yellow { color: var(--yellow); }
.text-muted  { color: var(--muted); }
.text-accent { color: var(--accent2); }
</style>
</head>
<body>

<!-- TOP BAR -->
<?php
$PAGE_SUBTITLE = 'Kalkulator Pesangon · PP No. 35 / 2021';
require __DIR__ . '/navbar.php';
?>

<!-- HERO -->
<div class="hero">
  <div class="hero-icon">⚖️</div>
  <h2>Kalkulator Pesangon Karyawan</h2>
  <p>Perhitungan otomatis berdasarkan regulasi terbaru yang berlaku di Indonesia</p>
  <div class="hero-badges">
    <span class="badge-law"><i class="fa-solid fa-gavel"></i> UU No. 11 Tahun 2020 (Cipta Kerja)</span>
    <span class="badge-law"><i class="fa-solid fa-file-contract"></i> PP No. 35 Tahun 2021</span>
    <span class="badge-law"><i class="fa-solid fa-shield-halved"></i> Akses Supervisor</span>
  </div>
</div>

<!-- MAIN CONTENT -->
<div class="page-wrap">

  <!-- ══ KOLOM KIRI: FORM INPUT ══ -->
  <div class="form-col">

    <!-- SEARCH KARYAWAN -->
    <div class="card" style="margin-bottom: 22px; overflow: visible;">
      <div class="card-header">
        <div class="ch-icon" style="background:rgba(108,99,255,.15)"><i class="fa-solid fa-magnifying-glass" style="color:var(--accent2)"></i></div>
        <div>
          <h3>Cari Karyawan</h3>
          <p>Ketik NIK atau nama untuk mengisi data otomatis</p>
        </div>
      </div>
      <div class="card-body">
        <!-- Employee info -->
        <div class="emp-info" id="empInfo">
          <div class="emp-avatar-lg" id="empAvatar"></div>
          <div class="emp-details">
            <div class="emp-nik" id="empNik"></div>
            <div class="emp-name" id="empNama"></div>
            <div class="emp-meta" id="empMeta"></div>
          </div>
          <button class="btn-clear-emp" id="btnClearEmp" title="Hapus pilihan"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="search-wrap">
          <input type="text" class="search-input" id="searchInput"
                 placeholder="Ketik NIK atau nama karyawan..." autocomplete="off">
          <i class="fa-solid fa-search search-icon" id="searchIcon"></i>
          <div class="search-spinner" id="searchSpinner"></div>
          <div class="dropdown" id="searchDropdown"></div>
        </div>
      </div>
    </div>

    <!-- FORM PERHITUNGAN -->
    <div class="card">
      <div class="card-header">
        <div class="ch-icon" style="background:rgba(34,197,94,.12)"><i class="fa-solid fa-calculator" style="color:var(--green)"></i></div>
        <div>
          <h3>Data Perhitungan</h3>
          <p>Lengkapi data untuk kalkulasi pesangon</p>
        </div>
      </div>
      <div class="card-body">

        <!-- Identitas -->
        <div class="form-section">
          <div class="form-section-title">
            <i class="fa-solid fa-id-card"></i> Identitas Karyawan
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">NIK <span class="req">*</span></label>
              <input type="text" class="form-control" id="fNik" placeholder="Nomor Induk Karyawan" readonly>
            </div>
            <div class="form-group">
              <label class="form-label">Nama Lengkap <span class="req">*</span></label>
              <input type="text" class="form-control" id="fNama" placeholder="Nama karyawan">
            </div>
          </div>
          <div class="form-row" style="margin-top:12px">
            <div class="form-group">
              <label class="form-label">Jabatan</label>
              <input type="text" class="form-control" id="fJabatan" placeholder="Jabatan" readonly>
            </div>
            <div class="form-group">
              <label class="form-label">Departemen</label>
              <input type="text" class="form-control" id="fDept" placeholder="Departemen" readonly>
            </div>
          </div>
        </div>

        <!-- Data Kerja -->
        <div class="form-section">
          <div class="form-section-title">
            <i class="fa-solid fa-calendar-days"></i> Data Masa Kerja
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Tanggal Mulai Kerja <span class="req">*</span></label>
              <input type="date" class="form-control" id="fTglMasuk">
            </div>
            <div class="form-group">
              <label class="form-label">Tanggal PHK / Berakhir <span class="req">*</span></label>
              <input type="date" class="form-control" id="fTglPhk" value="<?= date('Y-m-d') ?>">
            </div>
          </div>
          <div class="masa-kerja-display" id="masaKerjaDisplay">
            <div>
              <div class="mk-num" id="mkTahun">0</div>
              <div class="mk-label">tahun</div>
            </div>
            <div class="mk-sep"></div>
            <div>
              <div class="mk-num" id="mkBulan">0</div>
              <div class="mk-label">bulan</div>
            </div>
            <div class="mk-sep"></div>
            <div>
              <div class="mk-num" id="mkHari">0</div>
              <div class="mk-label">hari</div>
            </div>
            <div style="margin-left:12px">
              <div class="mk-detail" id="mkDetail">-</div>
              <div class="mk-label" id="mkBulanLabel"></div>
            </div>
          </div>
        </div>

        <!-- Gaji -->
        <div class="form-section">
          <div class="form-section-title">
            <i class="fa-solid fa-money-bill-wave"></i> Komponen Upah
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Gaji Pokok <span class="req">*</span></label>
              <input type="text" class="form-control gaji-input" id="fGajiPokok" placeholder="Rp 0" inputmode="numeric">
              <span class="form-hint" id="gajiPokokFmt"></span>
            </div>
            <div class="form-group">
              <label class="form-label">Tunjangan Tetap</label>
              <input type="text" class="form-control gaji-input" id="fTunjanganTetap" placeholder="Rp 0" inputmode="numeric">
              <span class="form-hint" id="tunjanganFmt"></span>
            </div>
          </div>
          <div class="form-row" style="margin-top:12px">
            <div class="form-group">
              <label class="form-label">Sisa Cuti Belum Diambil (hari)</label>
              <input type="number" class="form-control" id="fSisaCuti" placeholder="0" min="0" max="365" value="0">
            </div>
            <div class="form-group">
              <label class="form-label">Uang Pisah (manual)</label>
              <input type="text" class="form-control gaji-input" id="fUangPisah" placeholder="Rp 0 (sesuai PKB)" inputmode="numeric">
              <span class="form-hint" id="uangPisahFmt"></span>
            </div>
          </div>
          <div class="breakdown-row" style="margin-top:10px;background:var(--bg3);padding:10px 12px;border-radius:8px;border:1px solid var(--border)">
            <span class="br-label"><i class="fa-solid fa-equals" style="margin-right:6px;color:var(--accent2)"></i> Upah Sebulan (dasar hitung)</span>
            <span class="br-val text-accent" id="upahSebulanDisplay">Rp 0</span>
          </div>
        </div>

        <!-- Alasan PHK -->
        <div class="form-section">
          <div class="form-section-title">
            <i class="fa-solid fa-file-signature"></i> Alasan PHK / Pemutusan
          </div>
          <div class="phk-grid" id="phkGrid">
            <!-- Diisi JS -->
          </div>
          <div id="phkDesc" style="margin-top:12px;padding:10px 14px;background:var(--bg3);border:1px solid var(--border);border-radius:8px;font-size:12px;color:var(--muted);display:none;"></div>
        </div>

        <!-- Tombol hitung -->
        <button class="btn primary" id="btnHitung" onclick="hitung()" style="width:100%;justify-content:center;padding:13px;font-size:14px;margin-top:4px">
          <i class="fa-solid fa-calculator"></i> Hitung Pesangon
        </button>

      </div>
    </div>
  </div>

  <!-- ══ KOLOM KANAN: HASIL ══ -->
  <div class="result-panel">
    <div class="card" id="hasilCard">
      <div class="card-header">
        <div class="ch-icon" style="background:rgba(34,197,94,.12)"><i class="fa-solid fa-receipt" style="color:var(--green)"></i></div>
        <div>
          <h3>Hasil Perhitungan</h3>
          <p>PP No. 35 Tahun 2021 — UU Cipta Kerja</p>
        </div>
        <button class="btn no-print" id="btnPrint" onclick="window.print()" style="margin-left:auto;display:none">
          <i class="fa-solid fa-print"></i> Print
        </button>
      </div>
      <div class="card-body" id="hasilBody">
        <div class="empty-state">
          <i class="fa-solid fa-scale-balanced"></i>
          <p>Lengkapi form di sebelah kiri<br>lalu klik <strong>Hitung Pesangon</strong></p>
        </div>
      </div>
    </div>

    <!-- TABEL REFERENSI UU -->
    <div class="card ref-panel" style="margin-top:22px">
      <div class="card-header">
        <div class="ch-icon" style="background:rgba(245,158,11,.1)"><i class="fa-solid fa-book-open" style="color:var(--yellow)"></i></div>
        <div>
          <h3>Referensi Tabel UU</h3>
          <p>PP No. 35 Tahun 2021 — Pasal 40-57</p>
        </div>
      </div>
      <div class="card-body">
        <div class="tabs">
          <button class="tab-btn active" onclick="switchTab('up')">Uang Pesangon (UP)</button>
          <button class="tab-btn" onclick="switchTab('upmk')">UPMK</button>
          <button class="tab-btn" onclick="switchTab('alasan')">Alasan PHK &amp; Multiplier</button>
          <button class="tab-btn" onclick="switchTab('uph')">Uang Penggantian Hak</button>
        </div>

        <!-- UP TABLE -->
        <div class="tab-content active" id="tab-up">
          <table class="ref-table">
            <thead><tr><th>Masa Kerja</th><th>UP (bulan upah)</th><th>Pasal</th></tr></thead>
            <tbody>
              <tr><td>Kurang dari 1 tahun</td><td><span class="chip purple">1 bulan</span></td><td>Ps. 40 (2) a</td></tr>
              <tr><td>1 tahun – kurang dari 2 tahun</td><td><span class="chip purple">2 bulan</span></td><td>Ps. 40 (2) b</td></tr>
              <tr><td>2 tahun – kurang dari 3 tahun</td><td><span class="chip purple">3 bulan</span></td><td>Ps. 40 (2) c</td></tr>
              <tr><td>3 tahun – kurang dari 4 tahun</td><td><span class="chip purple">4 bulan</span></td><td>Ps. 40 (2) d</td></tr>
              <tr><td>4 tahun – kurang dari 5 tahun</td><td><span class="chip purple">5 bulan</span></td><td>Ps. 40 (2) e</td></tr>
              <tr><td>5 tahun – kurang dari 6 tahun</td><td><span class="chip purple">6 bulan</span></td><td>Ps. 40 (2) f</td></tr>
              <tr><td>6 tahun – kurang dari 7 tahun</td><td><span class="chip purple">7 bulan</span></td><td>Ps. 40 (2) g</td></tr>
              <tr><td>7 tahun – kurang dari 8 tahun</td><td><span class="chip purple">8 bulan</span></td><td>Ps. 40 (2) h</td></tr>
              <tr class="highlight-row"><td>8 tahun atau lebih</td><td><span class="chip green">9 bulan (maks)</span></td><td>Ps. 40 (2) i</td></tr>
            </tbody>
          </table>
        </div>

        <!-- UPMK TABLE -->
        <div class="tab-content" id="tab-upmk">
          <table class="ref-table">
            <thead><tr><th>Masa Kerja</th><th>UPMK (bulan upah)</th><th>Pasal</th></tr></thead>
            <tbody>
              <tr><td>Kurang dari 3 tahun</td><td><span class="chip red">0 (tidak ada)</span></td><td>—</td></tr>
              <tr><td>3 tahun – kurang dari 6 tahun</td><td><span class="chip purple">2 bulan</span></td><td>Ps. 40 (3) a</td></tr>
              <tr><td>6 tahun – kurang dari 9 tahun</td><td><span class="chip purple">3 bulan</span></td><td>Ps. 40 (3) b</td></tr>
              <tr><td>9 tahun – kurang dari 12 tahun</td><td><span class="chip purple">4 bulan</span></td><td>Ps. 40 (3) c</td></tr>
              <tr><td>12 tahun – kurang dari 15 tahun</td><td><span class="chip purple">5 bulan</span></td><td>Ps. 40 (3) d</td></tr>
              <tr><td>15 tahun – kurang dari 18 tahun</td><td><span class="chip purple">6 bulan</span></td><td>Ps. 40 (3) e</td></tr>
              <tr><td>18 tahun – kurang dari 21 tahun</td><td><span class="chip purple">7 bulan</span></td><td>Ps. 40 (3) f</td></tr>
              <tr><td>21 tahun – kurang dari 24 tahun</td><td><span class="chip purple">8 bulan</span></td><td>Ps. 40 (3) g</td></tr>
              <tr class="highlight-row"><td>24 tahun atau lebih</td><td><span class="chip green">10 bulan (maks)</span></td><td>Ps. 40 (3) h</td></tr>
            </tbody>
          </table>
        </div>

        <!-- ALASAN PHK TABLE -->
        <div class="tab-content" id="tab-alasan">
          <table class="ref-table">
            <thead><tr><th>Alasan PHK</th><th>UP</th><th>UPMK</th><th>UPH</th><th>Uang Pisah</th><th>Dasar</th></tr></thead>
            <tbody>
              <tr><td>Efisiensi (tidak pailit)</td><td><span class="chip green">1×</span></td><td><span class="chip green">1×</span></td><td><span class="chip blue">✓</span></td><td>—</td><td>Ps. 46</td></tr>
              <tr><td>Efisiensi karena pailit</td><td><span class="chip yellow">0.5×</span></td><td><span class="chip green">1×</span></td><td><span class="chip blue">✓</span></td><td>—</td><td>Ps. 41</td></tr>
              <tr><td>Perusahaan pailit</td><td><span class="chip yellow">0.5×</span></td><td><span class="chip green">1×</span></td><td><span class="chip blue">✓</span></td><td>—</td><td>Ps. 41</td></tr>
              <tr><td>Perusahaan tutup rugi ≥ 2 tahun</td><td><span class="chip yellow">0.5×</span></td><td><span class="chip green">1×</span></td><td><span class="chip blue">✓</span></td><td>—</td><td>Ps. 42</td></tr>
              <tr><td>Perusahaan tutup bukan rugi</td><td><span class="chip green">1×</span></td><td><span class="chip green">1×</span></td><td><span class="chip blue">✓</span></td><td>—</td><td>Ps. 43</td></tr>
              <tr><td>Force majeure (perusahaan tutup)</td><td><span class="chip yellow">0.5×</span></td><td><span class="chip green">1×</span></td><td><span class="chip blue">✓</span></td><td>—</td><td>Ps. 44</td></tr>
              <tr><td>Force majeure (tidak tutup)</td><td><span class="chip yellow">0.75×</span></td><td><span class="chip green">1×</span></td><td><span class="chip blue">✓</span></td><td>—</td><td>Ps. 44</td></tr>
              <tr><td>Perubahan status / penggabungan</td><td><span class="chip green">1×</span></td><td><span class="chip green">1×</span></td><td><span class="chip blue">✓</span></td><td>—</td><td>Ps. 45</td></tr>
              <tr><td>Sakit berkepanjangan &gt; 12 bulan</td><td><span class="chip green">2×</span></td><td><span class="chip green">1×</span></td><td><span class="chip blue">✓</span></td><td>—</td><td>Ps. 47</td></tr>
              <tr><td>Meninggal dunia</td><td><span class="chip green">2×</span></td><td><span class="chip green">1×</span></td><td><span class="chip blue">✓</span></td><td>—</td><td>Ps. 48</td></tr>
              <tr><td>Pensiun (tanpa dana pensiun)</td><td><span class="chip green">1.75×</span></td><td><span class="chip green">1×</span></td><td><span class="chip blue">✓</span></td><td>—</td><td>Ps. 49</td></tr>
              <tr><td>Ditahan &gt; 6 bulan / dipidana</td><td><span class="chip red">0</span></td><td><span class="chip green">1×</span></td><td><span class="chip blue">✓</span></td><td>—</td><td>Ps. 57</td></tr>
              <tr><td>Mangkir (5 hari + 2× surat)</td><td><span class="chip red">0</span></td><td><span class="chip red">0</span></td><td><span class="chip blue">✓</span></td><td><span class="chip yellow">✓</span></td><td>Ps. 51</td></tr>
              <tr><td>Pengunduran diri (resign)</td><td><span class="chip red">0</span></td><td><span class="chip red">0</span></td><td><span class="chip blue">✓</span></td><td><span class="chip yellow">✓</span></td><td>Ps. 50</td></tr>
              <tr><td>Pelanggaran berat</td><td><span class="chip red">0</span></td><td><span class="chip red">0</span></td><td><span class="chip blue">✓</span></td><td><span class="chip yellow">✓</span></td><td>Ps. 52</td></tr>
            </tbody>
          </table>
        </div>

        <!-- UPH TABLE -->
        <div class="tab-content" id="tab-uph">
          <table class="ref-table">
            <thead><tr><th>Komponen UPH</th><th>Besaran</th><th>Keterangan</th></tr></thead>
            <tbody>
              <tr><td>Cuti tahunan belum diambil / gugur</td><td>1/25 × upah/hari × sisa hari cuti</td><td>Pasal 40 (4) a</td></tr>
              <tr><td>Biaya ongkos pulang ke tempat asal</td><td>Sesuai perjanjian kerja / PKB</td><td>Pasal 40 (4) b</td></tr>
              <tr class="highlight-row"><td>Penggantian perumahan &amp; perawatan/pengobatan</td><td>15% dari (UP + UPMK)</td><td>Pasal 40 (4) c</td></tr>
              <tr><td>Hal-hal lain dalam perjanjian kerja</td><td>Sesuai PKB / PP Perusahaan</td><td>Pasal 40 (4) d</td></tr>
            </tbody>
          </table>
          <div class="legal-note" style="margin-top:14px">
            <i class="fa-solid fa-circle-info"></i>
            <span>Biaya perumahan dan perawatan 15% hanya berlaku jika ada komponen UP dan/atau UPMK (multiplier &gt; 0). Tidak berlaku untuk resign, mangkir, dan pelanggaran berat.</span>
          </div>
        </div>

      </div>
    </div>

  </div>
</div><!-- end .page-wrap -->

<script>
/* ═══════════════════════════════════════════════
   KONFIGURASI ALASAN PHK
═══════════════════════════════════════════════ */
const PHK_OPTIONS = [
  {
    id: 'EFISIENSI',
    nama: 'Efisiensi',
    ref: 'Pasal 46',
    multUp: 1, multUpmk: 1, uph: true, pisah: false,
    desc: 'PHK karena efisiensi perusahaan yang masih beroperasi (tidak pailit). Karyawan berhak atas 1× UP + 1× UPMK + UPH.'
  },
  {
    id: 'EFISIENSI_PAILIT',
    nama: 'Efisiensi (Pailit)',
    ref: 'Pasal 41',
    multUp: 0.5, multUpmk: 1, uph: true, pisah: false,
    desc: 'PHK karena efisiensi akibat perusahaan mengalami kerugian dan dinyatakan pailit. UP dihitung 0.5×.'
  },
  {
    id: 'PAILIT',
    nama: 'Perusahaan Pailit',
    ref: 'Pasal 41',
    multUp: 0.5, multUpmk: 1, uph: true, pisah: false,
    desc: 'Perusahaan dinyatakan pailit oleh pengadilan. Karyawan mendapat 0.5× UP + 1× UPMK + UPH.'
  },
  {
    id: 'TUTUP_RUGI',
    nama: 'Tutup (Rugi ≥ 2 thn)',
    ref: 'Pasal 42',
    multUp: 0.5, multUpmk: 1, uph: true, pisah: false,
    desc: 'Perusahaan tutup karena mengalami kerugian secara terus-menerus selama 2 tahun berturut-turut, dibuktikan laporan keuangan audit.'
  },
  {
    id: 'TUTUP_BUKAN_RUGI',
    nama: 'Tutup (Bukan Rugi)',
    ref: 'Pasal 43',
    multUp: 1, multUpmk: 1, uph: true, pisah: false,
    desc: 'Perusahaan menutup operasi bukan karena kerugian. Karyawan mendapat 1× UP + 1× UPMK + UPH.'
  },
  {
    id: 'FORCE_MAJEURE_TUTUP',
    nama: 'Force Majeure (Tutup)',
    ref: 'Pasal 44',
    multUp: 0.5, multUpmk: 1, uph: true, pisah: false,
    desc: 'PHK akibat bencana alam, peristiwa di luar kendali, yang mengakibatkan perusahaan tutup permanen.'
  },
  {
    id: 'FORCE_MAJEURE_LANJUT',
    nama: 'Force Majeure (Lanjut)',
    ref: 'Pasal 44',
    multUp: 0.75, multUpmk: 1, uph: true, pisah: false,
    desc: 'PHK akibat bencana/force majeure namun perusahaan masih dapat melanjutkan operasi. UP dihitung 0.75×.'
  },
  {
    id: 'PERUBAHAN_STATUS',
    nama: 'Perubahan Status/M&A',
    ref: 'Pasal 45',
    multUp: 1, multUpmk: 1, uph: true, pisah: false,
    desc: 'PHK akibat perubahan status, penggabungan (merger), peleburan, atau pengambilalihan perusahaan, dan karyawan tidak bersedia melanjutkan.'
  },
  {
    id: 'SAKIT',
    nama: 'Sakit Berkepanjangan',
    ref: 'Pasal 47',
    multUp: 2, multUpmk: 1, uph: true, pisah: false,
    desc: 'Karyawan sakit terus-menerus lebih dari 12 bulan sehingga tidak dapat bekerja. Mendapat 2× UP + 1× UPMK + UPH.'
  },
  {
    id: 'MENINGGAL',
    nama: 'Meninggal Dunia',
    ref: 'Pasal 48',
    multUp: 2, multUpmk: 1, uph: true, pisah: false,
    desc: 'Karyawan meninggal dunia. Hak diberikan kepada ahli waris: 2× UP + 1× UPMK + UPH.'
  },
  {
    id: 'PENSIUN',
    nama: 'Pensiun (Tanpa Dana)',
    ref: 'Pasal 49',
    multUp: 1.75, multUpmk: 1, uph: true, pisah: false,
    desc: 'Karyawan memasuki usia pensiun dan tidak ada program dana pensiun dari perusahaan. Mendapat 1.75× UP + 1× UPMK + UPH.'
  },
  {
    id: 'PENSIUN_DANA',
    nama: 'Pensiun (Ada Dana)',
    ref: 'Pasal 49',
    multUp: 0, multUpmk: 1, uph: true, pisah: false,
    desc: 'Karyawan pensiun dan perusahaan telah membayar iuran dana pensiun ≥ nilai pesangon. UPMK + UPH tetap diberikan.'
  },
  {
    id: 'DITAHAN',
    nama: 'Ditahan / Dipidana',
    ref: 'Pasal 57',
    multUp: 0, multUpmk: 1, uph: true, pisah: false,
    desc: 'Karyawan ditahan lebih dari 6 bulan atau terbukti bersalah secara hukum. Tidak mendapat UP, tetapi mendapat UPMK + UPH.'
  },
  {
    id: 'MANGKIR',
    nama: 'Mangkir',
    ref: 'Pasal 51',
    multUp: 0, multUpmk: 0, uph: true, pisah: true,
    desc: 'Karyawan tidak masuk kerja 5 hari berturut-turut tanpa keterangan setelah 2× surat panggilan tertulis. Hanya UPH + Uang Pisah.'
  },
  {
    id: 'RESIGN',
    nama: 'Pengunduran Diri',
    ref: 'Pasal 50',
    multUp: 0, multUpmk: 0, uph: true, pisah: true,
    desc: 'Karyawan mengundurkan diri atas kemauan sendiri. Tidak mendapat UP/UPMK. Berhak atas UPH + Uang Pisah (sesuai PKB).'
  },
  {
    id: 'PELANGGARAN_BERAT',
    nama: 'Pelanggaran Berat',
    ref: 'Pasal 52',
    multUp: 0, multUpmk: 0, uph: true, pisah: true,
    desc: 'PHK karena melakukan kesalahan/pelanggaran berat. Tidak mendapat UP/UPMK. Berhak atas UPH + Uang Pisah (sesuai PKB).'
  },
];

/* ═══════════════════════════════════════════════
   RENDER PHK OPTIONS
═══════════════════════════════════════════════ */
let selectedPhk = null;

function renderPhkOptions() {
  const grid = document.getElementById('phkGrid');
  grid.innerHTML = PHK_OPTIONS.map(opt => `
    <label class="phk-option" id="phk-${opt.id}" onclick="selectPhk('${opt.id}')">
      <input type="radio" name="phk" value="${opt.id}">
      <div class="phk-name">${opt.nama}</div>
      <div class="phk-ref">${opt.ref}</div>
      <div class="phk-mult">
        UP: ${opt.multUp}× &nbsp;|&nbsp; UPMK: ${opt.multUpmk}×
        ${opt.pisah ? '&nbsp;|&nbsp; <span style="color:var(--yellow)">Pisah</span>' : ''}
      </div>
    </label>
  `).join('');
}

function selectPhk(id) {
  document.querySelectorAll('.phk-option').forEach(el => el.classList.remove('selected'));
  document.getElementById('phk-' + id).classList.add('selected');
  selectedPhk = PHK_OPTIONS.find(o => o.id === id);
  const desc = document.getElementById('phkDesc');
  if (selectedPhk) {
    desc.textContent = selectedPhk.desc;
    desc.style.display = 'block';
  }
  updateLiveCalc();
}

/* ═══════════════════════════════════════════════
   SEARCH KARYAWAN
═══════════════════════════════════════════════ */
let searchTimer = null;
let selectedEmp = null;

document.getElementById('searchInput').addEventListener('input', function() {
  clearTimeout(searchTimer);
  const q = this.value.trim();
  if (q.length < 2) { closeDropdown(); return; }
  showSpinner(true);
  searchTimer = setTimeout(() => searchKaryawan(q), 350);
});

document.getElementById('searchInput').addEventListener('keydown', function(e) {
  if (e.key === 'Escape') closeDropdown();
});

document.addEventListener('click', function(e) {
  if (!e.target.closest('.search-wrap')) closeDropdown();
});

async function searchKaryawan(q) {
  try {
    const res = await fetch(`api.php?action=karyawan_search&q=${encodeURIComponent(q)}`);
    const data = await res.json();
    showSpinner(false);
    renderDropdown(data);
  } catch {
    showSpinner(false);
  }
}

function renderDropdown(items) {
  const dd = document.getElementById('searchDropdown');
  if (!items || items.length === 0) {
    dd.innerHTML = '<div class="dd-empty"><i class="fa-solid fa-user-slash" style="margin-right:6px"></i>Karyawan tidak ditemukan</div>';
  } else {
    dd.innerHTML = items.map(k => `
      <div class="dd-item" onclick="pilihKaryawan(${JSON.stringify(k).replace(/"/g, '&quot;')})">
        <div class="dd-avatar">${(k.nama||'?')[0]}</div>
        <div>
          <div class="dd-nik">${k.nik}</div>
          <div class="dd-nama">${k.nama || '-'}</div>
          <div class="dd-info">${k.jabatan || '-'} · ${k.departemen || '-'}${k.tmk ? ' · TMK: '+k.tmk.slice(0,10) : ''}</div>
        </div>
      </div>
    `).join('');
  }
  dd.classList.add('open');
}

function pilihKaryawan(k) {
  selectedEmp = k;
  document.getElementById('fNik').value     = k.nik          || '';
  document.getElementById('fNama').value    = k.nama         || '';
  document.getElementById('fJabatan').value = k.jabatan      || '';
  document.getElementById('fDept').value    = k.departemen   || '';
  if (k.tmk) {
    // tmk bisa berformat 'YYYY-MM-DD' atau 'YYYY-MM-DD HH:MM:SS'
    document.getElementById('fTglMasuk').value = k.tmk.slice(0, 10);
    updateMasaKerja();
  }

  const info = document.getElementById('empInfo');
  document.getElementById('empAvatar').textContent = (k.nama || '?')[0];
  document.getElementById('empNik').textContent    = 'NIK: ' + k.nik;
  document.getElementById('empNama').textContent   = k.nama || '-';
  document.getElementById('empMeta').textContent   = [k.jabatan, k.departemen, k.lokasi].filter(Boolean).join(' · ');
  info.classList.add('show');

  document.getElementById('searchInput').value = '';
  closeDropdown();
}

document.getElementById('btnClearEmp').addEventListener('click', function() {
  selectedEmp = null;
  ['fNik','fNama','fJabatan','fDept'].forEach(id => document.getElementById(id).value = '');
  document.getElementById('empInfo').classList.remove('show');
});

function closeDropdown() {
  document.getElementById('searchDropdown').classList.remove('open');
}
function showSpinner(show) {
  document.getElementById('searchSpinner').style.display = show ? 'block' : 'none';
  document.getElementById('searchIcon').style.display   = show ? 'none'  : 'block';
}

/* ═══════════════════════════════════════════════
   FORMAT ANGKA
═══════════════════════════════════════════════ */
function formatRp(n) {
  if (!n && n !== 0) return 'Rp 0';
  return 'Rp ' + Math.round(n).toLocaleString('id-ID');
}
function terbilang(n) {
  const satuan = ['','satu','dua','tiga','empat','lima','enam','tujuh','delapan','sembilan',
    'sepuluh','sebelas','dua belas','tiga belas','empat belas','lima belas','enam belas',
    'tujuh belas','delapan belas','sembilan belas'];
  function toWords(num) {
    if (num === 0) return '';
    if (num < 20) return satuan[num];
    if (num < 100) return satuan[Math.floor(num/10)*10 - (Math.floor(num/10)-2)*10 > 0
      ? Math.floor(num/10) : Math.floor(num/10)] + (num%10 ? ' '+satuan[num%10] : '');
    // simplified
    return '';
  }
  n = Math.round(n);
  if (n >= 1e12) return (n/1e12).toFixed(2).replace('.00','') + ' triliun rupiah';
  if (n >= 1e9)  return (n/1e9).toFixed(2).replace('.00','')  + ' miliar rupiah';
  if (n >= 1e6)  return (n/1e6).toFixed(2).replace('.00','')  + ' juta rupiah';
  if (n >= 1e3)  return (n/1e3).toFixed(2).replace('.00','')  + ' ribu rupiah';
  return n + ' rupiah';
}

function parseRp(s) {
  return parseInt((s || '').replace(/[^\d]/g, ''), 10) || 0;
}
function formatInput(el, fmtEl) {
  const v = parseRp(el.value);
  el.value = v ? v.toLocaleString('id-ID') : '';
  if (fmtEl) fmtEl.textContent = v ? formatRp(v) : '';
}

['fGajiPokok','fTunjanganTetap','fUangPisah'].forEach(id => {
  const el = document.getElementById(id);
  const fmtId = id === 'fGajiPokok' ? 'gajiPokokFmt'
              : id === 'fTunjanganTetap' ? 'tunjanganFmt'
              : 'uangPisahFmt';
  el.addEventListener('input', function() {
    formatInput(this, document.getElementById(fmtId));
    updateLiveCalc();
  });
});

/* ═══════════════════════════════════════════════
   MASA KERJA
═══════════════════════════════════════════════ */
function hitungMasaKerja(tglMasuk, tglPhk) {
  const d1 = new Date(tglMasuk), d2 = new Date(tglPhk);
  if (isNaN(d1) || isNaN(d2) || d2 < d1) return null;

  let y = d2.getFullYear() - d1.getFullYear();
  let m = d2.getMonth() - d1.getMonth();
  let d = d2.getDate() - d1.getDate();
  if (d < 0) { m--; const prev = new Date(d2.getFullYear(), d2.getMonth(), 0); d += prev.getDate(); }
  if (m < 0) { y--; m += 12; }

  const totalBulan = y * 12 + m + (d >= 15 ? 1 : 0); // pembulatan: ≥15 hari = 1 bulan
  const tahunBulat = totalBulan / 12;

  return { tahun: y, bulan: m, hari: d, totalBulan, tahunBulat };
}

function updateMasaKerja() {
  const mk = hitungMasaKerja(
    document.getElementById('fTglMasuk').value,
    document.getElementById('fTglPhk').value
  );
  const disp = document.getElementById('masaKerjaDisplay');
  if (!mk) { disp.classList.remove('show'); return; }
  disp.classList.add('show');
  document.getElementById('mkTahun').textContent = mk.tahun;
  document.getElementById('mkBulan').textContent = mk.bulan;
  document.getElementById('mkHari').textContent  = mk.hari;
  document.getElementById('mkDetail').textContent = `Total ≈ ${mk.totalBulan} bulan`;
  document.getElementById('mkBulanLabel').textContent =
    mk.hari >= 15 ? '(sisa hari dibulatkan ke 1 bulan)' : '';
}

document.getElementById('fTglMasuk').addEventListener('change', () => { updateMasaKerja(); updateLiveCalc(); });
document.getElementById('fTglPhk').addEventListener('change',   () => { updateMasaKerja(); updateLiveCalc(); });
document.getElementById('fSisaCuti').addEventListener('input',  updateLiveCalc);

/* ═══════════════════════════════════════════════
   KALKULASI UP
═══════════════════════════════════════════════ */
function getBulanUP(totalBulan) {
  const t = totalBulan;
  if (t < 12)  return 1;
  if (t < 24)  return 2;
  if (t < 36)  return 3;
  if (t < 48)  return 4;
  if (t < 60)  return 5;
  if (t < 72)  return 6;
  if (t < 84)  return 7;
  if (t < 96)  return 8;
  return 9;
}
function getBulanUPMK(totalBulan) {
  const t = totalBulan;
  if (t < 36)  return 0;
  if (t < 72)  return 2;
  if (t < 108) return 3;
  if (t < 144) return 4;
  if (t < 180) return 5;
  if (t < 216) return 6;
  if (t < 252) return 7;
  if (t < 288) return 8;
  return 10;
}

function kalkulasi(mk, upahSebulan, phk, sisaCuti, uangPisahManual) {
  const bulanUP   = getBulanUP(mk.totalBulan);
  const bulanUPMK = getBulanUPMK(mk.totalBulan);

  const UP_dasar   = bulanUP   * upahSebulan;
  const UPMK_dasar = bulanUPMK * upahSebulan;

  const UP_final   = UP_dasar   * phk.multUp;
  const UPMK_final = UPMK_dasar * phk.multUpmk;

  // UPH
  const uphCuti = (upahSebulan / 25) * sisaCuti;
  const uphPerumahan = (phk.uph && (phk.multUp > 0 || phk.multUpmk > 0))
    ? 0.15 * (UP_final + UPMK_final)
    : 0;
  const UPH_total = uphCuti + uphPerumahan;

  // Uang Pisah
  const pisah = phk.pisah ? uangPisahManual : 0;

  const total = UP_final + UPMK_final + UPH_total + pisah;

  return {
    bulanUP, bulanUPMK,
    UP_dasar, UPMK_dasar,
    UP_final, UPMK_final,
    uphCuti, uphPerumahan, UPH_total,
    pisah, total
  };
}

/* ═══════════════════════════════════════════════
   LIVE CALC (update upah display)
═══════════════════════════════════════════════ */
function updateLiveCalc() {
  const gp = parseRp(document.getElementById('fGajiPokok').value);
  const tt = parseRp(document.getElementById('fTunjanganTetap').value);
  const upah = gp + tt;
  document.getElementById('upahSebulanDisplay').textContent = formatRp(upah);
}

/* ═══════════════════════════════════════════════
   HITUNG UTAMA
═══════════════════════════════════════════════ */
async function hitung() {
  // Validasi
  const nama = document.getElementById('fNama').value.trim();
  if (!nama) { alert('Nama karyawan wajib diisi.'); return; }
  const tglMasuk = document.getElementById('fTglMasuk').value;
  const tglPhk   = document.getElementById('fTglPhk').value;
  if (!tglMasuk || !tglPhk) { alert('Tanggal masuk dan tanggal PHK wajib diisi.'); return; }
  const mk = hitungMasaKerja(tglMasuk, tglPhk);
  if (!mk) { alert('Tanggal PHK harus setelah tanggal masuk kerja.'); return; }
  const gp = parseRp(document.getElementById('fGajiPokok').value);
  if (!gp) { alert('Gaji pokok wajib diisi.'); return; }
  if (!selectedPhk) { alert('Pilih alasan PHK terlebih dahulu.'); return; }

  const tt           = parseRp(document.getElementById('fTunjanganTetap').value);
  const upahSebulan  = gp + tt;
  const sisaCuti     = parseInt(document.getElementById('fSisaCuti').value, 10) || 0;
  const uangPisahMan = parseRp(document.getElementById('fUangPisah').value);
  const nik          = document.getElementById('fNik').value;
  const jabatan      = document.getElementById('fJabatan').value;
  const dept         = document.getElementById('fDept').value;

  const h = kalkulasi(mk, upahSebulan, selectedPhk, sisaCuti, uangPisahMan);

  // Fetch riwayat pelanggaran jika NIK tersedia
  let pelanggaran = [];
  if (nik) {
    try {
      const res = await fetch(`pelanggaran_api.php?action=list&nik=${encodeURIComponent(nik)}&limit=1000`);
      pelanggaran = await res.json();
      if (!Array.isArray(pelanggaran)) pelanggaran = [];
    } catch { pelanggaran = []; }
  }

  renderHasil({ mk, upahSebulan, gp, tt, nik, nama, jabatan, dept, tglMasuk, tglPhk, h, phk: selectedPhk, sisaCuti, pelanggaran });
}

/* ═══════════════════════════════════════════════
   RENDER HASIL
═══════════════════════════════════════════════ */
function renderHasil(d) {
  const { mk, upahSebulan, gp, tt, nik, nama, jabatan, dept, tglMasuk, tglPhk, h, phk, sisaCuti, pelanggaran } = d;

  const body = document.getElementById('hasilBody');
  document.getElementById('btnPrint').style.display = 'flex';

  body.innerHTML = `
    <div class="print-header">
      <h2>PT JHONLIN BARATAMA</h2>
      <p>Kalkulator Pesangon — PP No. 35 Tahun 2021 (UU Cipta Kerja)</p>
      <p style="margin-top:4px">Dicetak: ${new Date().toLocaleDateString('id-ID',{day:'2-digit',month:'long',year:'numeric'})}</p>
    </div>

    <!-- Summary -->
    <div class="summary-grid">
      <div class="summary-box">
        <div class="sb-label">Karyawan</div>
        <div class="sb-val" style="font-size:15px">${nama}</div>
        <div class="sb-sub">${nik ? 'NIK: '+nik+' · ' : ''}${jabatan || '-'}</div>
      </div>
      <div class="summary-box">
        <div class="sb-label">Masa Kerja</div>
        <div class="sb-val" style="color:var(--accent2)">${mk.tahun}th ${mk.bulan}bl</div>
        <div class="sb-sub">${tglMasuk} → ${tglPhk}</div>
      </div>
      <div class="summary-box">
        <div class="sb-label">Upah Sebulan</div>
        <div class="sb-val" style="font-size:16px;color:var(--green)">${formatRp(upahSebulan)}</div>
        <div class="sb-sub">Pokok ${formatRp(gp)} + Ttp ${formatRp(tt)}</div>
      </div>
      <div class="summary-box">
        <div class="sb-label">Alasan PHK</div>
        <div class="sb-val" style="font-size:14px">${phk.nama}</div>
        <div class="sb-sub">${phk.ref}</div>
      </div>
    </div>

    <!-- Komponen tabel -->
    <table class="komponen-table">
      <thead>
        <tr>
          <th>Komponen</th>
          <th style="text-align:center">Dasar</th>
          <th style="text-align:center">Multiplier</th>
          <th class="amt">Jumlah</th>
        </tr>
      </thead>
      <tbody>
        ${phk.multUp > 0 ? `
        <tr>
          <td>
            <div class="komponen-name">Uang Pesangon (UP)</div>
            <div class="komponen-sub">${h.bulanUP} bulan × ${formatRp(upahSebulan)}</div>
          </td>
          <td style="text-align:center">${formatRp(h.UP_dasar)}</td>
          <td style="text-align:center"><span class="mult-badge">${phk.multUp}×</span></td>
          <td class="amt text-green">${formatRp(h.UP_final)}</td>
        </tr>` : `
        <tr>
          <td>
            <div class="komponen-name text-muted">Uang Pesangon (UP)</div>
            <div class="komponen-sub">Tidak berlaku untuk ${phk.nama}</div>
          </td>
          <td style="text-align:center" class="text-muted">—</td>
          <td style="text-align:center"><span class="mult-badge" style="background:rgba(239,68,68,.1);color:var(--red)">0×</span></td>
          <td class="amt text-muted">Rp 0</td>
        </tr>`}

        ${phk.multUpmk > 0 && h.bulanUPMK > 0 ? `
        <tr>
          <td>
            <div class="komponen-name">Uang Penghargaan Masa Kerja (UPMK)</div>
            <div class="komponen-sub">${h.bulanUPMK} bulan × ${formatRp(upahSebulan)}</div>
          </td>
          <td style="text-align:center">${formatRp(h.UPMK_dasar)}</td>
          <td style="text-align:center"><span class="mult-badge">${phk.multUpmk}×</span></td>
          <td class="amt text-green">${formatRp(h.UPMK_final)}</td>
        </tr>` : `
        <tr>
          <td>
            <div class="komponen-name text-muted">Uang Penghargaan Masa Kerja (UPMK)</div>
            <div class="komponen-sub">${phk.multUpmk === 0 ? 'Tidak berlaku untuk '+phk.nama : 'Masa kerja < 3 tahun'}</div>
          </td>
          <td style="text-align:center" class="text-muted">—</td>
          <td style="text-align:center"><span class="mult-badge" style="background:rgba(239,68,68,.1);color:var(--red)">0</span></td>
          <td class="amt text-muted">Rp 0</td>
        </tr>`}

        ${h.uphCuti > 0 ? `
        <tr>
          <td>
            <div class="komponen-name">UPH — Cuti Belum Diambil</div>
            <div class="komponen-sub">${sisaCuti} hari × (${formatRp(upahSebulan)} ÷ 25)</div>
          </td>
          <td style="text-align:center" colspan="2"></td>
          <td class="amt text-green">${formatRp(h.uphCuti)}</td>
        </tr>` : ''}

        ${h.uphPerumahan > 0 ? `
        <tr>
          <td>
            <div class="komponen-name">UPH — Penggantian Perumahan & Kesehatan</div>
            <div class="komponen-sub">15% × (UP ${formatRp(h.UP_final)} + UPMK ${formatRp(h.UPMK_final)})</div>
          </td>
          <td style="text-align:center" colspan="2"></td>
          <td class="amt text-green">${formatRp(h.uphPerumahan)}</td>
        </tr>` : ''}

        ${h.UPH_total === 0 ? `
        <tr>
          <td>
            <div class="komponen-name text-muted">Uang Penggantian Hak (UPH)</div>
            <div class="komponen-sub">Tidak ada sisa cuti & UP+UPMK = 0</div>
          </td>
          <td colspan="2"></td>
          <td class="amt text-muted">Rp 0</td>
        </tr>` : ''}

        ${phk.pisah ? `
        <tr>
          <td>
            <div class="komponen-name">Uang Pisah</div>
            <div class="komponen-sub">Sesuai PKB / PP Perusahaan (input manual)</div>
          </td>
          <td style="text-align:center" colspan="2"></td>
          <td class="amt ${h.pisah > 0 ? 'text-green' : 'text-muted'}">${formatRp(h.pisah)}</td>
        </tr>` : ''}

        <tr class="total-row">
          <td colspan="3"><strong>TOTAL PESANGON</strong></td>
          <td class="amt">${formatRp(h.total)}</td>
        </tr>
      </tbody>
    </table>

    <!-- Total besar -->
    <div class="total-highlight">
      <div class="th-label">Total Hak Karyawan</div>
      <div class="th-amount">${formatRp(h.total)}</div>
      <div class="th-terbilang">${terbilang(h.total)}</div>
    </div>

    <!-- Breakdown detail -->
    <div class="breakdown-section">
      <div class="breakdown-title"><i class="fa-solid fa-list-check" style="margin-right:6px"></i>Rincian Perhitungan</div>
      <div class="breakdown-row">
        <span class="br-label">Total masa kerja (dibulatkan)</span>
        <span class="br-val">${mk.totalBulan} bulan</span>
      </div>
      <div class="breakdown-row">
        <span class="br-label">Koefisien UP (tabel PP 35/2021)</span>
        <span class="br-val">${h.bulanUP} bulan upah</span>
      </div>
      <div class="breakdown-row">
        <span class="br-label">Koefisien UPMK (tabel PP 35/2021)</span>
        <span class="br-val">${h.bulanUPMK} bulan upah</span>
      </div>
      <div class="breakdown-row">
        <span class="br-label">Multiplier UP (${phk.nama})</span>
        <span class="br-val">${phk.multUp}×</span>
      </div>
      <div class="breakdown-row">
        <span class="br-label">Multiplier UPMK (${phk.nama})</span>
        <span class="br-val">${phk.multUpmk}×</span>
      </div>
      <div class="breakdown-row">
        <span class="br-label">UP dasar (${h.bulanUP} × ${formatRp(upahSebulan)})</span>
        <span class="br-val">${formatRp(h.UP_dasar)}</span>
      </div>
      <div class="breakdown-row">
        <span class="br-label">UP setelah multiplier</span>
        <span class="br-val text-accent">${formatRp(h.UP_final)}</span>
      </div>
      <div class="breakdown-row">
        <span class="br-label">UPMK dasar (${h.bulanUPMK} × ${formatRp(upahSebulan)})</span>
        <span class="br-val">${formatRp(h.UPMK_dasar)}</span>
      </div>
      <div class="breakdown-row">
        <span class="br-label">UPMK setelah multiplier</span>
        <span class="br-val text-accent">${formatRp(h.UPMK_final)}</span>
      </div>
      <div class="breakdown-row">
        <span class="br-label">UPH cuti (${sisaCuti} hari × ${formatRp(upahSebulan/25)})</span>
        <span class="br-val">${formatRp(h.uphCuti)}</span>
      </div>
      <div class="breakdown-row">
        <span class="br-label">UPH perumahan & kesehatan (15%)</span>
        <span class="br-val">${formatRp(h.uphPerumahan)}</span>
      </div>
      ${phk.pisah ? `
      <div class="breakdown-row">
        <span class="br-label">Uang Pisah (manual)</span>
        <span class="br-val">${formatRp(h.pisah)}</span>
      </div>` : ''}
    </div>

    <!-- Pasal referensi -->
    <div class="pasal-ref">
      <i class="fa-solid fa-book-open" style="color:var(--yellow)"></i>
      <span>Dasar hukum: <strong>${phk.ref} PP No. 35 Tahun 2021</strong> jo. UU No. 11 Tahun 2020 tentang Cipta Kerja</span>
    </div>

    <!-- Legal note -->
    <div class="legal-note">
      <i class="fa-solid fa-triangle-exclamation"></i>
      <span>Perhitungan ini bersifat estimasi. Jumlah akhir dapat berbeda bergantung pada ketentuan PKB, PP Perusahaan, dan kesepakatan bipartit. Konsultasikan dengan bagian HR dan legal sebelum pembayaran resmi.</span>
    </div>

    <!-- Riwayat Pelanggaran -->
    ${renderPelanggaran(pelanggaran, nik)}

    <!-- Action -->
    <div class="action-row no-print">
      <button class="btn primary" onclick="window.print()">
        <i class="fa-solid fa-print"></i> Cetak / PDF
      </button>
      <button class="btn" onclick="resetForm()">
        <i class="fa-solid fa-rotate-left"></i> Hitung Ulang
      </button>
    </div>
  `;

  // Scroll ke hasil di mobile
  if (window.innerWidth < 900) {
    document.getElementById('hasilCard').scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
}

/* ═══════════════════════════════════════════════
   RENDER PELANGGARAN
═══════════════════════════════════════════════ */
const SP_COLOR = {
  'ST':                    { bg: 'rgba(148,163,184,.12)', color: '#94a3b8' },
  'Lisan':                 { bg: 'rgba(148,163,184,.12)', color: '#94a3b8' },
  'SP 1':                  { bg: 'rgba(245,158,11,.12)',  color: '#f59e0b' },
  'SP 2':                  { bg: 'rgba(239,120,30,.14)',  color: '#f97316' },
  'SP 3':                  { bg: 'rgba(239,68,68,.14)',   color: '#ef4444' },
  'Skorsing':              { bg: 'rgba(168,85,247,.14)',  color: '#a855f7' },
  'PHK':                   { bg: 'rgba(239,68,68,.2)',    color: '#ef4444' },
  'SP PERTAMA & TERAKHIR': { bg: 'rgba(239,68,68,.2)',    color: '#ef4444' },
};

function spBadge(level) {
  const c = SP_COLOR[level] || { bg: 'rgba(148,163,184,.1)', color: '#94a3b8' };
  return `<span style="display:inline-block;padding:2px 9px;border-radius:5px;font-size:10.5px;font-weight:700;background:${c.bg};color:${c.color}">${level}</span>`;
}

function fmtTgl(s) {
  if (!s) return '-';
  const d = new Date(s);
  return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
}

function renderPelanggaran(list, nik) {
  const hasData = Array.isArray(list) && list.length > 0;

  // Hitung rekap per level
  const rekap = {};
  if (hasData) {
    list.forEach(p => {
      const lv = p.level_sp || 'Lain';
      rekap[lv] = (rekap[lv] || 0) + 1;
    });
  }

  const rekapHtml = hasData
    ? Object.entries(rekap).map(([lv, n]) => `${spBadge(lv)} <span style="font-size:11px;color:var(--muted)">×${n}</span>`).join(' &nbsp; ')
    : '';

  const rowsHtml = hasData ? list.map((p, i) => `
    <tr>
      <td style="text-align:center;color:var(--muted);font-size:11px">${i + 1}</td>
      <td>${fmtTgl(p.tanggal_pelanggaran)}</td>
      <td>${spBadge(p.level_sp || '-')}</td>
      <td style="font-size:12px">${p.no_surat ? `<span style="font-family:monospace;font-size:11px">${p.no_surat}</span>` : '<span style="color:var(--muted)">—</span>'}</td>
      <td style="font-size:12px">${p.kategori_pelanggaran || '<span style="color:var(--muted)">—</span>'}</td>
      <td style="font-size:12px;max-width:180px">${p.keterangan ? `<span title="${p.keterangan}">${p.keterangan.length > 60 ? p.keterangan.slice(0,60)+'…' : p.keterangan}</span>` : '<span style="color:var(--muted)">—</span>'}</td>
      <td style="text-align:center">
        <span style="display:inline-block;padding:2px 8px;border-radius:5px;font-size:10px;font-weight:700;
          background:${p.status==='selesai' ? 'rgba(34,197,94,.1)' : 'rgba(245,158,11,.1)'};
          color:${p.status==='selesai' ? 'var(--green)' : 'var(--yellow)'}">
          ${p.status || '-'}
        </span>
      </td>
      <td style="font-size:11px;color:var(--muted);text-align:center">${p.masa_berlaku ? p.masa_berlaku+' bln' : '—'}</td>
    </tr>
  `).join('') : `
    <tr>
      <td colspan="8" style="text-align:center;padding:20px;color:var(--muted);font-size:13px">
        <i class="fa-solid fa-shield-check" style="margin-right:8px;color:var(--green)"></i>
        ${nik ? 'Tidak ada riwayat pelanggaran tercatat' : 'NIK tidak diisi — data pelanggaran tidak dimuat'}
      </td>
    </tr>
  `;

  return `
    <div style="margin-top:24px;border-top:1px solid var(--border);padding-top:20px">
      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;flex-wrap:wrap;gap:8px">
        <div style="font-size:13px;font-weight:700;display:flex;align-items:center;gap:8px">
          <i class="fa-solid fa-gavel" style="color:var(--red)"></i>
          Riwayat Pelanggaran &amp; Surat Peringatan
          <span style="background:rgba(239,68,68,.1);color:var(--red);padding:2px 9px;border-radius:5px;font-size:11px;font-weight:700">
            ${list ? list.length : 0} record
          </span>
        </div>
        ${rekapHtml ? `<div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center">${rekapHtml}</div>` : ''}
      </div>
      <div style="overflow-x:auto">
        <table style="width:100%;border-collapse:collapse;font-size:12.5px">
          <thead>
            <tr style="border-bottom:1px solid var(--border)">
              <th style="padding:8px;font-size:10px;font-weight:700;text-transform:uppercase;color:var(--muted);text-align:center">#</th>
              <th style="padding:8px;font-size:10px;font-weight:700;text-transform:uppercase;color:var(--muted)">Tanggal</th>
              <th style="padding:8px;font-size:10px;font-weight:700;text-transform:uppercase;color:var(--muted)">Level SP</th>
              <th style="padding:8px;font-size:10px;font-weight:700;text-transform:uppercase;color:var(--muted)">No. Surat</th>
              <th style="padding:8px;font-size:10px;font-weight:700;text-transform:uppercase;color:var(--muted)">Kategori</th>
              <th style="padding:8px;font-size:10px;font-weight:700;text-transform:uppercase;color:var(--muted)">Keterangan</th>
              <th style="padding:8px;font-size:10px;font-weight:700;text-transform:uppercase;color:var(--muted);text-align:center">Status</th>
              <th style="padding:8px;font-size:10px;font-weight:700;text-transform:uppercase;color:var(--muted);text-align:center">Masa Berlaku</th>
            </tr>
          </thead>
          <tbody>${rowsHtml}</tbody>
        </table>
      </div>
    </div>
  `;
}

/* ═══════════════════════════════════════════════
   RESET
═══════════════════════════════════════════════ */
function resetForm() {
  document.getElementById('hasilBody').innerHTML = `
    <div class="empty-state">
      <i class="fa-solid fa-scale-balanced"></i>
      <p>Lengkapi form di sebelah kiri<br>lalu klik <strong>Hitung Pesangon</strong></p>
    </div>`;
  document.getElementById('btnPrint').style.display = 'none';
  document.getElementById('fTglPhk').value = new Date().toISOString().split('T')[0];
}

/* ═══════════════════════════════════════════════
   TABS REFERENSI
═══════════════════════════════════════════════ */
function switchTab(id) {
  document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
  document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
  document.getElementById('tab-' + id).classList.add('active');
  event.currentTarget.classList.add('active');
}

/* ═══════════════════════════════════════════════
   INIT
═══════════════════════════════════════════════ */
renderPhkOptions();
updateMasaKerja();
</script>
</body>
</html>
