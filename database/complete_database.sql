-- Hicret Kuruyemiş - Tam Veritabanı Kurulumu
-- Bu dosyayı phpMyAdmin'de çalıştırın

-- Veritabanını oluştur
CREATE DATABASE IF NOT EXISTS hicret_db CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci;
USE hicret_db;

-- 1. Kullanıcılar tablosu
CREATE TABLE IF NOT EXISTS kullanicilar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ad VARCHAR(100) NOT NULL,
    soyad VARCHAR(100) DEFAULT '',
    email VARCHAR(255) UNIQUE NOT NULL,
    sifre VARCHAR(255) NOT NULL,
    rol ENUM('admin', 'kullanici') DEFAULT 'kullanici',
    olusturma_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    guncelleme_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    aktif TINYINT(1) DEFAULT 1
);

-- 2. Kategoriler tablosu
CREATE TABLE IF NOT EXISTS kategoriler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ad VARCHAR(255) NOT NULL,
    aciklama TEXT,
    resim VARCHAR(500),
    olusturma_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    guncelleme_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    aktif TINYINT(1) DEFAULT 1
);

-- 3. Ürünler tablosu
CREATE TABLE IF NOT EXISTS urunler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ad VARCHAR(255) NOT NULL,
    aciklama TEXT,
    kategori_id INT,
    fiyat DECIMAL(10, 2) DEFAULT 0.00,
    satin_alma_fiyati DECIMAL(10, 2) DEFAULT 0.00,
    stok INT DEFAULT 0,
    resim VARCHAR(500),
    barkod VARCHAR(50),
    olusturma_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    guncelleme_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    aktif TINYINT(1) DEFAULT 1,
    FOREIGN KEY (kategori_id) REFERENCES kategoriler(id)
);

-- 4. Duyurular tablosu
CREATE TABLE IF NOT EXISTS duyurular (
    id INT AUTO_INCREMENT PRIMARY KEY,
    baslik VARCHAR(255) NOT NULL,
    icerik TEXT NOT NULL,
    yayinlayan_id INT NOT NULL,
    olusturma_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    guncelleme_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    aktif TINYINT(1) DEFAULT 1,
    FOREIGN KEY (yayinlayan_id) REFERENCES kullanicilar(id)
);

-- 5. Fiyat geçmişi tablosu
CREATE TABLE IF NOT EXISTS urun_fiyat_gecmisi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    urun_id INT NOT NULL,
    eski_fiyat DECIMAL(10, 2) NOT NULL,
    yeni_fiyat DECIMAL(10, 2) NOT NULL,
    eski_satin_alma_fiyati DECIMAL(10, 2) DEFAULT 0.00,
    yeni_satin_alma_fiyati DECIMAL(10, 2) DEFAULT 0.00,
    degistiren_kullanici_id INT,
    aciklama TEXT,
    degisim_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (urun_id) REFERENCES urunler(id),
    FOREIGN KEY (degistiren_kullanici_id) REFERENCES kullanicilar(id)
);

-- 6. Toplu işlemler tablosu
CREATE TABLE IF NOT EXISTS toplu_islemler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    islem_tipi ENUM('kategori_degistir', 'fiyat_guncelle', 'toplu_sil') NOT NULL,
    etkilenen_urun_sayisi INT DEFAULT 0,
    yapan_kullanici_id INT,
    aciklama TEXT,
    islem_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (yapan_kullanici_id) REFERENCES kullanicilar(id)
);

-- Test kullanıcıları ekle
INSERT IGNORE INTO kullanicilar (id, ad, soyad, email, sifre, rol) VALUES
(1, 'Admin', 'User', 'test@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
(2, 'Mobil', 'Kullanıcı', 'mobil@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'kullanici');

-- Test kategorileri ekle
INSERT IGNORE INTO kategoriler (id, ad, aciklama) VALUES
(1, 'Fındık', 'Kaliteli Türk fındığı çeşitleri'),
(2, 'Antep Fıstığı', 'Antep\'in meşhur fıstık çeşitleri'),
(3, 'Ceviz', 'Taze ve kaliteli ceviz çeşitleri'),
(4, 'Kaju', 'İthal kaju çeşitleri'),
(5, 'Badem', 'Yerli ve ithal badem çeşitleri'),
(6, 'Kuru Üzüm', 'Doğal kuru üzüm çeşitleri');

-- Test ürünleri ekle
INSERT IGNORE INTO urunler (id, ad, aciklama, kategori_id, fiyat, satin_alma_fiyati, stok, barkod) VALUES
(1, 'Kavrulmuş Fındık', 'Taze kavrulmuş Giresun fındığı', 1, 85.00, 60.00, 50, '1234567890123'),
(2, 'Çiğ Fındık', 'Kabuklu çiğ fındık', 1, 75.00, 50.00, 30, '1234567890124'),
(3, 'Antep Fıstığı İç', 'Kabuksuz Antep fıstığı içi', 2, 180.00, 140.00, 20, '1234567890125'),
(4, 'Antep Fıstığı Kabuklu', 'Kabuklu Antep fıstığı', 2, 120.00, 90.00, 25, '1234567890126'),
(5, 'Ceviz İç', 'Kabuksuz ceviz içi', 3, 95.00, 70.00, 40, '1234567890127'),
(6, 'Kaju', 'Tuzlu kaju', 4, 110.00, 80.00, 35, '1234567890128'),
(7, 'Badem', 'Kabuksuz badem', 5, 90.00, 65.00, 45, '1234567890129'),
(8, 'Kuru Üzüm', 'Sultani kuru üzüm', 6, 45.00, 30.00, 60, '1234567890130');

-- Test duyuruları ekle
INSERT IGNORE INTO duyurular (id, baslik, icerik, yayinlayan_id) VALUES
(1, 'Hoş Geldiniz!', 'Hicret Kuruyemiş mobil veri merkezine hoş geldiniz. Bu sistem ile ürünlerinizi ve duyurularınızı kolayca yönetebilirsiniz.', 1),
(2, 'Yeni Ürünler Eklendi', 'Mağazamıza yeni çeşitler eklendi. Kaliteli kuru yemişlerimizi inceleyebilirsiniz. Fiyatlarımız çok uygun!', 1),
(3, 'Fiyat Güncellemeleri', 'Ürün fiyatlarımız güncellenmiştir. Detaylar için ürünler bölümünü ziyaret edin. Kampanyalarımızı kaçırmayın!', 1),
(4, 'Stok Durumu', 'Bazı ürünlerimizde stok azlığı yaşanmaktadır. Siparişlerinizi erken veriniz.', 1),
(5, 'Yeni Sezon', 'Yeni sezon ürünlerimiz geldi. Taze ve kaliteli kuru yemişler için bizi ziyaret edin.', 1);

-- Örnek fiyat geçmişi ekle
INSERT IGNORE INTO urun_fiyat_gecmisi (urun_id, eski_fiyat, yeni_fiyat, eski_satin_alma_fiyati, yeni_satin_alma_fiyati, degistiren_kullanici_id, aciklama) VALUES
(1, 80.00, 85.00, 55.00, 60.00, 1, 'Sezon başı fiyat artışı'),
(2, 70.00, 75.00, 45.00, 50.00, 1, 'Maliyet artışı'),
(3, 170.00, 180.00, 130.00, 140.00, 1, 'Döviz kuru etkisi');

-- Veritabanı kurulumu tamamlandı mesajı
SELECT 'Veritabanı kurulumu başarıyla tamamlandı!' as MESAJ,
       (SELECT COUNT(*) FROM kullanicilar) as KULLANICI_SAYISI,
       (SELECT COUNT(*) FROM kategoriler) as KATEGORI_SAYISI,
       (SELECT COUNT(*) FROM urunler) as URUN_SAYISI,
       (SELECT COUNT(*) FROM duyurular) as DUYURU_SAYISI;
