<?php
/**
 * Ayarlar Tablosu Kurulumu
 */

require_once __DIR__ . '/../config/database.php';

try {
    // SQL dosyasını oku
    $sql = file_get_contents(__DIR__ . '/create_ayarlar.sql');
    
    // Birden fazla sorguyu ayır ve çalıştır
    $queries = array_filter(array_map('trim', explode(';', $sql)));
    
    foreach ($queries as $query) {
        if (!empty($query)) {
            $pdo->exec($query);
        }
    }
    
    echo "✅ Ayarlar tablosu başarıyla oluşturuldu!";
} catch (PDOException $e) {
    echo "❌ Hata: " . $e->getMessage();
}
?>
