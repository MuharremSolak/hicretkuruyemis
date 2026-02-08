-- Duyurular tablosunu oluştur
USE hicret_db;

-- Duyurular tablosu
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

-- Örnek duyurular ekle
INSERT INTO duyurular (baslik, icerik, yayinlayan_id) VALUES
('Hoş Geldiniz!', 'Hicret Kuruyemiş mobil veri merkezine hoş geldiniz. Bu sistem ile ürünlerinizi ve duyurularınızı kolayca yönetebilirsiniz.', 1),
('Yeni Ürünler Eklendi', 'Mağazamıza yeni çeşitler eklendi. Kaliteli kuru yemişlerimizi inceleyebilirsiniz.', 1),
('Fiyat Güncellemeleri', 'Ürün fiyatlarımız güncellenmiştir. Detaylar için ürünler bölümünü ziyaret edin.', 1);

SELECT 'Duyurular tablosu ve örnek veriler oluşturuldu!' as mesaj;
