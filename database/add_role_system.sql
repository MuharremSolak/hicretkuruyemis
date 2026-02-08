-- Rol Yönetimi Sistemi - Veritabanı Güncellemesi
-- Bu dosyayı phpMyAdmin'de çalıştırarak rol sistemini ekleyin

USE hicret_db;

-- Kullanıcılar tablosuna rol sütunu ekle
ALTER TABLE kullanicilar 
ADD COLUMN rol ENUM('admin', 'kullanici') DEFAULT 'kullanici' COMMENT 'Kullanıcı rolü (admin: tam yetki, kullanici: sadece görüntüleme)';

-- Mevcut test kullanıcısını admin yap
UPDATE kullanicilar SET rol = 'admin' WHERE email = 'test@example.com';

-- Admin kullanıcı ekle (şifre: 123456)
INSERT INTO kullanicilar (ad, soyad, email, sifre, rol) VALUES 
('Admin', 'Yönetici', 'admin@hicret.com', '$2y$10$AOvSXoR9y0DVPfpg9N9BpOg25wUjwbn5X93ee4X.lYH8qneuJ1S4K', 'admin');

-- Örnek normal kullanıcı ekle (şifre: 123456)
INSERT INTO kullanicilar (ad, soyad, email, sifre, rol) VALUES 
('Mobil', 'Kullanıcı', 'mobil@example.com', '$2y$10$AOvSXoR9y0DVPfpg9N9BpOg25wUjwbn5X93ee4X.lYH8qneuJ1S4K', 'kullanici');

-- İndeks ekle
CREATE INDEX idx_rol ON kullanicilar(rol);

SELECT 'Rol sistemi başarıyla eklendi!' as mesaj;
