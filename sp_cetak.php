<?php
/**
 * sp_cetak.php — Generate & download SP Word document
 */
ini_set('display_errors', '1');
error_reporting(E_ALL);

require __DIR__ . '/auth.php';
require_login();

/* Cek vendor dulu sebelum require */
if (!file_exists(__DIR__ . '/vendor/autoload.php')) {
    http_response_code(500);
    die('<b>Error:</b> vendor/autoload.php tidak ditemukan.<br>Upload folder <b>vendor/</b> ke server terlebih dahulu.');
}
require __DIR__ . '/vendor/autoload.php';

use PhpOffice\PhpWord\TemplateProcessor;

if (!isset($_GET['id'])) { http_response_code(400); die('ID tidak ditemukan.'); }
$id = (int)$_GET['id'];
if ($id < 1)              { http_response_code(400); die('ID tidak valid.'); }

/* ── DB query: pelanggaran ── */
$pdo  = db();
$stmt = $pdo->prepare("SELECT * FROM pelanggaran WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $id]);
$d = $stmt->fetch();
if (!$d) { http_response_code(404); die('Data tidak ditemukan.'); }

/* ── Ambil nama/jabatan/departemen/site dari record pelanggaran ── */
$nama       = ($d['nama']       ?? '') ?: '-';
$jabatan    = ($d['jabatan']    ?? '') ?: '-';
$departemen = ($d['departemen'] ?? '') ?: '-';
$site       = ($d['site']       ?? '') ?: '-';

/* ── Helper: safe string for XML/docx ── */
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
$tplPath = __DIR__ . '/templates/Format_SP_BARU.docx';
if (!file_exists($tplPath)) {
    http_response_code(500);
    die('Template tidak ditemukan: templates/Format_SP_BARU.docx');
}

/* ── Fill template ── */
try {
$tpl = new TemplateProcessor($tplPath);

// Identitas karyawan
$tpl->setValue('no_surat',    ss($d['no_surat']));
$tpl->setValue('nik',         ss((string)$d['nik']));
$tpl->setValue('nama',        ss($nama));
$tpl->setValue('jabatan',     ss($jabatan));
$tpl->setValue('departemen',  ss($departemen));
$tpl->setValue('site',        ss($site));

// Atasan
$tpl->setValue('nama_atasan',    ss($d['nama_atasan']));
$tpl->setValue('jabatan_atasan', ss($d['jabatan_atasan']));

// SP level — template uses "punishment" (full text)
$levelMap = [
    'Lisan'               => 'Surat Teguran Lisan',
    'ST'                  => 'Surat Teguran',
    'SP 1'                => 'Surat Peringatan 1',
    'SP 2'                => 'Surat Peringatan 2',
    'SP 3'                => 'Surat Peringatan 3',
    'SP PERTAMA & TERAKHIR' => 'Surat Peringatan Pertama dan Terakhir',
    'Skorsing'            => 'Skorsing',
    'PHK'                 => 'Pemutusan Hubungan Kerja',
];
$levelFull = $levelMap[$d['level_sp']] ?? $d['level_sp'];
$tpl->setValue('punishment', ss($levelFull));

// Tanggal (Indonesian format)
$tpl->setValue('issue_date', tglID($d['tanggal_pelanggaran']));  // tanggal issue SP
$tpl->setValue('mulai',      tglID($d['tanggal_berlaku']));
$tpl->setValue('berakhir',   tglID($d['tanggal_habis']));

// Masa berlaku
$masa = trim((string)($d['masa_berlaku'] ?? ''));
$tpl->setValue('masa_berlaku', $masa !== '' && $masa !== '0' ? ss($masa) . ' Bulan' : '-');

// Isi pelanggaran
$tpl->setValue('kategori_pelanggaran', ss($d['kategori_pelanggaran']));
$tpl->setValue('keterangan',           ss($d['keterangan']));
$tpl->setValue('pelanggaran',          ss($d['pelanggaran']));
$tpl->setValue('referensi',            ss($d['referensi']));
$tpl->setValue('jam_kejadian',         ss($d['jam_kejadian']));

// Tindakan
$tpl->setValue('tindakan_disiplin',  ss($d['tindakan_disiplin']));

// HR
$tpl->setValue('hr_manager', ss($d['hr_manager']));
$tpl->setValue('hr_site',    ss($d['hr_site']));

// Extra fields that may or may not exist in the template (safe to set, ignored if absent)
$tpl->setValue('pasal',          ss($d['pasal']));
$tpl->setValue('tgl_kejadian',   tglID($d['tgl_kejadian']));
$tpl->setValue('kerusakan',      ss($d['kerusakan']));
$tpl->setValue('nilai_kerusakan',ss($d['nilai_kerusakan']));
$tpl->setValue('tindakan_korektif_atasan', ss($d['tindakan_korektif_atasan']));
$tpl->setValue('catatan',        ss($d['catatan']));

/* ── Output .docx ── */
$safeName  = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string)$d['nik']);
$filename  = 'SP_' . $safeName . '_' . date('Ymd') . '_' . $id . '.docx';
$savePath  = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $filename;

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
    echo '<h3 style="font-family:sans-serif;color:red">sp_cetak Error</h3>';
    echo '<pre>' . htmlspecialchars($e->getMessage()) . "\n\n" . htmlspecialchars($e->getTraceAsString()) . '</pre>';
    echo '<hr><b>Temp dir:</b> ' . sys_get_temp_dir() . ' writable=' . (is_writable(sys_get_temp_dir()) ? 'YES' : 'NO');
    echo '<br><b>Template:</b> ' . $tplPath . ' exists=' . (file_exists($tplPath) ? 'YES' : 'NO');
}
