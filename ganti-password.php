<?php
require __DIR__ . '/auth.php';
require_login();

$pdo = db();
$me  = current_user();
$msg = '';
$err = '';

if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $err = 'Token tidak valid, coba lagi.';
    } else {
        $old     = (string) ($_POST['password_lama'] ?? '');
        $new     = (string) ($_POST['password_baru'] ?? '');
        $confirm = (string) ($_POST['password_konfirmasi'] ?? '');

        try {
            if ($old === '' || $new === '' || $confirm === '') {
                throw new Exception('Semua field wajib diisi.');
            }

            // Ambil password saat ini dari DB
            $st = $pdo->prepare("SELECT password FROM app_user WHERE id = :id");
            $st->execute([':id' => $me['id']]);
            $current_password = (string) $st->fetchColumn();

            if (!hash_equals($current_password, $old)) {
                throw new Exception('Password lama tidak sesuai.');
            }

            if ($new === $old) {
                throw new Exception('Password baru tidak boleh sama dengan password lama.');
            }

            if (strlen($new) < 6) {
                throw new Exception('Password baru minimal 6 karakter.');
            }

            if ($new !== $confirm) {
                throw new Exception('Konfirmasi password tidak cocok dengan password baru.');
            }

            $st = $pdo->prepare("UPDATE app_user SET password = :p WHERE id = :id");
            $st->execute([':p' => $new, ':id' => $me['id']]);
            write_log('admin', 'Ganti password akun sendiri');

            $msg = 'Password berhasil diubah.';
        } catch (Throwable $e) {
            $err = $e->getMessage();
        }
    }
}

$css = @filemtime(__DIR__ . '/assets/style.css') ?: time();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Ubah Password · PT JHONLIN BARATAMA</title>
<link rel="icon" type="image/png" href="assets/logo.png">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css?v=<?= $css ?>">
<style>
.pwd-wrap { max-width: 480px; margin: 2rem auto; }
.pwd-wrap .card { padding: 2rem; }
.pwd-wrap h3 { margin-bottom: 1.5rem; }
.pwd-wrap .f { margin-bottom: 1rem; }
.pwd-wrap .f label { display: block; margin-bottom: .35rem; font-size: .85rem; font-weight: 600; color: var(--text-muted, #94a3b8); text-transform: uppercase; letter-spacing: .05em; }
.pwd-wrap .f input { width: 100%; box-sizing: border-box; }
.pwd-hint { font-size: .78rem; color: var(--text-muted, #94a3b8); margin-top: .25rem; }
.pwd-strength { height: 4px; border-radius: 2px; margin-top: .4rem; transition: width .3s, background .3s; width: 0; }
.eye-wrap { position: relative; }
.eye-wrap input { padding-right: 2.5rem; }
.eye-btn { position: absolute; right: .75rem; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; color: var(--text-muted, #94a3b8); font-size: .95rem; padding: 0; }
.eye-btn:hover { color: var(--text, #e2e8f0); }
</style>
</head>
<body>
<?php
$PAGE_SUBTITLE = 'Ubah Password';
require __DIR__ . '/navbar.php';
?>

<div class="pwd-wrap">
    <?php if ($msg): ?>
        <div class="alert ok"><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>
    <?php if ($err): ?>
        <div class="alert bad"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($err) ?></div>
    <?php endif; ?>

    <section class="card">
        <h3><i class="fa-solid fa-lock"></i> Ubah Password Akun Anda</h3>
        <p style="margin-bottom:1.5rem;font-size:.9rem;color:var(--text-muted,#94a3b8)">
            Login sebagai: <b><?= htmlspecialchars($me['username']) ?></b>
        </p>

        <form method="post" id="pwd-form">
            <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">

            <div class="f">
                <label>Password Lama</label>
                <div class="eye-wrap">
                    <input type="password" name="password_lama" id="f-lama" autocomplete="current-password" required>
                    <button type="button" class="eye-btn" onclick="toggleEye('f-lama', this)"><i class="fa-solid fa-eye"></i></button>
                </div>
            </div>

            <div class="f">
                <label>Password Baru</label>
                <div class="eye-wrap">
                    <input type="password" name="password_baru" id="f-baru" autocomplete="new-password" required oninput="checkStrength(this.value); checkMatch()">
                    <button type="button" class="eye-btn" onclick="toggleEye('f-baru', this)"><i class="fa-solid fa-eye"></i></button>
                </div>
                <div class="pwd-strength" id="strength-bar"></div>
                <p class="pwd-hint" id="strength-text">Minimal 6 karakter.</p>
            </div>

            <div class="f">
                <label>Konfirmasi Password Baru</label>
                <div class="eye-wrap">
                    <input type="password" name="password_konfirmasi" id="f-konfirm" autocomplete="new-password" required oninput="checkMatch()">
                    <button type="button" class="eye-btn" onclick="toggleEye('f-konfirm', this)"><i class="fa-solid fa-eye"></i></button>
                </div>
                <p class="pwd-hint" id="match-text"></p>
            </div>

            <div class="f" style="margin-top:1.5rem">
                <button type="submit" class="btn primary" style="width:100%"><i class="fa-solid fa-floppy-disk"></i> Simpan Password Baru</button>
            </div>
        </form>
    </section>

    <footer class="foot">
        <div><b>PT JHONLIN BARATAMA</b></div>
        <div class="dev">Dikembangkan oleh: <b>Mursalim AK</b> — Supervisor HR Operation</div>
    </footer>
</div>

<script>
function toggleEye(inputId, btn) {
    const input = document.getElementById(inputId);
    const icon  = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'fa-solid fa-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'fa-solid fa-eye';
    }
}

function checkStrength(val) {
    const bar  = document.getElementById('strength-bar');
    const text = document.getElementById('strength-text');
    let score = 0;
    if (val.length >= 6)  score++;
    if (val.length >= 10) score++;
    if (/[A-Z]/.test(val) && /[a-z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;

    const labels = ['', 'Lemah', 'Cukup', 'Kuat', 'Sangat Kuat'];
    const colors = ['', '#ef4444', '#f59e0b', '#22c55e', '#10b981'];
    const widths = ['0%', '25%', '50%', '75%', '100%'];
    const s = Math.min(score, 4);
    bar.style.width     = val ? widths[s] : '0%';
    bar.style.background = colors[s];
    text.textContent   = val ? (labels[s] || 'Minimal 6 karakter.') : 'Minimal 6 karakter.';
    text.style.color   = colors[s] || '';
}

function checkMatch() {
    const baru    = document.getElementById('f-baru').value;
    const konfirm = document.getElementById('f-konfirm').value;
    const text    = document.getElementById('match-text');
    if (!konfirm) { text.textContent = ''; return; }
    if (baru === konfirm) {
        text.textContent = '✓ Password cocok.';
        text.style.color = '#22c55e';
    } else {
        text.textContent = '✗ Password tidak cocok.';
        text.style.color = '#ef4444';
    }
}

document.getElementById('pwd-form').addEventListener('submit', function(e) {
    const baru    = document.getElementById('f-baru').value;
    const konfirm = document.getElementById('f-konfirm').value;
    if (baru !== konfirm) {
        e.preventDefault();
        alert('Konfirmasi password tidak cocok!');
    }
});
</script>
<script src="assets/autologout.js"></script>
</body>
</html>
