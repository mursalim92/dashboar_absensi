/**
 * Auto-logout setelah 30 menit tidak ada aktivitas.
 * Warning muncul di menit ke-25 (5 menit sebelum logout).
 */
(function () {
  const TIMEOUT_MS = 30 * 60 * 1000;  // 30 menit
  const WARN_MS    = 25 * 60 * 1000;  // warning di menit ke-25
  const PING_MS    =  5 * 60 * 1000;  // ping server setiap 5 menit jika aktif

  let logoutTimer, warnTimer, pingTimer;
  let warnEl = null;
  let lastActivity = Date.now();

  /* ── Buat elemen warning ── */
  function createWarnEl() {
    const el = document.createElement('div');
    el.id = 'autologout-warn';
    el.innerHTML = `
      <div style="
        position:fixed; bottom:24px; right:24px; z-index:9999;
        background:#1e293b; border:1px solid rgba(251,191,36,.5);
        border-radius:14px; padding:16px 20px;
        box-shadow:0 8px 32px rgba(0,0,0,.5);
        font-family:'Inter',sans-serif; font-size:13px; color:#f1f5f9;
        display:flex; align-items:center; gap:14px;
        animation: slideIn .3s ease;
        max-width: 340px;
      ">
        <div style="font-size:22px">⏰</div>
        <div>
          <div style="font-weight:700;color:#fbbf24;margin-bottom:3px">Sesi hampir berakhir</div>
          <div style="color:#94a3b8;font-size:12px">
            Tidak ada aktivitas. Anda akan logout otomatis dalam
            <b id="autologout-countdown" style="color:#fbbf24">5:00</b>.
          </div>
        </div>
        <button onclick="window.__alReset()" style="
          background:rgba(251,191,36,.15); border:1px solid rgba(251,191,36,.4);
          color:#fbbf24; padding:6px 14px; border-radius:8px;
          font-size:12px; font-weight:700; cursor:pointer; white-space:nowrap;
        ">Tetap Login</button>
      </div>
      <style>
        @keyframes slideIn {
          from { opacity:0; transform:translateY(20px); }
          to   { opacity:1; transform:translateY(0); }
        }
      </style>
    `;
    document.body.appendChild(el);
    return el;
  }

  /* ── Countdown di warning ── */
  let countdownInterval;
  function startCountdown(remainingMs) {
    clearInterval(countdownInterval);
    const end = Date.now() + remainingMs;
    function tick() {
      const left = Math.max(0, end - Date.now());
      const m = Math.floor(left / 60000);
      const s = Math.floor((left % 60000) / 1000);
      const el = document.getElementById('autologout-countdown');
      if (el) el.textContent = `${m}:${s.toString().padStart(2, '0')}`;
    }
    tick();
    countdownInterval = setInterval(tick, 1000);
  }

  /* ── Tampilkan warning ── */
  function showWarning() {
    if (!warnEl) warnEl = createWarnEl();
    warnEl.style.display = 'block';
    startCountdown(TIMEOUT_MS - WARN_MS);
  }

  /* ── Sembunyikan warning ── */
  function hideWarning() {
    if (warnEl) warnEl.style.display = 'none';
    clearInterval(countdownInterval);
  }

  /* ── Logout ── */
  function doLogout() {
    hideWarning();
    window.location.href = 'logout.php?reason=timeout';
  }

  /* ── Reset timer (dipanggil saat ada aktivitas) ── */
  window.__alReset = function () {
    lastActivity = Date.now();
    hideWarning();
    clearTimeout(logoutTimer);
    clearTimeout(warnTimer);

    warnTimer   = setTimeout(showWarning, WARN_MS);
    logoutTimer = setTimeout(doLogout,   TIMEOUT_MS);

    // Ping server agar session tidak expire di sisi server
    fetch('api.php?action=ping').catch(() => {});
  };

  /* ── Ping periodik saat user aktif ── */
  function schedulePing() {
    clearTimeout(pingTimer);
    pingTimer = setTimeout(function () {
      // Hanya ping jika ada aktivitas dalam 5 menit terakhir
      if (Date.now() - lastActivity < PING_MS) {
        fetch('api.php?action=ping').catch(() => {});
      }
      schedulePing();
    }, PING_MS);
  }

  /* ── Deteksi aktivitas user ── */
  const EVENTS = ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'click'];
  let throttle = false;
  function onActivity() {
    if (throttle) return;
    throttle = true;
    setTimeout(() => { throttle = false; }, 5000); // throttle 5 detik
    window.__alReset();
  }
  EVENTS.forEach(ev => document.addEventListener(ev, onActivity, { passive: true }));

  /* ── Cek apakah API 401 = session habis ── */
  const _origFetch = window.fetch;
  window.fetch = function (...args) {
    return _origFetch.apply(this, args).then(res => {
      if (res.status === 401) {
        res.clone().json().then(d => {
          if (d && d.login_required) doLogout();
        }).catch(() => {});
      }
      return res;
    });
  };

  /* ── Start ── */
  window.__alReset();
  schedulePing();

})();
