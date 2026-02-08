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

// CSV dosyası oluştur
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="urunler_' . date('Y-m-d_H-i-s') . '.csv"');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// BOM (UTF-8 Byte Order Mark) ekle
echo "\xEF\xBB\xBF";

// CSV header satırı
$output = fopen('php://output', 'w');

// Başlık satırı
fputcsv($output, [
    'ID',
    'Ürün Adı',
    'Kategori',
    'Fiyat',
    'Satın Alma Fiyatı',
    'Stok',
    'Barkod',
    'Açıklama'
], ';');

// Veri satırları
foreach ($urunler as $urun) {
    fputcsv($output, [
        $urun['id'],
        $urun['ad'],
        $urun['kategori_ad'] ?? '',
        number_format($urun['fiyat'], 2, ',', '.'),
        number_format($urun['satin_alma_fiyati'] ?? 0, 2, ',', '.'),
        $urun['stok'] ?? 0,
        $urun['barkod'] ?? '',
        $urun['aciklama'] ?? ''
    ], ';');
}

fclose($output);
exit;
?>
