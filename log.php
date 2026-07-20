<?php
/**
 * log.php — Halaman audit log aktivitas (supervisor only)
 */
declare(strict_types=1);

require __DIR__ . '/auth.php';
require_supervisor();

$me  = current_user();
$pdo = db();

// ── Auto-create tabel jika belum ada (panggil write_log() dummy) ──────────
// write_log() sudah dipaanggil saat login; tapi jaga-jaga saat diakses pertama.
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `activity_log` (
        `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `user_id`    INT UNSIGNED          DEFAULT NULL,
        `user_nama`  VARCHAR(120) NOT NULL DEFAULT '',
        `aksi`       VARCHAR(30)  NOT NULL,
        `detail`     TEXT                  DEFAULT NULL,
        `ip_address` VARCHAR(45)  NOT NULL DEFAULT '',
        `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_aksi` (`aksi`), KEY `idx_user_id` (`user_id`), KEY `idx_created_at` (`created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
} catch (Throwable) {}

// ── Filter params ──────────────────────────────────────────────────────────
$dari       = $_GET['dari']    ?? date('Y-m-d', strtotime('-6 days'));
$sampai     = $_GET['sampai']  ?? date('Y-m-d');
$aksiFilter = $_GET['aksi']    ?? '';
$userFilter = (int)($_GET['user_id'] ?? 0);

$params = [':dari' => $dari . ' 00:00:00', ':sampai' => $sampai . ' 23:59:59'];
$where  = 'WHERE al.created_at BETWEEN :dari AND :sampai';

if ($aksiFilter !== '') {
    $where .= ' AND al.aksi = :aksi';
    $params[':aksi'] = $aksiFilter;
}
if ($userFilter > 0) {
    $where .= ' AND al.user_id = :uid';
    $params[':uid'] = $userFilter;
}

$rows = [];
try {
    $stmt = $pdo->prepare(
        "SELECT al.id, al.user_id, al.user_nama, al.aksi, al.detail, al.ip_address, al.created_at
         FROM activity_log al
         $where
         ORDER BY al.created_at DESC
         LIMIT 1000"
    );
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
} catch (Throwable) {}

// Daftar user untuk dropdown filter
$users = [];
try {
    $users = $pdo->query("SELECT id, nama, username FROM app_user ORDER BY nama, username")->fetchAll();
} catch (Throwable) {}

// ── Export XLSX ────────────────────────────────────────────────────────────
if (isset($_GET['export'])) {
    write_log('admin', "Export XLSX log aktivitas $dari s/d $sampai" . ($aksiFilter ? " – aksi:$aksiFilter" : ''));

    $filename = "log_aktivitas_{$dari}_sd_{$sampai}.xlsx";

    function xe(string $s): string {
        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
    function xlsCell(string $s, int $styleId, int &$row, int &$col): string {
        $c = chr(64 + $col) . $row;
        $col++;
        return "<c r=\"{$c}\" t=\"inlineStr\" s=\"{$styleId}\"><is><t>" . xe($s) . "</t></is></c>";
    }

    $sheetRows = '';
    $r = 1;
    $headers = ['No', 'Waktu', 'User', 'Aksi', 'Detail', 'IP Address'];
    $sheetRows .= "<row r=\"{$r}\">";
    $c = 1;
    foreach ($headers as $h) { $sheetRows .= xlsCell($h, 1, $r, $c); }
    $sheetRows .= "</row>";
    $r++;

    foreach ($rows as $i => $row) {
        $styleId = ($i % 2 === 0) ? 2 : 3;
        $c = 1;
        $sheetRows .= "<row r=\"{$r}\">";
        $sheetRows .= xlsCell((string)($i + 1),           $styleId, $r, $c);
        $sheetRows .= xlsCell($row['created_at'],          $styleId, $r, $c);
        $sheetRows .= xlsCell($row['user_nama'],           $styleId, $r, $c);
        $sheetRows .= xlsCell(strtoupper($row['aksi']),   $styleId, $r, $c);
        $sheetRows .= xlsCell($row['detail'] ?? '',        $styleId, $r, $c);
        $sheetRows .= xlsCell($row['ip_address'],          $styleId, $r, $c);
        $sheetRows .= "</row>";
        $r++;
    }

    $colWidths = '<col min="1" max="1" width="5" customWidth="1"/>
<col min="2" max="2" width="20" customWidth="1"/>
<col min="3" max="3" width="22" customWidth="1"/>
<col min="4" max="4" width="14" customWidth="1"/>
<col min="5" max="5" width="58" customWidth="1"/>
<col min="6" max="6" width="16" customWidth="1"/>';

    $sheet1 = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"
           xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>
<sheetFormatPr defaultRowHeight="15"/>
<cols>' . $colWidths . '</cols>
<sheetData>' . $sheetRows . '</sheetData>
<autoFilter ref="A1:F1"/>
</worksheet>';

    $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
<fonts count="3">
  <font><sz val="10"/><name val="Calibri"/></font>
  <font><sz val="10"/><b/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>
  <font><sz val="10"/><name val="Calibri"/></font>
</fonts>
<fills count="4">
  <fill><patternFill patternType="none"/></fill>
  <fill><patternFill patternType="gray125"/></fill>
  <fill><patternFill patternType="solid"><fgColor rgb="FF1e293b"/></patternFill></fill>
  <fill><patternFill patternType="solid"><fgColor rgb="FFf1f5f9"/></patternFill></fill>
</fills>
<borders count="2">
  <border><left/><right/><top/><bottom/><diagonal/></border>
  <border><left style="thin"><color rgb="FFe2e8f0"/></left><right style="thin"><color rgb="FFe2e8f0"/></right><top style="thin"><color rgb="FFe2e8f0"/></top><bottom style="thin"><color rgb="FFe2e8f0"/></bottom><diagonal/></border>
</borders>
<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
<cellXfs count="4">
  <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"/>
  <xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>
  <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"/>
  <xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1"/>
</cellXfs>
</styleSheet>';

    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
<Default Extension="xml" ContentType="application/xml"/>
<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>';

    $relsMain = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>';

    $relsWb = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>';

    $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"
          xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
<sheets><sheet name="Log Aktivitas" sheetId="1" r:id="rId1"/></sheets>
</workbook>';

    $tmp = tempnam(sys_get_temp_dir(), 'log_xlsx_');
    $zip = new ZipArchive();
    $zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $zip->addFromString('[Content_Types].xml',        $contentTypes);
    $zip->addFromString('_rels/.rels',                 $relsMain);
    $zip->addFromString('xl/workbook.xml',             $workbook);
    $zip->addFromString('xl/_rels/workbook.xml.rels',  $relsWb);
    $zip->addFromString('xl/styles.xml',               $styles);
    $zip->addFromString('xl/worksheets/sheet1.xml',    $sheet1);
    $zip->close();

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($tmp));
    readfile($tmp);
    unlink($tmp);
    exit;
}

// ── Label & warna per aksi ─────────────────────────────────────────────────
$aksiMeta = [
    'login'       => ['icon' => 'fa-right-to-bracket',  'cls' => 'b-login',       'text' => 'Login'],
    'logout'      => ['icon' => 'fa-right-from-bracket', 'cls' => 'b-logout',      'text' => 'Logout'],
    'admin'       => ['icon' => 'fa-shield-halved',      'cls' => 'b-admin',       'text' => 'Admin'],
    'pelanggaran' => ['icon' => 'fa-gavel',              'cls' => 'b-pelanggaran', 'text' => 'Pelanggaran'],
];

$css = @filemtime(__DIR__ . '/assets/style.css') ?: time();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Log Aktivitas · PT JHONLIN BARATAMA</title>
<link rel="icon" type="image/png" href="assets/logo.png">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css?v=<?= $css ?>">
<style>
/* ── Log page layout ── */
.log-wrap { padding: 20px; max-width: 1300px; margin: 0 auto; }

.log-header-row {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 16px;
    flex-wrap: wrap;
}
.log-title {
    font-size: 1.1rem;
    font-weight: 700;
    color: var(--text, #e2e8f0);
    display: flex;
    align-items: center;
    gap: 8px;
    margin-right: auto;
}
.log-title i { color: #6366f1; }

/* Filter bar */
.filter-bar {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    background: var(--card, #1e293b);
    border: 1px solid var(--border, #334155);
    border-radius: 10px;
    padding: 12px 16px;
    margin-bottom: 16px;
}
.filter-bar label {
    font-size: 11px;
    font-weight: 600;
    color: var(--text-muted, #94a3b8);
    text-transform: uppercase;
    letter-spacing: .04em;
    white-space: nowrap;
}
.filter-bar input[type=date],
.filter-bar select {
    border: 1px solid var(--border, #334155);
    border-radius: 6px;
    padding: 6px 10px;
    font-size: 12px;
    font-family: inherit;
    background: var(--bg, #0f172a);
    color: var(--text, #e2e8f0);
    outline: none;
}
.filter-bar input[type=date]:focus,
.filter-bar select:focus { border-color: #6366f1; }
.filter-bar .sep { color: var(--text-muted, #94a3b8); font-size: 12px; }
.btn-filter {
    background: #6366f1;
    color: #fff;
    border: none;
    border-radius: 6px;
    padding: 6px 14px;
    font-size: 12px;
    font-weight: 600;
    font-family: inherit;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 6px;
}
.btn-filter:hover { background: #4f46e5; }
.btn-export {
    background: transparent;
    color: #4ade80;
    border: 1px solid #166534;
    border-radius: 6px;
    padding: 6px 14px;
    font-size: 12px;
    font-weight: 600;
    font-family: inherit;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.btn-export:hover { background: rgba(74,222,128,.08); }
.filter-count {
    font-size: 11px;
    color: var(--text-muted, #94a3b8);
    margin-left: auto;
    white-space: nowrap;
}

/* Table */
.log-table-wrap { overflow-x: auto; border-radius: 10px; border: 1px solid var(--border, #334155); }
.log-table { width: 100%; border-collapse: collapse; font-size: 12px; }
.log-table th {
    text-align: left;
    padding: 9px 12px;
    font-size: 11px;
    font-weight: 600;
    color: var(--text-muted, #94a3b8);
    background: var(--card, #1e293b);
    border-bottom: 2px solid var(--border, #334155);
    white-space: nowrap;
}
.log-table td {
    padding: 8px 12px;
    border-bottom: 1px solid var(--border, #1e293b);
    vertical-align: middle;
    color: var(--text, #e2e8f0);
}
.log-table tbody tr:last-child td { border-bottom: none; }
.log-table tbody tr:hover td { background: rgba(255,255,255,.03); }

/* Badge aksi */
.badge-aksi {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 11px;
    font-weight: 600;
    padding: 3px 9px;
    border-radius: 5px;
    white-space: nowrap;
}
.b-login       { background: #e0e7ff22; color: #a5b4fc; border: 1px solid #4f46e540; }
.b-logout      { background: #f1f5f910; color: #94a3b8; border: 1px solid #33415540; }
.b-admin       { background: #f3e8ff18; color: #c084fc; border: 1px solid #7e22ce40; }
.b-pelanggaran { background: #fee2e215; color: #fca5a5; border: 1px solid #99191940; }

/* Mono cells */
.mono { font-family: 'Courier New', monospace; color: var(--text-muted, #94a3b8); font-size: 11px; }
.detail-cell { max-width: 440px; word-break: break-word; color: var(--text, #cbd5e1); line-height: 1.45; }
.user-cell { font-weight: 600; white-space: nowrap; }

/* Empty state */
.empty-state {
    text-align: center;
    padding: 70px 20px;
    color: var(--text-muted, #64748b);
}
.empty-state i { font-size: 40px; display: block; margin-bottom: 14px; opacity: .5; }

/* Limit notice */
.limit-notice {
    font-size: 11px;
    color: var(--text-muted, #64748b);
    padding: 8px 12px;
    text-align: center;
    border-top: 1px solid var(--border, #1e293b);
}

/* Stat pills */
.stat-pills { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 14px; }
.stat-pill {
    display: flex;
    align-items: center;
    gap: 6px;
    background: var(--card, #1e293b);
    border: 1px solid var(--border, #334155);
    border-radius: 8px;
    padding: 6px 12px;
    font-size: 11px;
    font-weight: 600;
    color: var(--text-muted, #94a3b8);
}
.stat-pill .pill-count { font-size: 14px; font-weight: 700; color: var(--text, #e2e8f0); }

@media (max-width: 768px) {
    .log-wrap { padding: 10px; }
    .filter-bar { flex-direction: column; align-items: stretch; gap: 6px; }
    .filter-bar input, .filter-bar select { width: 100%; box-sizing: border-box; }
    .btn-filter, .btn-export { width: 100%; justify-content: center; }
    .filter-count { margin-left: 0; }
    .detail-cell { max-width: 200px; }
}
</style>
</head>
<body>

<!-- ── Topbar ── -->
<?php
$PAGE_SUBTITLE = 'Log Aktivitas — Audit Trail';
require __DIR__ . '/navbar.php';
?>

<div class="log-wrap">

    <!-- Statistik ringkas -->
    <?php
    $statCounts = array_fill_keys(['login','logout','admin','pelanggaran'], 0);
    foreach ($rows as $r) {
        $k = $r['aksi'];
        if (isset($statCounts[$k])) $statCounts[$k]++;
    }
    ?>
    <div class="stat-pills">
        <?php foreach ($aksiMeta as $ak => $meta): ?>
        <div class="stat-pill">
            <i class="fa-solid <?= $meta['icon'] ?>" style="opacity:.7"></i>
            <span><?= $meta['text'] ?></span>
            <span class="pill-count"><?= $statCounts[$ak] ?></span>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Filter bar -->
    <form method="GET" class="filter-bar">
        <label>Dari</label>
        <input type="date" name="dari" value="<?= htmlspecialchars($dari) ?>">
        <span class="sep">s/d</span>
        <input type="date" name="sampai" value="<?= htmlspecialchars($sampai) ?>">

        <select name="aksi">
            <option value="">Semua aksi</option>
            <?php foreach (array_keys($aksiMeta) as $a): ?>
            <option value="<?= $a ?>" <?= $aksiFilter === $a ? 'selected' : '' ?>>
                <?= $aksiMeta[$a]['text'] ?>
            </option>
            <?php endforeach; ?>
        </select>

        <select name="user_id">
            <option value="0">Semua user</option>
            <?php foreach ($users as $u): ?>
            <option value="<?= $u['id'] ?>" <?= $userFilter === (int)$u['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($u['nama'] ?: $u['username']) ?>
            </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="btn-filter">
            <i class="fa-solid fa-magnifying-glass"></i> Filter
        </button>

        <a href="<?= 'log.php?' . http_build_query([
            'dari'    => $dari,
            'sampai'  => $sampai,
            'aksi'    => $aksiFilter,
            'user_id' => $userFilter,
            'export'  => '1',
        ]) ?>" class="btn-export">
            <i class="fa-solid fa-file-excel"></i> Export XLSX
        </a>

        <span class="filter-count"><?= count($rows) ?> entri</span>
    </form>

    <!-- Tabel log -->
    <div class="log-table-wrap">
        <?php if (empty($rows)): ?>
        <div class="empty-state">
            <i class="fa-solid fa-shield-halved"></i>
            <p>Tidak ada log pada rentang tanggal ini</p>
        </div>
        <?php else: ?>
        <table class="log-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Waktu</th>
                    <th>User</th>
                    <th>Aksi</th>
                    <th>Detail</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $i => $r):
                    $meta = $aksiMeta[$r['aksi']] ?? ['icon' => 'fa-circle', 'cls' => 'b-logout', 'text' => $r['aksi']];
                ?>
                <tr>
                    <td class="mono"><?= $i + 1 ?></td>
                    <td class="mono" style="white-space:nowrap">
                        <?= htmlspecialchars(date('d/m/y H:i:s', strtotime($r['created_at']))) ?>
                    </td>
                    <td class="user-cell"><?= htmlspecialchars($r['user_nama']) ?></td>
                    <td>
                        <span class="badge-aksi <?= $meta['cls'] ?>">
                            <i class="fa-solid <?= $meta['icon'] ?>"></i>
                            <?= $meta['text'] ?>
                        </span>
                    </td>
                    <td class="detail-cell"><?= htmlspecialchars($r['detail'] ?? '') ?></td>
                    <td class="mono"><?= htmlspecialchars($r['ip_address']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php if (count($rows) >= 1000): ?>
        <p class="limit-notice">
            <i class="fa-solid fa-circle-info"></i>
            Hasil dibatasi 1.000 entri terbaru. Persempit rentang tanggal untuk melihat lebih detail.
        </p>
        <?php endif; ?>
        <?php endif; ?>
    </div>

</div>

<footer class="foot">
    <div><b>PT JHONLIN BARATAMA</b> · Log Aktivitas</div>
    <div class="dev">Dikembangkan oleh: <b>Mursalim AK</b> — Supervisor HR Operation</div>
</footer>
<script src="assets/autologout.js"></script>
</body>
</html>
