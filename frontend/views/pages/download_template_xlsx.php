<?php
/**
 * XLSX Ürün İçe Aktarma Şablonu İndir
 */

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

// Kullanıcı rolünü kontrol et
$user_role = $_SESSION['user_role'] ?? 'kullanici';
$is_admin = ($user_role === 'admin');

if (!$is_admin) {
    header('Location: index.php?page=urunler');
    exit;
}

// Basit XLSX dosyası oluştur (ZIP formatında)
$zip_file = tempnam(sys_get_temp_dir(), 'xlsx_');

// ZIP dosyası oluştur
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
<fonts count="1"><font><sz val="11"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font></fonts>
<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>
<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>
<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
<cellXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/></cellXfs>
</styleSheet>';
$zip->addFromString('xl/styles.xml', $styles);

// xl/worksheets/sheet1.xml - Veri ile
$sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
<sheetData>
<row r="1">
<c r="A1" t="inlineStr"><is><t>Ürün Adı</t></is></c>
<c r="B1" t="inlineStr"><is><t>Fiyat</t></is></c>
</row>
<row r="2">
<c r="A2" t="inlineStr"><is><t>Çekirdeğe Çiğ İthal Jumbo</t></is></c>
<c r="B2"><v>120.00</v></c>
</row>
<row r="3">
<c r="A3" t="inlineStr"><is><t>Çekirdeğe Çiğ Yerli Jumbo</t></is></c>
<c r="B3"><v>110.00</v></c>
</row>
<row r="4">
<c r="A4" t="inlineStr"><is><t>Çekirdeğe Çiğ Yerli Ekstra</t></is></c>
<c r="B4"><v>80.00</v></c>
</row>
<row r="5">
<c r="A5" t="inlineStr"><is><t>Antep Fıstığı Ekstra (Kök)</t></is></c>
<c r="B5"><v>1350.00</v></c>
</row>
<row r="6">
<c r="A6" t="inlineStr"><is><t>Antep Fıstığı Ekstra (mikail)</t></is></c>
<c r="B6"><v>1200.00</v></c>
</row>
<row r="7">
<c r="A7" t="inlineStr"><is><t>Kuru Üzüm</t></is></c>
<c r="B7"><v>80.00</v></c>
</row>
<row r="8">
<c r="A8" t="inlineStr"><is><t>Fındık</t></is></c>
<c r="B8"><v>100.00</v></c>
</row>
</sheetData>
</worksheet>';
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
<dcterms:created xsi:type="dcterms:W3CDTF">2024-01-01T00:00:00Z</dcterms:created>
<dcterms:modified xsi:type="dcterms:W3CDTF">2024-01-01T00:00:00Z</dcterms:modified>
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
header('Content-Disposition: attachment; filename="urun_sablonu.xlsx"');
header('Content-Length: ' . filesize($zip_file));
readfile($zip_file);
unlink($zip_file);
exit;
?>
