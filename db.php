<?php
/**
 * Membuat koneksi PDO tunggal yang dipakai ulang oleh seluruh aplikasi.
 */

// Zona waktu aplikasi: WITA (Asia/Makassar), dipakai semua fungsi date()/time()/strtotime().
date_default_timezone_set('Asia/Makassar');

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $cfg = require __DIR__ . '/config.php';
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $cfg['host'],
        $cfg['port'],
        $cfg['dbname'],
        $cfg['charset']
    );

    try {
        $pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        // Samakan jam sesi MySQL dengan WITA (+08:00) agar CURRENT_TIMESTAMP/NOW() konsisten dgn PHP.
        $pdo->exec("SET time_zone = '+08:00'");
    } catch (PDOException $e) {
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode([
            'error'   => 'Gagal koneksi database',
            'detail'  => $e->getMessage(),
            'hint'    => 'Cek kredensial di config.php dan pastikan db_absensi sudah diimpor.',
        ]);
        exit;
    }

    return $pdo;
}

/**
 * Koneksi ke database master karyawan (u140685763_master).
 * Dipakai untuk query standalone yang tidak perlu JOIN dengan tabel absensi.
 * READ ONLY — jangan pernah INSERT/UPDATE/DELETE di sini.
 */
function db_master(): PDO
{
    static $pdoMaster = null;
    if ($pdoMaster instanceof PDO) {
        return $pdoMaster;
    }

    $cfg = require __DIR__ . '/config.php';

    // Deteksi environment (sama dengan config.php)
    $env = getenv('APP_ENV');
    if (!$env) {
        $serverName = $_SERVER['SERVER_NAME'] ?? php_uname('n');
        $isLocal = in_array($serverName, ['localhost', '127.0.0.1', '::1'], true)
            || str_starts_with((string)$serverName, '192.168.')
            || str_ends_with((string)$serverName, '.local');
        $env = $isLocal ? 'local' : 'production';
    }

    $opts = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    // Lokal (XAMPP/MariaDB): pakai root tanpa password
    if ($env === 'local') {
        $dsn = 'mysql:host=127.0.0.1;port=3306;dbname=u140685763_master;charset=utf8mb4';
        $pdoMaster = new PDO($dsn, 'root', '', $opts);
        $pdoMaster->exec("SET time_zone = '+08:00'");
        return $pdoMaster;
    }

    // Production (Hostinger): coba localhost dulu, fallback ke IP
    $hosts   = ['localhost', $cfg['host']];
    $lastErr = null;
    foreach ($hosts as $host) {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $host,
            $cfg['port'],
            'u140685763_master',
            $cfg['charset']
        );
        try {
            $pdoMaster = new PDO($dsn, 'u140685763_master', 'Aim04061992', $opts);
            $pdoMaster->exec("SET time_zone = '+08:00'");
            return $pdoMaster;
        } catch (PDOException $e) {
            $lastErr = $e;
        }
    }

    // Lempar exception agar caller bisa handle (tidak langsung exit)
    throw new RuntimeException(
        'Gagal koneksi DB master: ' . ($lastErr ? $lastErr->getMessage() : 'unknown')
    );
}
