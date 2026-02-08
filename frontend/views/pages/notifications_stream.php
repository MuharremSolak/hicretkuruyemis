<?php
/**
 * Server-Sent Events (SSE) Endpoint
 * Fiyat değişikliklerini gerçek zamanlı olarak gönderir
 */

header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../../../config/database.php';

$db = new Database();
$conn = $db->getConnection();

// Son kontrol zamanını al (query parametresi olarak)
$lastCheck = isset($_GET['last']) ? intval($_GET['last']) : 0;
$currentTime = time();

// Bildirimler tablosunun var olup olmadığını kontrol et
$checkTable = "SHOW TABLES LIKE 'bildirimler'";
$result = $conn->query($checkTable);

if ($result && $result->num_rows > 0) {
    // Son kontrol zamanından sonra oluşturulan bildirimleri getir
    $sql = "SELECT * FROM bildirimler 
            WHERE okundu = FALSE 
            AND UNIX_TIMESTAMP(olusturma_tarihi) > $lastCheck
            ORDER BY olusturma_tarihi DESC
            LIMIT 10";
    
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $notification = [
                'id' => $row['id'],
                'urun_id' => $row['urun_id'],
                'baslik' => $row['baslik'],
                'mesaj' => $row['mesaj'],
                'eski_fiyat' => $row['eski_fiyat'],
                'yeni_fiyat' => $row['yeni_fiyat'],
                'olusturma_tarihi' => $row['olusturma_tarihi']
            ];
            
            echo "data: " . json_encode($notification) . "\n\n";
            
            // Bildirimi okundu olarak işaretle
            $updateSql = "UPDATE bildirimler SET okundu = TRUE WHERE id = " . $row['id'];
            $conn->query($updateSql);
        }
    }
}

// Kalp atışı (heartbeat) gönder
echo ": heartbeat\n\n";

$conn->close();
?>
