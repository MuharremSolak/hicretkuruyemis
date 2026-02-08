-- Bildirimler tablosunu oluştur
USE hicret_db;

-- Bildirimler tablosu
CREATE TABLE IF NOT EXISTS bildirimler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tip ENUM('fiyat_guncelleme', 'stok_uyari', 'sistem', 'diger') DEFAULT 'sistem',
    baslik VARCHAR(255) NOT NULL,
    mesaj TEXT NOT NULL,
    urun_id INT NULL,
    eski_fiyat DECIMAL(10,2) NULL,
    yeni_fiyat DECIMAL(10,2) NULL,
    durum ENUM('beklemede', 'onaylandi', 'reddedildi') DEFAULT 'beklemede',
    olusturan_kullanici_id INT NULL,
    olusturma_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    islem_tarihi TIMESTAMP NULL,
    islem_yapan_kullanici_id INT NULL,
    aktif TINYINT(1) DEFAULT 1,
    FOREIGN KEY (urun_id) REFERENCES urunler(id) ON DELETE CASCADE,
    FOREIGN KEY (olusturan_kullanici_id) REFERENCES kullanicilar(id),
    FOREIGN KEY (islem_yapan_kullanici_id) REFERENCES kullanicilar(id),
    INDEX idx_durum (durum),
    INDEX idx_tip (tip),
    INDEX idx_olusturma_tarihi (olusturma_tarihi)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

SELECT 'Bildirimler tablosu oluşturuldu!' as mesaj;

