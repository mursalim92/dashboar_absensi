<?php
/**
 * ping.php — Heartbeat endpoint.
 * Dipanggil berkala oleh JS di navbar.php SELAMA user benar-benar aktif
 * (gerak mouse/keyboard/klik/scroll), supaya $_SESSION['last_activity']
 * ikut ter-refresh dan sesi tidak timeout di tengah user mengetik form
 * panjang tanpa sempat mengirim request lain ke server.
 *
 * User yang benar-benar diam (tidak ada event apa pun) tidak akan memicu
 * ping ini, jadi auto-logout 30 menit tetap berlaku seperti biasa.
 */
declare(strict_types=1);

require __DIR__ . '/auth.php';
require_login_api(); // refresh last_activity, balas 401 kalau memang sudah expired

header('Content-Type: application/json');
echo json_encode(['ok' => true, 't' => time()]);
