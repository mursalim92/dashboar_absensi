<?php
require __DIR__ . '/auth.php';

// Sudah login? langsung ke dashboard.
if (current_user()) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = trim((string) ($_POST['username'] ?? ''));
    $p = (string) ($_POST['password'] ?? '');
    if (attempt_login($u, $p)) {
        header('Location: index.php');
        exit;
    }
    $error = 'Username atau password salah.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login · PT JHONLIN BARATAMA</title>
<link rel="icon" type="image/png" href="assets/logo.png">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css?v=<?= @filemtime(__DIR__.'/assets/style.css') ?: time() ?>">
</head>
<body class="login-body">
<form class="login-card" method="post" autocomplete="off">
    <div class="login-logo"><img src="assets/logo.png" onerror="this.onerror=null;this.src='assets/logo.svg'" alt="JB"></div>
    <h1>PT JHONLIN BARATAMA</h1>
    <p class="login-sub">Dashboard Absensi Karyawan — silakan masuk</p>

    <?php if ($error): ?>
        <div class="login-error"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if (($_GET['reason'] ?? '') === 'timeout'): ?>
        <div class="login-error" style="background:rgba(251,191,36,.1);border-color:rgba(251,191,36,.4);color:#fbbf24">
            <i class="fa-solid fa-clock"></i> Sesi berakhir karena tidak ada aktivitas selama 30 menit.
        </div>
    <?php endif; ?>

    <label>Username</label>
    <div class="login-field"><i class="fa-solid fa-user"></i>
        <input type="text" name="username" required autofocus value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
    </div>

    <label>Password</label>
    <div class="login-field"><i class="fa-solid fa-lock"></i>
        <input type="password" name="password" id="pwd" required>
        <button type="button" class="toggle-pwd" onclick="const i=document.getElementById('pwd');i.type=i.type==='password'?'text':'password';this.querySelector('i').className=i.type==='password'?'fa-solid fa-eye':'fa-solid fa-eye-slash'"><i class="fa-solid fa-eye"></i></button>
    </div>

    <button type="submit" class="btn primary login-btn"><i class="fa-solid fa-right-to-bracket"></i> Masuk</button>

    <div class="login-foot">Dikembangkan oleh <b>Mursalim AK</b><br>Supervisor HR Operation</div>
</form>
</body>
</html>
