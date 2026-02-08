<?php
/**
 * Ürünleri Excel (XLSX) Formatında İndir
 */

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

// Sadece admin erişebilir
$user_role = $_SESSION['user_role'] ?? 'kullanici';
if ($user_role !== 'admin') {
    header('Location: index.php?page=urunler');
    exit;
}

require_once __DIR__ . '/../../../config/database.php';

// Tüm ürünleri getir
try {
    $stmt = $pdo->query("
        SELECT u.id, u.ad, u.fiyat, u.aciklama, u.kategori_id, k.ad as kategori_ad, 
               u.barkod, u.satin_alma_fiyati, u.stok, u.olusturma_tarihi, u.guncelleme_tarihi
        FROM urunler u 
        LEFT JOIN kategoriler k ON u.kategori_id = k.id 
        WHERE u.aktif = 1
        ORDER BY u.ad ASC
    ");
    $urunler = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Ürünler yüklenemedi: " . $e->getMessage());
}

// XLSX dosyası oluştur (ZIP formatında)
$zip_file = tempnam(sys_get_temp_dir(), 'xlsx_');
$zip = new \ZipArchive();
$zip->open($zip_file, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);

// [Content_Types].xml
$content_types = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
<Default Extension="xml" ContentType="application/xml"/>
<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
<Override PartName="/xl/theme/theme1.xml" ContentType="application/vnd.openxmlformats-officedocument.theme+xml"/>
<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>
<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.custom-properties+xml"/>
</Types>';
$zip->addFromString('[Content_Types].xml', $content_types);

// _rels/.rels
$rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>
<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>
</Relationships>';
$zip->addFromString('_rels/.rels', $rels);

// xl/_rels/workbook.xml.rels
$workbook_rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/theme" Target="theme/theme1.xml"/>
<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>';
$zip->addFromString('xl/_rels/workbook.xml.rels', $workbook_rels);

// xl/workbook.xml
$workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
<sheets>
<sheet name="Ürünler" sheetId="1" r:id="rId1"/>
</sheets>
</workbook>';
$zip->addFromString('xl/workbook.xml', $workbook);

// xl/styles.xml
$styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
<fonts count="2">
<font><sz val="11"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>
<font><sz val="11"/><bold/><color rgb="FFFFFF"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>
</fonts>
<fills count="3">
<fill><patternFill patternType="none"/></fill>
<fill><patternFill patternType="gray125"/></fill>
<fill><patternFill patternType="solid"><fgColor rgb="4472C4"/></patternFill></fill>
</fills>
<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>
<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
<cellXfs count="2">
<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>
</cellXfs>
</styleSheet>';
$zip->addFromString('xl/styles.xml', $styles);

// xl/worksheets/sheet1.xml - Veri ile
$sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
<sheetData>';

// Header satırı
$sheet .= '<row r="1">';
$headers = ['ID', 'Ürün Adı', 'Kategori', 'Fiyat', 'Satın Alma Fiyatı', 'Stok', 'Barkod', 'Açıklama'];
$cols = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
foreach ($headers as $idx => $header) {
    $sheet .= '<c r="' . $cols[$idx] . '1" t="inlineStr" s="1"><is><t>' . htmlspecialchars($header) . '</t></is></c>';
}
$sheet .= '</row>';

// Veri satırları
$row_num = 2;
foreach ($urunler as $urun) {
    $sheet .= '<row r="' . $row_num . '">';
    
    // ID
    $sheet .= '<c r="A' . $row_num . '"><v>' . $urun['id'] . '</v></c>';
    
    // Ürün Adı
    $sheet .= '<c r="B' . $row_num . '" t="inlineStr"><is><t>' . htmlspecialchars($urun['ad']) . '</t></is></c>';
    
    // Kategori
    $sheet .= '<c r="C' . $row_num . '" t="inlineStr"><is><t>' . htmlspecialchars($urun['kategori_ad'] ?? '') . '</t></is></c>';
    
    // Fiyat
    $sheet .= '<c r="D' . $row_num . '"><v>' . number_format($urun['fiyat'], 2, '.', '') . '</v></c>';
    
    // Satın Alma Fiyatı
    $sheet .= '<c r="E' . $row_num . '"><v>' . number_format($urun['satin_alma_fiyati'] ?? 0, 2, '.', '') . '</v></c>';
    
    // Stok
    $sheet .= '<c r="F' . $row_num . '"><v>' . ($urun['stok'] ?? 0) . '</v></c>';
    
    // Barkod
    $sheet .= '<c r="G' . $row_num . '" t="inlineStr"><is><t>' . htmlspecialchars($urun['barkod'] ?? '') . '</t></is></c>';
    
    // Açıklama
    $sheet .= '<c r="H' . $row_num . '" t="inlineStr"><is><t>' . htmlspecialchars($urun['aciklama'] ?? '') . '</t></is></c>';
    
    $sheet .= '</row>';
    $row_num++;
}

$sheet .= '</sheetData></worksheet>';
$zip->addFromString('xl/worksheets/sheet1.xml', $sheet);

// xl/theme/theme1.xml
$theme = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<a:theme xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" name="Office Theme">
<a:themeElements>
<a:clrScheme name="Office"><a:dk1><a:srgbClr val="000000"/></a:dk1><a:lt1><a:srgbClr val="FFFFFF"/></a:lt1></a:clrScheme>
</a:themeElements>
</a:theme>';
$zip->addFromString('xl/theme/theme1.xml', $theme);

// docProps/core.xml
$core = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/officeDocument/2006/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:dcmitype="http://purl.org/dc/dcmitype/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">
<dc:creator>Hicret Kuruyemiş</dc:creator>
<cp:lastModifiedBy>Hicret Kuruyemiş</cp:lastModifiedBy>
<dcterms:created xsi:type="dcterms:W3CDTF">' . date('Y-m-d\TH:i:s\Z') . '</dcterms:created>
<dcterms:modified xsi:type="dcterms:W3CDTF">' . date('Y-m-d\TH:i:s\Z') . '</dcterms:modified>
</cp:coreProperties>';
$zip->addFromString('docProps/core.xml', $core);

// docProps/app.xml
$app = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties" xmlns:vt="http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes">
<TotalTime>0</TotalTime>
<Application>Hicret Kuruyemiş</Application>
</Properties>';
$zip->addFromString('docProps/app.xml', $app);

$zip->close();

// Dosyayı indir
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="urunler_' . date('Y-m-d_H-i-s') . '.xlsx"');
header('Content-Length: ' . filesize($zip_file));
readfile($zip_file);
unlink($zip_file);
exit;
?>
