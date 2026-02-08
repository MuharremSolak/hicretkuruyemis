<?php
/**
 * Fiyat geçmişini getiren AJAX endpoint
 */

// Session başlatma
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

require_once __DIR__ . '/../../../config/database.php';
header('Content-Type: application/json');

$product_id = intval($_GET['id'] ?? 0);

if ($product_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product ID']);
    exit;
}

try {
    // Ürün bilgisini al
    $stmt = $pdo->prepare("SELECT ad FROM urunler WHERE id = ? AND aktif = 1");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$product) {
        echo json_encode(['success' => false, 'message' => 'Product not found']);
        exit;
    }
    
    // Fiyat geçmişini al
    $stmt = $pdo->prepare("
        SELECT fg.*, k.ad as kullanici_ad 
        FROM urun_fiyat_gecmisi fg 
        LEFT JOIN kullanicilar k ON fg.degistiren_kullanici_id = k.id 
        WHERE fg.urun_id = ? 
        ORDER BY fg.degisim_tarihi DESC
    ");
    $stmt->execute([$product_id]);
    $history = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // HTML oluştur
    $html = '<div class="mb-4">';
    $html .= '<h4 class="text-lg font-semibold text-gray-900 mb-2">' . htmlspecialchars($product['ad']) . '</h4>';
    $html .= '</div>';
    
    if (empty($history)) {
        $html .= '<div class="text-center py-8">';
        $html .= '<i class="fas fa-chart-line text-gray-300 text-4xl mb-3"></i>';
        $html .= '<p class="text-gray-500">Henüz fiyat değişikliği kaydı bulunmuyor.</p>';
        $html .= '</div>';
    } else {
        $html .= '<div class="space-y-4">';
        
        foreach ($history as $record) {
            $change_type = $record['yeni_fiyat'] > $record['eski_fiyat'] ? 'increase' : 'decrease';
            $icon = $change_type === 'increase' ? 'fa-arrow-up' : 'fa-arrow-down';
            $color = $change_type === 'increase' ? 'text-red-600' : 'text-green-600';
            $bg_color = $change_type === 'increase' ? 'bg-red-50' : 'bg-green-50';
            
            $html .= '<div class="flex items-center justify-between p-4 ' . $bg_color . ' rounded-lg border">';
            $html .= '<div class="flex items-center gap-3">';
            $html .= '<div class="w-10 h-10 ' . $bg_color . ' rounded-full flex items-center justify-center">';
            $html .= '<i class="fas ' . $icon . ' ' . $color . '"></i>';
            $html .= '</div>';
            $html .= '<div>';
            $html .= '<div class="flex items-center gap-2 mb-1">';
            $html .= '<span class="text-sm font-medium text-gray-900">₺' . number_format($record['eski_fiyat'], 2, ',', '.') . '</span>';
            $html .= '<i class="fas fa-arrow-right text-gray-400"></i>';
            $html .= '<span class="text-sm font-bold ' . $color . '">₺' . number_format($record['yeni_fiyat'], 2, ',', '.') . '</span>';
            $html .= '</div>';
            
            if (!empty($record['aciklama'])) {
                $html .= '<p class="text-xs text-gray-600">' . htmlspecialchars($record['aciklama']) . '</p>';
            }
            $html .= '</div>';
            $html .= '</div>';
            
            $html .= '<div class="text-right">';
            $html .= '<p class="text-xs text-gray-500">' . date('d.m.Y H:i', strtotime($record['degisim_tarihi'])) . '</p>';
            if (!empty($record['kullanici_ad'])) {
                $html .= '<p class="text-xs text-gray-400">by ' . htmlspecialchars($record['kullanici_ad']) . '</p>';
            }
            $html .= '</div>';
            $html .= '</div>';
        }
        
        $html .= '</div>';
    }
    
    echo json_encode([
        'success' => true,
        'html' => $html
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
