<?php
/**
 * Ürün Detay AJAX Endpoint
 * Mobil sayfa için ürün detaylarını JSON olarak döner
 */

// Session başlat
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

require_once __DIR__ . '/../../../config/database.php';

$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($product_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz ürün ID']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT u.*, k.ad as kategori_ad 
        FROM urunler u 
        LEFT JOIN kategoriler k ON u.kategori_id = k.id 
        WHERE u.id = ? AND u.aktif = 1
    ");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$product) {
        echo json_encode(['success' => false, 'message' => 'Ürün bulunamadı']);
        exit;
    }
    
    // Resim yolunu kontrol et
    if (!empty($product['resim']) && file_exists(__DIR__ . '/../../' . $product['resim'])) {
        $product['resim'] = $product['resim'];
    } else {
        $product['resim'] = null;
    }
    
    // Satın alma fiyatı yoksa varsayılan değer ver
    if (!isset($product['satin_alma_fiyati'])) {
        $product['satin_alma_fiyati'] = 0;
    }
    
    echo json_encode([
        'success' => true,
        'product' => $product
    ]);
    
} catch (PDOException $e) {
    error_log("Product detail error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
} catch (Exception $e) {
    error_log("General error in get_product_detail: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Genel hata: ' . $e->getMessage()]);
}
?>
