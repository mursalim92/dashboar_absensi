<?php
/**
 * Konfigurasi koneksi database — otomatis memilih environment.
 *
 * - LOKAL  : saat dijalankan dari komputer Anda (host 127.0.0.1 / localhost).
 * - HOSTING : saat file di-upload & dijalankan DI server Hostinger.
 *
 * Deteksi otomatis berdasarkan nama host server. Jika perlu, paksa manual
 * dengan environment variable APP_ENV = "local" | "production".
 */

/* ---------- Tentukan environment ---------- */
$env = getenv('APP_ENV');
if (!$env) {
    $serverName = $_SERVER['SERVER_NAME'] ?? php_uname('n');
    $isLocal = in_array($serverName, ['localhost', '127.0.0.1', '::1'], true)
        || str_starts_with((string) $serverName, '192.168.')
        || str_ends_with((string) $serverName, '.local');
    $env = $isLocal ? 'local' : 'production';
}

/* ---------- Kredensial per environment ---------- */
$config = [

    // Komputer Anda (XAMPP / MariaDB lokal)
    'local' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'dbname'  => 'u140685763_db_absensi',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],

    // Server Hostinger (ambil nilainya dari hPanel → Databases → Management).
    // Jika dashboard di-upload ke Hostinger yang sama dengan DB, host = 'localhost'.
    // Jika konek dari luar (PC Anda), host = nama host/IP dari "Remote MySQL"
    // dan IP Anda HARUS di-whitelist dulu di hPanel → Databases → Remote MySQL.
    'production' => [
        'host'    => '153.92.15.62',                 // atau host remote dari hPanel
        'port'    => 3306,
        'dbname'  => 'u140685763_db_absensi',
        'user'    => 'u140685763_dbabsensi',           // GANTI: username DB dari hPanel
        'pass'    => 'Aim085255717458',          // GANTI: password DB dari hPanel
        'charset' => 'utf8mb4',
    ],
];

return $config[$env] ?? $config['local'];
