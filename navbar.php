<?php
/**
 * navbar.php — Shared navbar component
 *
 * Variabel yang perlu di-set oleh halaman pemanggil SEBELUM require ini:
 *   $PAGE_SUBTITLE  (string)  — teks kecil di bawah nama perusahaan
 *   $PAGE_SHOW_PERIODE (bool) — true hanya di index.php agar #periode-info muncul
 *
 * Variabel $me harus sudah tersedia (di-set via current_user() di tiap halaman).
 */
/* CSS dropdown — self-contained agar bekerja di halaman yang tidak load style.css */
if (!defined('_NAVBAR_CSS_DONE')) {
    define('_NAVBAR_CSS_DONE', true);
    echo '<style>
.btn.icon-only{padding:8px 11px;font-size:14px}
.nav-menu-wrap{position:relative}
.nav-hamburger{padding:8px 13px;font-size:15px;line-height:1}
.nav-hamburger i{display:inline-block;transition:transform .2s ease}
.nav-hamburger.open i{transform:rotate(90deg)}
.nav-dropdown{display:none;position:absolute;top:calc(100% + 10px);right:0;min-width:210px;background:#1e293b;border:1px solid rgba(255,255,255,.1);border-radius:12px;box-shadow:0 12px 40px rgba(0,0,0,.55);padding:8px;z-index:9999}
.nav-dropdown.open{display:block;animation:_ddFade .15s ease}
@keyframes _ddFade{from{opacity:0;transform:scale(.96)}to{opacity:1;transform:scale(1)}}
.nav-group-label{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:#64748b;padding:6px 10px 3px}
.nav-divider{border:none;border-top:1px solid rgba(255,255,255,.08);margin:6px 0}
.nav-item{display:flex;align-items:center;gap:10px;padding:9px 12px;border-radius:8px;font-size:13px;font-weight:500;color:#cbd5e1;text-decoration:none;transition:background .15s}
.nav-item:hover{background:rgba(255,255,255,.07)}
.nav-item i{width:16px;text-align:center;font-size:13px}
.nav-item-danger{color:#f87171!important}
.nav-item-danger:hover{background:rgba(239,68,68,.12)!important}
</style>';
}

$_nb_subtitle  = $PAGE_SUBTITLE        ?? 'Dashboard Absensi';
$_nb_periode   = $PAGE_SHOW_PERIODE    ?? false;
$_nb_me        = $me                   ?? [];
$_nb_nama      = htmlspecialchars($_nb_me['nama'] ?: ($_nb_me['username'] ?? ''));
$_nb_role      = $_nb_me['role']       ?? 'user';
$_nb_is_super  = function_exists('is_supervisor') ? is_supervisor() : ($_nb_role === 'supervisor');
$_nb_badge_cls = $_nb_is_super ? 'absen' : 'hadir';
?>
<header class="topbar">
    <div class="brand">
        <img src="assets/logo.png" onerror="this.onerror=null;this.src='assets/logo.svg'" class="brand-logo" alt="JB">
        <div>
            <h1>PT JHONLIN BARATAMA</h1>
            <span class="subtitle"><?= htmlspecialchars($_nb_subtitle) ?></span>
            <?php if ($_nb_periode): ?>
            <span id="periode-info">Memuat periode…</span>
            <?php endif; ?>
        </div>
    </div>
    <div class="topbar-actions">
        <span class="who">
            <i class="fa-solid fa-user-shield"></i> <?= $_nb_nama ?>
            <span class="badge <?= $_nb_badge_cls ?>"><?= htmlspecialchars($_nb_role) ?></span>
        </span>
        <button id="btn-refresh" class="btn icon-only" title="Muat ulang" onclick="location.reload()">
            <i class="fa-solid fa-rotate"></i>
        </button>
        <div class="nav-menu-wrap">
            <button class="btn nav-hamburger" id="nav-toggle" title="Menu navigasi" aria-expanded="false">
                <i class="fa-solid fa-bars"></i>
            </button>
            <div class="nav-dropdown" id="nav-dropdown" role="menu">
                <div class="nav-group-label">Navigasi</div>
                <a href="index.php"       class="nav-item"><i class="fa-solid fa-chart-line"></i> Dashboard</a>
                <a href="cek-record.php"  class="nav-item" style="color:#a5b4fc"><i class="fa-solid fa-clipboard-list"></i> Cek Record</a>
                <a href="pelanggaran.php" class="nav-item" style="color:#f87171"><i class="fa-solid fa-gavel"></i> Pelanggaran</a>
                <a href="sisa-cuti.php"   class="nav-item" style="color:#4ade80"><i class="fa-solid fa-umbrella-beach"></i> Sisa Cuti</a>
                <?php if ($_nb_is_super): ?>
                <div class="nav-divider"></div>
                <div class="nav-group-label">Supervisor</div>
                <a href="pesangon.php"        class="nav-item" style="color:#a5b4fc"><i class="fa-solid fa-scale-balanced"></i> Pesangon</a>
                <a href="users.php"           class="nav-item"><i class="fa-solid fa-users-gear"></i> Kelola User</a>
                <a href="log.php"             class="nav-item" style="color:#a5b4fc"><i class="fa-solid fa-shield-halved"></i> Log Aktivitas</a>
                <a href="kelola-tipe-karyawan.php" class="nav-item" style="color:#4ade80"><i class="fa-solid fa-users-gear"></i> Manajemen Cuti</a>
                <?php endif; ?>
                <div class="nav-divider"></div>
                <div class="nav-group-label">Akun</div>
                <a href="ganti-password.php" class="nav-item"><i class="fa-solid fa-key"></i> Ubah Password</a>
                <a href="logout.php" class="nav-item nav-item-danger"><i class="fa-solid fa-right-from-bracket"></i> Keluar</a>
            </div>
        </div>
    </div>
</header>
<script>
(function(){
  var toggle   = document.getElementById('nav-toggle');
  var dropdown = document.getElementById('nav-dropdown');
  if (!toggle || !dropdown) return;
  toggle.addEventListener('click', function(e){
    e.stopPropagation();
    var open = dropdown.classList.toggle('open');
    toggle.classList.toggle('open', open);
    toggle.setAttribute('aria-expanded', String(open));
  });
  document.addEventListener('click', function(){
    dropdown.classList.remove('open');
    toggle.classList.remove('open');
    toggle.setAttribute('aria-expanded', 'false');
  });
  dropdown.addEventListener('click', function(e){ e.stopPropagation(); });
  document.addEventListener('keydown', function(e){
    if (e.key === 'Escape') {
      dropdown.classList.remove('open');
      toggle.classList.remove('open');
      toggle.setAttribute('aria-expanded', 'false');
    }
  });
})();

/* ── Heartbeat sesi ──
   Auto-logout server (auth.php) berbasis $_SESSION['last_activity'], yang cuma
   ter-refresh saat ada REQUEST ke server. Kalau user aktif di layar (ngetik form
   panjang, baca-baca) tapi lama tidak ada request, sesi bisa timeout walau user
   merasa "aktif". Script ini kirim ping ringan ke server tiap beberapa menit,
   TAPI HANYA kalau ada aktivitas nyata (mouse/keyboard/klik/scroll) sejak ping
   terakhir — supaya user yang benar-benar diam tetap ter-timeout seperti biasa. */
(function(){
  var PING_INTERVAL_MS = 4 * 60 * 1000; // 4 menit — cukup sering, masih jauh di bawah timeout 30 menit
  var active = false;
  ['mousemove','keydown','click','scroll','touchstart'].forEach(function(ev){
    document.addEventListener(ev, function(){ active = true; }, { passive: true });
  });
  setInterval(function(){
    if (!active) return;
    active = false;
    fetch('ping.php', { credentials: 'same-origin' }).catch(function(){ /* koneksi putus, biarkan */ });
  }, PING_INTERVAL_MS);
})();
</script>
