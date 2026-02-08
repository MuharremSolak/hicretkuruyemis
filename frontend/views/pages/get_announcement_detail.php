<?php
/**
 * Duyuru Detay AJAX Endpoint
 * Mobil sayfa için duyuru detaylarını JSON olarak döner
 */

// Session başlat
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

require_once __DIR__ . '/../../../config/database.php';

$announcement_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($announcement_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz duyuru ID']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT d.*, k.ad, k.soyad 
        FROM duyurular d 
        JOIN kullanicilar k ON d.yayinlayan_id = k.id 
        WHERE d.id = ? AND d.aktif = 1
    ");
    $stmt->execute([$announcement_id]);
    $announcement = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$announcement) {
        echo json_encode(['success' => false, 'message' => 'Duyuru bulunamadı']);
        exit;
    }
    
    echo json_encode([
        'success' => true,
        'announcement' => $announcement
    ]);
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
}
?>
