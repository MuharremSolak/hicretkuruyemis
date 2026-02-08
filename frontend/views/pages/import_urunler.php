<?php
/**
 * Ürünleri XLS (Excel) ile İçe Aktarma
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

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../libs/SimpleXLS.php';

use Shuchkin\SimpleXLS;

/**
 * Türkçe karakterleri normalize ederek sütun başlığı anahtarı oluşturur
 */
function normalizeHeaderLabel(string $label): string {
    $label = strtolower(trim($label));
    $replacements = [
        'ı' => 'i',
        'ğ' => 'g',
        'ü' => 'u',
        'ş' => 's',
        'ö' => 'o',
        'ç' => 'c',
        'â' => 'a',
        'î' => 'i',
        'û' => 'u'
    ];
    $label = strtr($label, $replacements);
    $label = preg_replace('/[^a-z0-9]+/', '', $label);
    return $label;
}

/**
 * Başlık satırını kullanarak içe aktarma sütun haritasını oluşturur
 */
function buildImportColumnMap(array $headerRow): array {
    $aliases = [
        'sirano' => 'ignore',
        'sira' => 'ignore',
        'siranoo' => 'ignore',
        'urunadi' => 'ad',
        'urunad' => 'ad',
        'urunadiaciklama' => 'ad',
        'urun' => 'ad',
        'urunismi' => 'ad',
        'kategori' => 'kategori',
        'kategoriadi' => 'kategori',
        'kategoriad' => 'kategori',
        'kategoriler' => 'kategori',
        'fiyat' => 'fiyat',
        'satisfiyati' => 'fiyat',
        'satisfiyati' => 'fiyat',
        'satinalmafiyati' => 'satin_alma_fiyati',
        'maliyet' => 'satin_alma_fiyati',
        'alissatisi' => 'satin_alma_fiyati',
        'satinalim' => 'satin_alma_fiyati',
        'stok' => 'stok',
        'stokmiktari' => 'stok',
        'barkod' => 'barkod',
        'urunbarkodu' => 'barkod',
        'aciklama' => 'aciklama',
        'urunaciklama' => 'aciklama',
        'notlar' => 'aciklama'
    ];
    
    $map = [];
    foreach ($headerRow as $index => $header) {
        $key = normalizeHeaderLabel((string)$header);
        if (isset($aliases[$key])) {
            $map[$aliases[$key]] = $index;
        }
    }
    
    return $map;
}

/**
 * Satır verisinden kolon haritasına göre değer döndürür
 */
function getImportValue(array $row, array $columnMap, string $key, $default = '') {
    if (isset($columnMap[$key])) {
        $index = $columnMap[$key];
        return $row[$index] ?? $default;
    }
    
    return $default;
}

/**
 * Excel şablonundaki formatlı fiyat değerini numeriğe çevirir
 */
function normalizePriceValue(string $value): float {
    $value = trim(str_replace(['₺', ' '], '', $value));
    
    if ($value === '') {
        return 0.0;
    }
    
    $commaPos = strrpos($value, ',');
    $dotPos = strrpos($value, '.');
    
    if ($commaPos !== false && $dotPos !== false) {
        if ($commaPos > $dotPos) {
            $value = str_replace('.', '', $value);
            $value = str_replace(',', '.', $value);
        } else {
            $value = str_replace(',', '', $value);
        }
    } elseif ($commaPos !== false) {
        $value = str_replace(',', '.', $value);
    }
    
    return floatval($value);
}

/**
 * Excel'den gelen HTML içeriğini UTF-8'e normalize eder
 */
function normalizeExcelHtmlContent(string $content): string {
    $bom = substr($content, 0, 2);
    
    if ($bom === "\xFF\xFE") {
        $content = convertEncodingSafely($content, 'UTF-16LE', 'UTF-8');
    } elseif ($bom === "\xFE\xFF") {
        $content = convertEncodingSafely($content, 'UTF-16BE', 'UTF-8');
    } elseif (substr($content, 0, 3) === "\xEF\xBB\xBF") {
        $content = substr($content, 3);
    }

    if (strpos($content, "\x00") !== false) {
        $converted = convertEncodingSafely($content, 'UTF-16LE', 'UTF-8');
        if ($converted !== $content) {
            $content = $converted;
        }
    }
    
    return $content;
}

function convertEncodingSafely(string $content, string $from, string $to): string {
    if (function_exists('mb_convert_encoding')) {
        return mb_convert_encoding($content, $to, $from);
    }
    
    if (function_exists('iconv')) {
        $converted = iconv($from, $to . '//IGNORE', $content);
        if ($converted !== false) {
            return $converted;
        }
    }
    
    return $content;
}

function isBinaryXlsContent(string $content): bool {
    return substr($content, 0, 8) === "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1";
}

function looksLikeCsvContent(string $content): bool {
    $content = normalizeExcelHtmlContent($content);
    $lines = preg_split("/\r\n|\n|\r/", $content);
    $checked = 0;
    foreach ($lines as $line) {
        $line = trim((string)$line);
        if ($line === '') {
            continue;
        }
        $checked++;
        if (strpos($line, ';') !== false || strpos($line, ',') !== false || strpos($line, "\t") !== false) {
            return true;
        }
        if ($checked >= 5) {
            break;
        }
    }
    return false;
}

/**
 * HTML tabloyu satır matrisine dönüştürür
 *
 * @throws RuntimeException
 */
function parseHtmlTableRows(string $content): array {
    $content = normalizeExcelHtmlContent($content);
    
    libxml_use_internal_errors(true);
    $dom = new DOMDocument();
    $loaded = $dom->loadHTML('<?xml encoding="UTF-8">' . $content, LIBXML_NOERROR | LIBXML_NOWARNING);
    libxml_clear_errors();
    libxml_use_internal_errors(false);
    
    if (!$loaded) {
        throw new RuntimeException('XLS dosyası HTML tabloya dönüştürülemedi');
    }
    
    $tables = $dom->getElementsByTagName('table');
    if ($tables->length === 0) {
        throw new RuntimeException('Dosyada tablo bulunamadı. Lütfen şablonu kullanın.');
    }
    
    foreach ($tables as $table) {
        $rows = [];
        $trs = $table->getElementsByTagName('tr');
        foreach ($trs as $tr) {
            $rowData = [];
            foreach ($tr->childNodes as $cell) {
                if ($cell->nodeType === XML_ELEMENT_NODE) {
                    $tag = strtolower($cell->nodeName);
                    if ($tag === 'td' || $tag === 'th') {
                        $value = trim(preg_replace('/\s+/', ' ', $cell->textContent));
                        $rowData[] = $value;
                    }
                }
            }
            if (!empty(array_filter($rowData, function ($value) {
                return $value !== '' && $value !== null;
            }))) {
                $rows[] = $rowData;
            }
        }
        if (count($rows) >= 2) {
            return $rows;
        }
    }
    
    throw new RuntimeException('Dosyada tablo bulunamadı. Lütfen şablonu kullanın.');
}

/**
 * İçeriği satırlara dönüştürür (binary/HTML destekli)
 *
 * @throws RuntimeException
 */
function extractRowsFromUploadedFile(string $content, array &$debug_info): array {
    if (isBinaryXlsContent($content)) {
        $debug_info[] = 'Dosya formatı: Binary XLS';
        require_once __DIR__ . '/../../../libs/SimpleXLS.php';
        if ($xls = SimpleXLS::parseData($content)) {
            return $xls->rows();
        }
        throw new RuntimeException('XLS dosyası okunamadı: ' . SimpleXLS::parseError());
    }
    
    $debug_info[] = 'Dosya formatı: HTML tablo';
    return parseHtmlTableRows($content);
}

/**
 * CSV içeriğini satır matrisine dönüştürür
 *
 * @throws RuntimeException
 */
function parseCsvRows(string $content, array &$debug_info, string $delimiter = ';'): array {
    $content = normalizeExcelHtmlContent($content);
    $debug_info[] = 'CSV delimiter: ' . $delimiter;

    $rows = [];
    $fp = fopen('php://temp', 'r+');
    if ($fp === false) {
        throw new RuntimeException('CSV geçici bellek açılamadı');
    }
    fwrite($fp, $content);
    rewind($fp);

    while (($data = fgetcsv($fp, 0, $delimiter)) !== false) {
        if (!empty(array_filter($data, function ($value) {
            return $value !== null && trim((string)$value) !== '';
        }))) {
            $rows[] = $data;
        }
    }

    fclose($fp);

    if (count($rows) < 2) {
        throw new RuntimeException('CSV dosyasında yeterli satır bulunamadı. Başlık satırı gerekli.');
    }

    return $rows;
}

/**
 * Satırları veritabanına aktarır
 *
 * @throws RuntimeException
 */
function processImportedRows(array $rows, array $kategoriler, PDO $pdo, array &$import_results, string &$success, string &$error): void {
    if (count($rows) < 2) {
        throw new RuntimeException('En az bir veri satırı bulunmalı');
    }
    
    $headerRow = $rows[0];
    $column_map = buildImportColumnMap($headerRow);
    $import_results = [];
    $success_count = 0;
    $error_count = 0;
    
    foreach ($rows as $row_index => $row) {
        if ($row_index === 0) {
            continue;
        }
        
        if (!array_filter($row, function ($value) {
            return $value !== null && $value !== '';
        })) {
            continue;
        }
        
        $excel_row_number = $row_index + 1;
        $ad_raw = trim((string)getImportValue($row, $column_map, 'ad', $row[1] ?? ''));
        $fiyat_raw = trim((string)getImportValue($row, $column_map, 'fiyat', $row[3] ?? ''));
        
        if ($ad_raw === '' || $fiyat_raw === '') {
            $import_results[] = [
                'row' => $excel_row_number,
                'ad' => $ad_raw ?: '-',
                'status' => 'warning',
                'message' => 'Ürün adı ve fiyat zorunludur'
            ];
            $error_count++;
            continue;
        }
        
        $kategori_ad = trim((string)getImportValue($row, $column_map, 'kategori', $row[2] ?? ''));
        $fiyat = normalizePriceValue($fiyat_raw);
        $satin_alma_fiyati = normalizePriceValue((string)getImportValue($row, $column_map, 'satin_alma_fiyati', $row[4] ?? '0'));
        $stok = intval(getImportValue($row, $column_map, 'stok', 0));
        $barkod = trim((string)getImportValue($row, $column_map, 'barkod', $row[6] ?? ''));
        $aciklama = trim((string)getImportValue($row, $column_map, 'aciklama', $row[7] ?? ''));
        
        $kategori_id = 0;
        if ($kategori_ad !== '') {
            foreach ($kategoriler as $kat) {
                if (strtolower($kat['ad']) === strtolower($kategori_ad)) {
                    $kategori_id = $kat['id'];
                    break;
                }
            }
        }
        
        if ($kategori_id === 0 && !empty($kategoriler)) {
            $kategori_id = $kategoriler[0]['id'];
        }
        
        if (!empty($ad_raw) && $fiyat > 0) {
            try {
                $stmt = $pdo->prepare("INSERT INTO urunler (ad, aciklama, kategori_id, fiyat, satin_alma_fiyati, stok, barkod) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$ad_raw, $aciklama, $kategori_id, $fiyat, $satin_alma_fiyati, $stok, $barkod]);
                
                $import_results[] = [
                    'row' => $excel_row_number,
                    'ad' => $ad_raw,
                    'status' => 'success',
                    'message' => 'Başarıyla eklendi'
                ];
                $success_count++;
            } catch (PDOException $e) {
                $import_results[] = [
                    'row' => $excel_row_number,
                    'ad' => $ad_raw,
                    'status' => 'error',
                    'message' => 'Veritabanı hatası: ' . $e->getMessage()
                ];
                $error_count++;
            }
        } else {
            $import_results[] = [
                'row' => $excel_row_number,
                'ad' => $ad_raw,
                'status' => 'warning',
                'message' => 'Geçerli bir fiyat girin'
            ];
            $error_count++;
        }
    }
    
    if ($success_count > 0) {
        $success = "$success_count ürün başarıyla içe aktarıldı!";
    }
    if ($error_count > 0) {
        $error = "$error_count satırda sorun tespit edildi.";
    }
}

// Kategorileri getir
$kategoriler = [];
try {
    $stmt = $pdo->query("SELECT * FROM kategoriler WHERE aktif = 1 ORDER BY ad ASC");
    $kategoriler = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Kategoriler yüklenemedi: " . $e->getMessage();
}

$success = '';
$error = '';
$import_results = [];
$debug_info = [];

// Excel (XLS) dosyası yükleme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['import_file'])) {
    $file = $_FILES['import_file'];
    
    $debug_info[] = "Dosya adı: " . $file['name'];
    $debug_info[] = "Dosya boyutu: " . $file['size'];
    $debug_info[] = "Dosya hatası: " . $file['error'];
    
    if ($file['error'] === UPLOAD_ERR_OK) {
        $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $debug_info[] = "Dosya uzantısı: " . $file_extension;

        if ($file_extension === 'xls' || $file_extension === 'csv') {
            try {
                $content = file_get_contents($file['tmp_name']);
                if ($content === false) {
                    throw new RuntimeException('Dosya içeriği okunamadı');
                }

                if ($file_extension === 'csv' || (!isBinaryXlsContent($content) && looksLikeCsvContent($content))) {
                    $debug_info[] = 'Dosya formatı: CSV';
                    $rows = parseCsvRows($content, $debug_info, ';');
                } else {
                    $rows = extractRowsFromUploadedFile($content, $debug_info);
                }
                $debug_info[] = 'Toplam satır: ' . count($rows);

                processImportedRows($rows, $kategoriler, $pdo, $import_results, $success, $error);
            } catch (Exception $e) {
                $error = "Dosya işlenirken hata: " . $e->getMessage();
            }
        } else {
            $error = "Sadece .xls (Excel 97-2003) ve .csv dosyaları kabul edilir.";
        }
    } else {
        $error = "Dosya yükleme hatası: " . $file['error'];
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ürünleri İçe Aktar - Hicret Kuruyemiş</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        body { 
            font-family: 'Inter', sans-serif;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        main { margin-left: 18rem; }
        
        @media (max-width: 1024px) {
            main {
                margin-left: 0;
                padding-top: 80px;
            }
        }
    </style>
</head>
<body class="bg-gray-50">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <main class="min-h-screen">
        <header class="bg-gradient-to-r from-white to-blue-50 border-b border-gray-200 sticky top-0 z-40 shadow-sm">
            <div class="px-6 lg:px-12 py-6">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-xl flex items-center justify-center shadow-lg shadow-blue-500/30">
                            <i class="fas fa-file-import text-white"></i>
                        </div>
                        <div>
                            <h1 class="text-2xl font-bold text-gray-900">Ürünleri İçe Aktar</h1>
                            <p class="text-gray-500 text-xs">XLS (Excel) dosyasından ürünleri toplu olarak yükleyin</p>
                        </div>
                    </div>
                    <a href="urunler" class="bg-gray-200 hover:bg-gray-300 text-gray-900 px-5 py-2.5 rounded-xl font-semibold text-sm transition-all flex items-center gap-2">
                        <i class="fas fa-arrow-left"></i>
                        Geri Dön
                    </a>
                </div>
            </div>
        </header>

        <div class="px-6 lg:px-12 py-8">
            <!-- Debug Bilgisi -->
            <?php if (!empty($debug_info)): ?>
                <div class="mb-6 bg-gray-100 border-l-4 border-gray-500 text-gray-700 p-4 rounded-lg">
                    <h3 class="font-bold mb-2">🔍 Debug Bilgisi:</h3>
                    <div class="text-xs font-mono bg-white p-3 rounded border border-gray-300 max-h-64 overflow-y-auto">
                        <?php foreach ($debug_info as $info): ?>
                            <div><?php echo htmlspecialchars($info); ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Başarı Mesajı -->
            <?php if (!empty($success)): ?>
                <div class="mb-6 bg-green-50 border-l-4 border-green-500 text-green-700 p-4 rounded-lg flex items-start">
                    <i class="fas fa-check-circle w-5 h-5 mr-3 flex-shrink-0 mt-0.5"></i>
                    <span class="text-sm"><?php echo htmlspecialchars($success); ?></span>
                </div>
            <?php endif; ?>

            <!-- Hata Mesajı -->
            <?php if (!empty($error)): ?>
                <div class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded-lg flex items-start">
                    <i class="fas fa-exclamation-circle w-5 h-5 mr-3 flex-shrink-0 mt-0.5"></i>
                    <span class="text-sm"><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Sol Taraf: Yükleme Formu -->
                <div class="lg:col-span-1">
                    <div class="bg-white rounded-2xl shadow-lg border border-gray-200 p-6 sticky top-24">
                        <h2 class="text-lg font-bold text-gray-900 mb-6 flex items-center gap-2">
                            <i class="fas fa-upload text-blue-600"></i>
                            Dosya Yükle
                        </h2>

                        <form method="POST" enctype="multipart/form-data" class="space-y-4">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-3">
                                    XLS (Excel) Dosyası *
                                </label>
                                <div class="relative">
                                    <input 
                                        type="file" 
                                        name="import_file" 
                                        accept=".xls,.csv"
                                        required
                                        class="hidden"
                                        id="fileInput"
                                        onchange="updateFileName(this)"
                                    >
                                    <label for="fileInput" class="block w-full px-4 py-3 border-2 border-dashed border-blue-300 rounded-lg bg-blue-50 hover:bg-blue-100 cursor-pointer transition-all text-center">
                                        <i class="fas fa-cloud-upload-alt text-blue-600 text-2xl mb-2"></i>
                                        <p class="text-sm font-medium text-blue-700">Dosya seçmek için tıklayın</p>
                                        <p class="text-xs text-blue-600 mt-1">.xls veya .csv</p>
                                    </label>
                                    <p class="text-xs text-gray-500 mt-2" id="fileName">Dosya seçilmedi</p>
                                </div>
                            </div>

                            <button 
                                type="submit" 
                                class="w-full bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white py-3 rounded-lg font-semibold shadow-lg shadow-blue-500/30 hover:shadow-xl hover:shadow-blue-500/50 transition-all duration-200 flex items-center justify-center gap-2"
                            >
                                <i class="fas fa-upload"></i>
                                Yükle
                            </button>
                        </form>

                        <!-- Bilgi Kutusu -->
                        <div class="mt-6 p-4 bg-blue-50 rounded-lg border border-blue-200">
                            <h3 class="text-sm font-semibold text-blue-900 mb-3 flex items-center gap-2">
                                <i class="fas fa-info-circle"></i>
                                Dosya Formatı
                            </h3>
                            <p class="text-xs text-blue-800 mb-3">Sütunlar (başlık satırı gerekli):</p>
                            <div class="text-xs text-blue-700 space-y-1 font-mono bg-white p-2 rounded border border-blue-200">
                                <div><strong>Sıra No | Ürün Adı | Kategori | Fiyat | Satın Alma Fiyatı | Stok | Barkod | Açıklama</strong></div>
                                <div class="text-[11px] text-blue-500">İlk sütun (Sıra No) sadece sıra içindir, içe aktarma bu alanı dikkate almaz.</div>
                                <div><strong>Örnek:</strong></div>
                                <div>1 | Antep Fıstığı | Çerezler | 300 | 250 | 50 | 123456 | Kaliteli ürün</div>
                                <div>2 | Kuru Üzüm | Kurutulmuş Meyveler | 150 | 120 | 25 | 789012 | Doğal ürün</div>
                            </div>
                        </div>

                        <!-- İndirme Şablonu -->
                        <div class="mt-6 p-4 bg-green-50 rounded-lg border border-green-200">
                            <h3 class="text-sm font-semibold text-green-900 mb-2 flex items-center gap-2">
                                <i class="fas fa-download"></i>
                                Şablon İndir
                            </h3>
                            <p class="text-xs text-green-800 mb-3">Başlamak için tek tip XLS şablonunu indirebilirsiniz:</p>
                            <div class="flex gap-2">
                                <a href="download_template" class="inline-block bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-xs font-semibold transition-all">
                                    <i class="fas fa-file-excel mr-1"></i>
                                    XLS Şablonu
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sağ Taraf: İçe Aktarma Sonuçları -->
                <div class="lg:col-span-2">
                    <?php if (!empty($import_results)): ?>
                        <div class="bg-white rounded-2xl shadow-lg border border-gray-200 overflow-hidden">
                            <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
                                <h2 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                                    <i class="fas fa-list text-blue-600"></i>
                                    İçe Aktarma Sonuçları
                                </h2>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full text-sm">
                                    <thead class="bg-gray-50 border-b border-gray-200">
                                        <tr>
                                            <th class="px-6 py-3 text-left font-semibold text-gray-700">Satır</th>
                                            <th class="px-6 py-3 text-left font-semibold text-gray-700">Ürün Adı</th>
                                            <th class="px-6 py-3 text-left font-semibold text-gray-700">Durum</th>
                                            <th class="px-6 py-3 text-left font-semibold text-gray-700">Mesaj</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($import_results as $result): ?>
                                            <tr class="border-b border-gray-200 hover:bg-gray-50">
                                                <td class="px-6 py-3 text-gray-600"><?php echo $result['row']; ?></td>
                                                <td class="px-6 py-3 text-gray-900 font-medium"><?php echo htmlspecialchars($result['ad']); ?></td>
                                                <td class="px-6 py-3">
                                                    <?php if ($result['status'] === 'success'): ?>
                                                        <span class="inline-flex items-center gap-1 px-3 py-1 bg-green-100 text-green-700 rounded-lg text-xs font-semibold">
                                                            <i class="fas fa-check-circle"></i>
                                                            Başarılı
                                                        </span>
                                                    <?php elseif ($result['status'] === 'error'): ?>
                                                        <span class="inline-flex items-center gap-1 px-3 py-1 bg-red-100 text-red-700 rounded-lg text-xs font-semibold">
                                                            <i class="fas fa-times-circle"></i>
                                                            Hata
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="inline-flex items-center gap-1 px-3 py-1 bg-yellow-100 text-yellow-700 rounded-lg text-xs font-semibold">
                                                            <i class="fas fa-exclamation-circle"></i>
                                                            Uyarı
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="px-6 py-3 text-gray-600 text-xs"><?php echo htmlspecialchars($result['message']); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="bg-white rounded-2xl shadow-lg border border-gray-200 p-12 text-center">
                            <div class="w-24 h-24 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-full flex items-center justify-center mx-auto mb-6">
                                <i class="fas fa-file-import text-blue-600 text-4xl"></i>
                            </div>
                            <h3 class="text-2xl font-bold text-gray-800 mb-2">Henüz dosya yüklenmedi</h3>
                            <p class="text-gray-500 mb-6">Soldan bir XLS (Excel) dosyası seçerek ürünleri toplu olarak yükleyin</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <script>
        function updateFileName(input) {
            const fileName = input.files[0]?.name || 'Dosya seçilmedi';
            document.getElementById('fileName').textContent = fileName;
        }
    </script>
</body>
</html>
