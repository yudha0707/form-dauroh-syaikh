<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

if (!is_admin_logged_in()) {
    header('Location: admin.php');
    exit;
}

$pdo = get_db();
$status = clean_text($_GET['status'] ?? 'all', 20);

$sql = 'SELECT * FROM registrations WHERE 1=1';
if ($status === 'checked_in') {
    $sql .= ' AND checked_in = 1';
} elseif ($status === 'pending') {
    $sql .= ' AND checked_in = 0';
}
$sql .= ' ORDER BY id ASC';

$rows = $pdo->query($sql)->fetchAll();

function xml_esc(string $str): string
{
    return htmlspecialchars($str, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function col_letter(int $index): string
{
    $letter = '';
    while ($index >= 0) {
        $letter = chr(($index % 26) + 65) . $letter;
        $index = intdiv($index, 26) - 1;
    }
    return $letter;
}

$headers = [
    'No',
    'Kode Registrasi',
    'Nama Lengkap',
    'Nomor WA Aktif',
    'Jenis Pendaftaran',
    'Alamat Lengkap',
    'Tempat Mengajar',
    'Nama Pesantren',
    'Nama Yayasan',
    'Konfirmasi Izin Pribadi',
    'Bahasa Arab Aktif & Pasif',
    'Siap Ikuti Sampai Selesai',
    'Siap Disiplin & Taat Tata Tertib',
    'Status Kehadiran',
    'Waktu Check-in',
    'Waktu Mendaftar',
];

$colWidths = [6, 18, 28, 18, 20, 36, 26, 26, 26, 28, 22, 22, 24, 16, 20, 20];

$sheetRowsXml = '';
// Title banner row
$sheetRowsXml .= '<row r="1" ht="26" customHeight="1">'
    . '<c r="A1" t="inlineStr" s="2"><is><t>' . xml_esc('DATA PENDAFTAR DAUROH KITAB SYAIKH DR. AMIN AL ANSHORI') . '</t></is></c>'
    . '</row>';

// Export timestamp row
$sheetRowsXml .= '<row r="2" ht="18" customHeight="1">'
    . '<c r="A2" t="inlineStr" s="3"><is><t>' . xml_esc('Diekspor pada: ' . date('d-m-Y H:i:s') . ' WIB | Total Data: ' . count($rows)) . '</t></is></c>'
    . '</row>';

// Header row (row 4)
$sheetRowsXml .= '<row r="4" ht="24" customHeight="1">';
foreach ($headers as $ci => $h) {
    $ref = col_letter($ci) . '4';
    $sheetRowsXml .= '<c r="' . $ref . '" t="inlineStr" s="1"><is><t>' . xml_esc($h) . '</t></is></c>';
}
$sheetRowsXml .= '</row>';

$rowNum = 5;
foreach ($rows as $idx => $r) {
    $values = [
        (string) ($idx + 1),
        (string) $r['reg_code'],
        (string) $r['nama_lengkap'],
        (string) $r['no_wa'],
        ((string) ($r['registration_type'] ?? 'utusan_lembaga') === 'pribadi') ? 'Pribadi' : 'Utusan Lembaga',
        (string) $r['alamat_lengkap'],
        (string) $r['tempat_mengajar'],
        (string) $r['nama_pesantren'],
        (string) $r['nama_yayasan'],
        ((int) ($r['konfirmasi_izin_pribadi'] ?? 0) === 1) ? 'Ya' : 'Tidak',
        ((int) $r['konfirmasi_bahasa'] === 1) ? 'Ya' : 'Tidak',
        ((int) $r['konfirmasi_selesai'] === 1) ? 'Ya' : 'Tidak',
        ((int) $r['konfirmasi_disiplin'] === 1) ? 'Ya' : 'Tidak',
        ((int) $r['checked_in'] === 1) ? 'Hadir' : 'Belum Hadir',
        (string) ($r['checked_in_at'] ?? '-'),
        (string) $r['created_at'],
    ];

    $sheetRowsXml .= '<row r="' . $rowNum . '">';
    foreach ($values as $ci => $val) {
        $ref = col_letter($ci) . $rowNum;
        if ($ci === 0) {
            $sheetRowsXml .= '<c r="' . $ref . '" s="4"><v>' . (int) $val . '</v></c>';
        } else {
            $sheetRowsXml .= '<c r="' . $ref . '" t="inlineStr" s="4"><is><t>' . xml_esc($val) . '</t></is></c>';
        }
    }
    $sheetRowsXml .= '</row>';
    $rowNum++;
}

$colsXml = '<cols>';
foreach ($colWidths as $i => $w) {
    $colIdx = $i + 1;
    $colsXml .= '<col min="' . $colIdx . '" max="' . $colIdx . '" width="' . $w . '" customWidth="1"/>';
}
$colsXml .= '</cols>';

$sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
    . $colsXml
    . '<sheetData>' . $sheetRowsXml . '</sheetData>'
    . '<mergeCells count="2">'
    . '<mergeCell ref="A1:P1"/>'
    . '<mergeCell ref="A2:P2"/>'
    . '</mergeCells>'
    . '</worksheet>';

$stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
    . '<fonts count="4">'
    . '<font><sz val="11"/><name val="Calibri"/></font>'
    . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
    . '<font><b/><sz val="13"/><color rgb="FF144532"/><name val="Calibri"/></font>'
    . '<font><i/><sz val="10"/><color rgb="FF4A5952"/><name val="Calibri"/></font>'
    . '</fonts>'
    . '<fills count="3">'
    . '<fill><patternFill patternType="none"/></fill>'
    . '<fill><patternFill patternType="gray125"/></fill>'
    . '<fill><patternFill patternType="solid"><fgColor rgb="FF144532"/><bgColor indexed="64"/></patternFill></fill>'
    . '</fills>'
    . '<borders count="2">'
    . '<border><left/><right/><top/><bottom/><diagonal/></border>'
    . '<border>'
    . '<left style="thin"><color rgb="FFD6CEBE"/></left>'
    . '<right style="thin"><color rgb="FFD6CEBE"/></right>'
    . '<top style="thin"><color rgb="FFD6CEBE"/></top>'
    . '<bottom style="thin"><color rgb="FFD6CEBE"/></bottom>'
    . '<diagonal/>'
    . '</border>'
    . '</borders>'
    . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
    . '<cellXfs count="5">'
    . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
    . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="center" wrapText="1"/></xf>'
    . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center" horizontal="left"/></xf>'
    . '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center" horizontal="left"/></xf>'
    . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'
    . '</cellXfs>'
    . '</styleSheet>';

$contentTypesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
    . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
    . '<Default Extension="xml" ContentType="application/xml"/>'
    . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
    . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
    . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
    . '</Types>';

$relsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
    . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
    . '</Relationships>';

$workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
    . '<sheets><sheet name="Pendaftar Dauroh" sheetId="1" r:id="rId1"/></sheets>'
    . '</workbook>';

$workbookRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
    . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
    . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
    . '</Relationships>';

$tmpFile = tempnam(sys_get_temp_dir(), 'dauroh_xlsx_');
$zip = new ZipArchive();
if ($zip->open($tmpFile, ZipArchive::OVERWRITE) !== true) {
    http_response_code(500);
    echo 'Gagal membuat file Excel.';
    exit;
}

$zip->addFromString('[Content_Types].xml', $contentTypesXml);
$zip->addFromString('_rels/.rels', $relsXml);
$zip->addFromString('xl/workbook.xml', $workbookXml);
$zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRelsXml);
$zip->addFromString('xl/styles.xml', $stylesXml);
$zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
$zip->close();

$filename = 'pendaftar-dauroh-syaikh-' . date('Ymd-His') . '.xlsx';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . filesize($tmpFile));
header('Cache-Control: no-store, no-cache, must-revalidate');

readfile($tmpFile);
@unlink($tmpFile);
exit;
