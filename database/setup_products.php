<?php
/**
 * Ürünler sistemi için veritabanı kurulumu
 */

require_once __DIR__ . '/../config/database.php';

try {
    // Fiyat geçmişi tablosu
    $sql = "CREATE TABLE IF NOT EXISTS urun_fiyat_gecmisi (
        id INT AUTO_INCREMENT PRIMARY KEY,
        urun_id INT NOT NULL,
        eski_fiyat DECIMAL(10,2) NOT NULL,
        yeni_fiyat DECIMAL(10,2) NOT NULL,
        degistiren_kullanici_id INT NOT NULL,
        degisim_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        aciklama TEXT,
        FOREIGN KEY (urun_id) REFERENCES urunler(id) ON DELETE CASCADE,
        FOREIGN KEY (degistiren_kullanici_id) REFERENCES kullanicilar(id),
        INDEX idx_urun_id (urun_id),
        INDEX idx_degisim_tarihi (degisim_tarihi)
    )";
    
    $pdo->exec($sql);
    echo "✅ urun_fiyat_gecmisi tablosu oluşturuldu.\n";
    
    // Ürünler tablosuna resim sütunu ekle (eğer yoksa)
    $sql = "ALTER TABLE urunler 
            ADD COLUMN IF NOT EXISTS resim VARCHAR(255) NULL AFTER aciklama";
    
    try {
        $pdo->exec($sql);
        echo "✅ urunler tablosuna resim sütunu eklendi.\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
            echo "ℹ️  urunler tablosunda resim sütunu zaten mevcut.\n";
        } else {
            throw $e;
        }
    }
    
    // Toplu işlemler tablosu
    $sql = "CREATE TABLE IF NOT EXISTS toplu_islemler (
        id INT AUTO_INCREMENT PRIMARY KEY,
        kullanici_id INT NOT NULL,
        islem_tipi ENUM('kategori_degistir', 'fiyat_guncelle', 'stok_guncelle', 'sil') NOT NULL,
        urun_ids TEXT NOT NULL,
        eski_degerler TEXT,
        yeni_degerler TEXT,
        islem_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id)
    )";
    
    $pdo->exec($sql);
    echo "✅ toplu_islemler tablosu oluşturuldu.\n";
    
    echo "\n🎉 Ürünler sistemi başarıyla kuruldu!\n";
    echo "\n📋 Özellikler:\n";
    echo "   • Ürün ekleme/düzenleme/silme\n";
    echo "   • Resim yükleme\n";
    echo "   • Fiyat geçmişi takibi\n";
    echo "   • Toplu kategori değiştirme\n";
    echo "   • Toplu silme\n";
    echo "   • Gelişmiş filtreleme\n";
    echo "   • Modern responsive tasarım\n\n";
    
} catch (PDOException $e) {
    echo "❌ Hata: " . $e->getMessage() . "\n";
}
?>
