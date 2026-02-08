-- Ürünlere Satın Alma Fiyatı Ekleme
-- Bu dosyayı phpMyAdmin'de çalıştırarak satın alma fiyatı alanını ekleyin

USE hicret_db;

-- Ürünler tablosuna satın alma fiyatı sütunu ekle
ALTER TABLE urunler 
ADD COLUMN satin_alma_fiyati DECIMAL(10, 2) DEFAULT 0.00 COMMENT 'Ürünün satın alma fiyatı' AFTER fiyat;

-- Mevcut ürünlere örnek satın alma fiyatları ekle (satış fiyatının %60'ı olarak)
UPDATE urunler 
SET satin_alma_fiyati = ROUND(fiyat * 0.60, 2) 
WHERE satin_alma_fiyati = 0.00;

-- Fiyat geçmişi tablosuna da satın alma fiyatı ekle
ALTER TABLE urun_fiyat_gecmisi 
ADD COLUMN eski_satin_alma_fiyati DECIMAL(10, 2) DEFAULT 0.00 COMMENT 'Eski satın alma fiyatı' AFTER eski_fiyat,
ADD COLUMN yeni_satin_alma_fiyati DECIMAL(10, 2) DEFAULT 0.00 COMMENT 'Yeni satın alma fiyatı' AFTER yeni_fiyat;

SELECT 'Satın alma fiyatı alanları başarıyla eklendi!' as mesaj;
