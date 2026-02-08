<?php
/**
 * Bildirimler Tablosu Kurulumu
 */

require_once __DIR__ . '/../config/database.php';

$db = new Database();
$conn = $db->getConnection();

$sql = "CREATE TABLE IF NOT EXISTS bildirimler (
    id INT PRIMARY KEY AUTO_INCREMENT,
    urun_id INT NOT NULL,
    eski_fiyat DECIMAL(10, 2) NOT NULL,
    yeni_fiyat DECIMAL(10, 2) NOT NULL,
    degisen_kullanici_id INT,
    baslik VARCHAR(255) NOT NULL,
    mesaj TEXT,
    olusturma_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    okundu BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (urun_id) REFERENCES urunler(id),
    FOREIGN KEY (degisen_kullanici_id) REFERENCES kullanicilar(id),
    INDEX idx_okundu (okundu),
    INDEX idx_olusturma (olusturma_tarihi)
)";

if ($conn->query($sql) === TRUE) {
    echo "✅ Bildirimler tablosu başarıyla oluşturuldu!";
} else {
    echo "❌ Hata: " . $conn->error;
}

$conn->close();
?>
