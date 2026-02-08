-- Kullanıcı Grupları Sistemi
-- Bu dosyayı phpMyAdmin'de çalıştırın

USE hicret_db;

-- 1. Kullanıcı Grupları tablosu oluştur
CREATE TABLE IF NOT EXISTS kullanici_gruplari (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ad VARCHAR(100) NOT NULL UNIQUE,
    aciklama TEXT,
    fiyat_artisi DECIMAL(10, 2) DEFAULT 0.00,
    olusturma_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    guncelleme_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    aktif TINYINT(1) DEFAULT 1
);

-- 2. Kullanıcılar tablosuna grup_id sütunu ekle (eğer yoksa)
ALTER TABLE kullanicilar ADD COLUMN grup_id INT DEFAULT NULL AFTER rol;
ALTER TABLE kullanicilar ADD FOREIGN KEY (grup_id) REFERENCES kullanici_gruplari(id);

-- 3. Varsayılan grupları ekle
INSERT IGNORE INTO kullanici_gruplari (id, ad, aciklama, fiyat_artisi) VALUES
(1, 'Perakende', 'Normal perakende müşterileri', 10.00),
(2, 'Toptan', 'Toptan alışveriş yapan müşteriler', 0.00),
(3, 'Distribütör', 'Distribütör müşteriler', -5.00),
(4, 'VIP', 'VIP müşteriler', 15.00);

-- 4. Test kullanıcılarını gruplara ata
UPDATE kullanicilar SET grup_id = 1 WHERE id = 1;
UPDATE kullanicilar SET grup_id = 1 WHERE id = 2;

-- Kontrol
SELECT 'Kullanıcı Grupları Sistemi başarıyla oluşturuldu!' as MESAJ,
       (SELECT COUNT(*) FROM kullanici_gruplari) as GRUP_SAYISI,
       (SELECT COUNT(*) FROM kullanicilar WHERE grup_id IS NOT NULL) as GRUBU_OLAN_KULLANICI;
