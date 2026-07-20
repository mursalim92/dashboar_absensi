<?php
require __DIR__ . '/auth.php';
require_supervisor();

$pdo = db();
$msg = '';
$err = '';

// CSRF token sederhana
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $err = 'Token tidak valid, coba lagi.';
    } else {
        $action   = $_POST['action'] ?? '';
        $id       = (int) ($_POST['id'] ?? 0);
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $nama     = trim((string) ($_POST['nama'] ?? ''));
        $role     = ($_POST['role'] ?? 'user') === 'supervisor' ? 'supervisor' : 'user';

        try {
            if ($action === 'add') {
                if ($username === '' || $password === '') throw new Exception('Username & password wajib diisi.');
                $st = $pdo->prepare("INSERT INTO app_user (username,password,nama,role) VALUES (:u,:p,:n,:r)");
                $st->execute([':u' => $username, ':p' => $password, ':n' => $nama, ':r' => $role]);
                $msg = "User '$username' ditambahkan.";
                write_log('admin', "Tambah user: $username ($role)" . ($nama ? " — $nama" : ''));
            } elseif ($action === 'edit') {
                if ($username === '') throw new Exception('Username wajib diisi.');
                // password kosong = tidak diubah
                if ($password !== '') {
                    $st = $pdo->prepare("UPDATE app_user SET username=:u,password=:p,nama=:n,role=:r WHERE id=:id");
                    $st->execute([':u' => $username, ':p' => $password, ':n' => $nama, ':r' => $role, ':id' => $id]);
                    write_log('admin', "Edit user: $username ($role) — termasuk reset password");
                } else {
                    $st = $pdo->prepare("UPDATE app_user SET username=:u,nama=:n,role=:r WHERE id=:id");
                    $st->execute([':u' => $username, ':n' => $nama, ':r' => $role, ':id' => $id]);
                    write_log('admin', "Edit user: $username ($role)");
                }
                $msg = "User '$username' diperbarui.";
            } elseif ($action === 'delete') {
                if ($id === (int) current_user()['id']) throw new Exception('Tidak bisa menghapus akun sendiri.');
                $supCount = (int) $pdo->query("SELECT COUNT(*) FROM app_user WHERE role='supervisor'")->fetchColumn();
                $target   = $pdo->query("SELECT role FROM app_user WHERE id=" . $id)->fetchColumn();
                if ($target === 'supervisor' && $supCount <= 1) throw new Exception('Tidak bisa menghapus Supervisor terakhir.');
                // Ambil info user sebelum dihapus untuk log
                $delUser = $pdo->query("SELECT username, nama, role FROM app_user WHERE id=" . $id)->fetch();
                $pdo->prepare("DELETE FROM app_user WHERE id=:id")->execute([':id' => $id]);
                $msg = 'User dihapus.';
                write_log('admin', "Hapus user: " . ($delUser['username'] ?? "ID#$id") . " (" . ($delUser['role'] ?? '') . ")");
            }
        } catch (Throwable $e) {
            $err = (str_contains($e->getMessage(), 'Duplicate'))
                ? "Username '$username' sudah dipakai."
                : $e->getMessage();
        }
    }
}

$users = $pdo->query("SELECT id,username,password,nama,role,created_at FROM app_user ORDER BY role DESC, username")->fetchAll();
$me    = current_user();
$css   = @filemtime(__DIR__ . '/assets/style.css') ?: time();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Kelola User · PT JHONLIN BARATAMA</title>
<link rel="icon" type="image/png" href="assets/logo.png">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css?v=<?= $css ?>">
</head>
<body>
<?php
$PAGE_SUBTITLE = 'Kelola User Login — Khusus Supervisor';
require __DIR__ . '/navbar.php';
?>

<div class="users-wrap">
    <?php if ($msg): ?><div class="alert ok"><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert bad"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($err) ?></div><?php endif; ?>

    <!-- Form tambah / edit -->
    <section class="card">
        <h3 id="form-title"><i class="fa-solid fa-user-plus"></i> Tambah User Baru</h3>
        <form method="post" class="user-form" id="user-form">
            <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
            <input type="hidden" name="action" value="add" id="f-action">
            <input type="hidden" name="id" value="" id="f-id">
            <div class="f"><label>Username</label><input type="text" name="username" id="f-username" required></div>
            <div class="f"><label>Password <small id="pwd-hint"></small></label><input type="text" name="password" id="f-password"></div>
            <div class="f"><label>Nama</label><input type="text" name="nama" id="f-nama"></div>
            <div class="f"><label>Role</label>
                <select name="role" id="f-role">
                    <option value="user">User</option>
                    <option value="supervisor">Supervisor</option>
                </select>
            </div>
            <div class="f f-actions">
                <button type="submit" class="btn primary"><i class="fa-solid fa-floppy-disk"></i> Simpan</button>
                <button type="button" class="btn" id="btn-cancel" style="display:none" onclick="resetForm()"><i class="fa-solid fa-xmark"></i> Batal</button>
            </div>
        </form>
    </section>

    <!-- Daftar user -->
    <section class="card">
        <h3><i class="fa-solid fa-list"></i> Daftar User (<?= count($users) ?>)</h3>
        <div class="table-scroll">
            <table>
                <thead><tr><th>#</th><th>Username</th><th>Password</th><th>Nama</th><th>Role</th><th>Dibuat</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($users as $i => $u): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><b><?= htmlspecialchars($u['username']) ?></b><?= $u['id'] == $me['id'] ? ' <span class="badge netral">Anda</span>' : '' ?></td>
                        <td><code class="pwd-cell"><?= htmlspecialchars($u['password']) ?></code></td>
                        <td><?= htmlspecialchars($u['nama'] ?? '') ?></td>
                        <td><span class="badge <?= $u['role'] === 'supervisor' ? 'absen' : 'hadir' ?>"><?= $u['role'] ?></span></td>
                        <td><?= htmlspecialchars(substr((string) $u['created_at'], 0, 16)) ?></td>
                        <td class="row-actions">
                            <button class="btn-sm edit" onclick='fillForm(<?= json_encode($u, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'><i class="fa-solid fa-pen"></i></button>
                            <form method="post" onsubmit="return confirm('Hapus user <?= htmlspecialchars($u['username']) ?>?')" style="display:inline">
                                <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                <button class="btn-sm del" <?= $u['id'] == $me['id'] ? 'disabled title="Tidak bisa hapus diri sendiri"' : '' ?>><i class="fa-solid fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <footer class="foot">
        <div><b>PT JHONLIN BARATAMA</b></div>
        <div class="dev">Dikembangkan oleh: <b>Mursalim AK</b> — Supervisor HR Operation</div>
    </footer>
</div>

<script>
function fillForm(u){
  document.getElementById('form-title').innerHTML = '<i class="fa-solid fa-pen"></i> Edit User: ' + u.username;
  document.getElementById('f-action').value = 'edit';
  document.getElementById('f-id').value = u.id;
  document.getElementById('f-username').value = u.username;
  document.getElementById('f-password').value = '';
  document.getElementById('pwd-hint').textContent = '(kosongkan bila tidak diubah)';
  document.getElementById('f-nama').value = u.nama || '';
  document.getElementById('f-role').value = u.role;
  document.getElementById('btn-cancel').style.display = '';
  window.scrollTo({top:0, behavior:'smooth'});
}
function resetForm(){
  document.getElementById('user-form').reset();
  document.getElementById('form-title').innerHTML = '<i class="fa-solid fa-user-plus"></i> Tambah User Baru';
  document.getElementById('f-action').value = 'add';
  document.getElementById('f-id').value = '';
  document.getElementById('pwd-hint').textContent = '';
  document.getElementById('btn-cancel').style.display = 'none';
}
</script>
<script src="assets/autologout.js"></script>
</body>
</html>
