<?php
/**
 * Otentikasi berbasis session untuk dashboard.
 * Sertakan file ini di paling atas halaman yang perlu dilindungi.
 */
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/db.php';

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_supervisor(): bool
{
    return (current_user()['role'] ?? '') === 'supervisor';
}

/** Verifikasi kredensial; isi session bila cocok. */
function attempt_login(string $username, string $password): bool
{
    $st = db()->prepare("SELECT id, username, password, nama, role FROM app_user WHERE username = :u LIMIT 1");
    $st->execute([':u' => $username]);
    $row = $st->fetch();

    // Password disimpan plaintext (agar bisa dilihat Supervisor).
    if ($row && hash_equals((string) $row['password'], $password)) {
        unset($row['password']);
        $_SESSION['user'] = $row;
        session_regenerate_id(true);
        write_log('login', 'Login berhasil sebagai ' . $row['role']);
        return true;
    }
    return false;
}

function logout(): void
{
    write_log('logout', 'Keluar dari sistem');
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/** Wajib login; redirect ke halaman login bila belum. Untuk halaman HTML. */
function require_login(): void
{
    if (!current_user()) {
        header('Location: login.php');
        exit;
    }
    // Auto-logout setelah 30 menit tidak aktif
    $timeout = 30 * 60;
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout) {
        logout();
        header('Location: login.php?reason=timeout');
        exit;
    }
    $_SESSION['last_activity'] = time();
}

/** Wajib role supervisor. */
function require_supervisor(): void
{
    require_login();
    if (!is_supervisor()) {
        http_response_code(403);
        echo '<h2 style="font-family:sans-serif">403 — Akses khusus Supervisor.</h2><p><a href="index.php">Kembali ke dashboard</a></p>';
        exit;
    }
}

/** Wajib login untuk endpoint API; balas 401 JSON bila belum. */
function require_login_api(): void
{
    if (!current_user()) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Belum login', 'login_required' => true]);
        exit;
    }
    // Auto-logout setelah 30 menit tidak aktif
    $timeout = 30 * 60;
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout) {
        logout();
        http_response_code(401);
        echo json_encode(['error' => 'Sesi berakhir', 'login_required' => true]);
        exit;
    }
    $_SESSION['last_activity'] = time();
}

/**
 * Catat aktivitas ke tabel activity_log.
 * Auto-create tabel bila belum ada. Gagal log tidak mempengaruhi request utama.
 *
 * @param string $aksi   Kategori: login, logout, admin, pelanggaran
 * @param string $detail Deskripsi bebas (nama user yg dikelola, no SP, dsb.)
 */
function write_log(string $aksi, string $detail = ''): void
{
    $user = current_user();
    $ip   = trim(explode(',', (string)(
        $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'
    ))[0]);

    try {
        $pdo = db();

        // Auto-create tabel sekali per request (static flag)
        static $tableReady = false;
        if (!$tableReady) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `activity_log` (
                `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `user_id`    INT UNSIGNED          DEFAULT NULL,
                `user_nama`  VARCHAR(120) NOT NULL DEFAULT '',
                `aksi`       VARCHAR(30)  NOT NULL,
                `detail`     TEXT                  DEFAULT NULL,
                `ip_address` VARCHAR(45)  NOT NULL DEFAULT '',
                `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_aksi`       (`aksi`),
                KEY `idx_user_id`    (`user_id`),
                KEY `idx_created_at` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $tableReady = true;
        }

        $pdo->prepare(
            "INSERT INTO activity_log (user_id, user_nama, aksi, detail, ip_address)
             VALUES (:uid, :nama, :aksi, :detail, :ip)"
        )->execute([
            ':uid'    => $user ? (int)$user['id'] : null,
            ':nama'   => $user ? ($user['nama'] ?: $user['username']) : '',
            ':aksi'   => $aksi,
            ':detail' => $detail !== '' ? $detail : null,
            ':ip'     => $ip,
        ]);
    } catch (Throwable) {
        // Gagal log tidak boleh menggagalkan request utama
    }
}
