<?php
/**
 * Ürünleri Excel (XLS) Formatında İndir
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

// Header'ları ayarla
header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
header('Content-Disposition: attachment; filename="urunler_' . date('Y-m-d_H-i-s') . '.xls"');
header('Cache-Control: public, must-revalidate, max-age=0');
header('Pragma: public');
header('Expires: 0');

// Tüm ürünleri getir
try {
    $stmt = $pdo->query("
        SELECT u.id, u.ad, u.fiyat, u.aciklama, u.kategori_id, k.ad as kategori_ad, 
               u.barkod, u.satin_alma_fiyati, u.stok
        FROM urunler u 
        LEFT JOIN kategoriler k ON u.kategori_id = k.id 
        WHERE u.aktif = 1
        ORDER BY u.ad ASC
    ");
    $urunler = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Ürünler yüklenemedi: " . $e->getMessage());
}

// CSV formatında dosya oluştur (Excel tarafından açılabilir)
$output = fopen('php://output', 'w');

// BOM ekle (UTF-8)
fwrite($output, "\xEF\xBB\xBF");

// Başlık satırı
fputcsv($output, [
    'Sıra No',
    'Ürün Adı',
    'Kategori',
    'Fiyat',
    'Satın Alma Fiyatı',
    'Stok',
    'Barkod',
    'Açıklama'
], ";");

// Veri satırları
$siraNo = 1;
foreach ($urunler as $urun) {
    fputcsv($output, [
        $siraNo,
        $urun['ad'],
        $urun['kategori_ad'] ?? '',
        number_format($urun['fiyat'], 2, ',', '.'),
        number_format($urun['satin_alma_fiyati'] ?? 0, 2, ',', '.'),
        $urun['stok'] ?? 0,
        $urun['barkod'] ?? '',
        $urun['aciklama'] ?? ''
    ], ";");

    $siraNo++;
}

fclose($output);
exit;
?>
