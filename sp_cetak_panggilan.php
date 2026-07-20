<?php
/**
 * sp_cetak_panggilan.php — Generate & download Surat Panggilan Word document
 *
 * URL params:
 *   ?id=<sp_id>                   → pakai panggilan terbaru
 *   ?id=<sp_id>&panggilan_id=<n>  → pakai panggilan spesifik
 */
declare(strict_types=1);

require __DIR__ . '/auth.php';
require_login();

if (!file_exists(__DIR__ . '/vendor/autoload.php')) {
    http_response_code(500);
    die('<b>Error:</b> vendor/autoload.php tidak ditemukan.<br>Upload folder <b>vendor/</b> ke server terlebih dahulu.');
}
require __DIR__ . '/vendor/autoload.php';

use PhpOffice\PhpWord\TemplateProcessor;

/* ── Validasi parameter ── */
if (!isset($_GET['id'])) { http_response_code(400); die('ID tidak ditemukan.'); }
$spId = (int)$_GET['id'];
if ($spId < 1)            { http_response_code(400); die('ID tidak valid.'); }

$panggilanId = isset($_GET['panggilan_id']) ? (int)$_GET['panggilan_id'] : 0;

/* ── DB query: pelanggaran ── */
$pdo  = db();
$stmt = $pdo->prepare("SELECT * FROM pelanggaran WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $spId]);
$d = $stmt->fetch();
if (!$d) { http_response_code(404); die('Data SP tidak ditemukan.'); }

/* ── Ambil data panggilan ── */
if ($panggilanId > 0) {
    $stmtP = $pdo->prepare("SELECT * FROM sp_panggilan WHERE id = :pid AND sp_id = :sid LIMIT 1");
    $stmtP->execute([':pid' => $panggilanId, ':sid' => $spId]);
} else {
    $stmtP = $pdo->prepare("SELECT * FROM sp_panggilan WHERE sp_id = :sid ORDER BY tanggal DESC, id DESC LIMIT 1");
    $stmtP->execute([':sid' => $spId]);
}
$panggilan = $stmtP->fetch();

/* ── Ambil nama/jabatan/departemen dari record pelanggaran ── */
$nama       = ($d['nama']       ?? '') ?: '-';
$jabatan    = ($d['jabatan']    ?? '') ?: '-';
$departemen = ($d['departemen'] ?? '') ?: '-';

/* ── Helper: safe string untuk XML/docx ── */
function ss(?string $val, string $default = '-'): string
{
    if ($val === null || $val === '') return $default;
    $val = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $val);
    return htmlspecialchars($val, ENT_QUOTES | ENT_XML1, 'UTF-8');
}

/* ── Date formatter (Indonesian) ── */
function tglID(?string $date, string $default = '-'): string
{
    if (!$date) return $default;
    $ts = strtotime($date);
    if (!$ts) return $default;
    $bln = ['','Januari','Februari','Maret','April','Mei','Juni',
            'Juli','Agustus','September','Oktober','November','Desember'];
    return date('d', $ts) . ' ' . $bln[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}

/* ── Template path ── */
$tplPath = __DIR__ . '/templates/template_panggilan.docx';
if (!file_exists($tplPath)) {
    http_response_code(500);
    die('Template tidak ditemukan: templates/template_panggilan.docx');
}

/* ── Tanggal surat & tanggal panggilan ── */
// issue_date = tanggal surat diterbitkan (hari ini, atau tanggal panggilan kalau ada)
$issueDate       = $panggilan ? tglID($panggilan['tanggal']) : tglID(date('Y-m-d'));
$tanggalPanggilan = $panggilan ? tglID($panggilan['tanggal']) : '-';

/* ── Fill template ── */
try {
    $tpl = new TemplateProcessor($tplPath);

    // Tanggal
    $tpl->setValue('issue_date',       $issueDate);
    $tpl->setValue('tanggal_panggilan', $tanggalPanggilan);

    // Identitas karyawan (di tabel)
    $tpl->setValue('nik',        ss((string)$d['nik']));
    $tpl->setValue('nama',       ss($nama));
    $tpl->setValue('jabatan',    ss($jabatan));
    $tpl->setValue('departemen', ss($departemen));

    // Atasan (Kepada Yth.)
    $tpl->setValue('nama_atasan', ss($d['nama_atasan']));

    // Perihal pelanggaran
    $tpl->setValue('kategori_pelanggaran', ss($d['kategori_pelanggaran']));

    // HR Site (muncul 2x: field Nama + tanda tangan)
    $tpl->setValue('hr_site', ss($d['hr_site']));

    /* ── Output .docx ── */
    $safeName = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string)$d['nik']);
    $suffix   = $panggilanId > 0 ? '_p' . $panggilanId : '';
    $filename = 'Panggilan_' . $safeName . '_' . date('Ymd') . $suffix . '_' . $spId . '.docx';
    $savePath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $filename;

    $tpl->saveAs($savePath);

    header('Content-Description: File Transfer');
    header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($savePath));
    header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
    header('Pragma: public');
    header('Expires: 0');

    ob_end_clean();
    readfile($savePath);
    @unlink($savePath);
    exit;

} catch (Throwable $e) {
    http_response_code(500);
    echo '<h3 style="font-family:sans-serif;color:red">sp_cetak_panggilan Error</h3>';
    echo '<pre>' . htmlspecialchars($e->getMessage()) . "\n\n" . htmlspecialchars($e->getTraceAsString()) . '</pre>';
    echo '<hr><b>Temp dir:</b> ' . sys_get_temp_dir() . ' writable=' . (is_writable(sys_get_temp_dir()) ? 'YES' : 'NO');
    echo '<br><b>Template:</b> ' . $tplPath . ' exists=' . (file_exists($tplPath) ? 'YES' : 'NO');
    echo '<br><b>SP id:</b> ' . $spId . ' | <b>Panggilan id:</b> ' . $panggilanId;
    if ($panggilan) {
        echo '<br><b>Panggilan tanggal:</b> ' . htmlspecialchars($panggilan['tanggal'] ?? '-');
    } else {
        echo '<br><b>Panggilan:</b> tidak ada catatan panggilan untuk SP ini';
    }
}
