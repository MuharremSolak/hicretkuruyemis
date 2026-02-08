-- Ürün fiyat geçmişi tablosu
CREATE TABLE IF NOT EXISTS urun_fiyat_gecmisi (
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
);

-- Ürünler tablosuna resim sütunu ekle (eğer yoksa)
ALTER TABLE urunler 
ADD COLUMN IF NOT EXISTS resim VARCHAR(255) NULL AFTER aciklama;

-- Toplu işlemler için geçici tablo
CREATE TABLE IF NOT EXISTS toplu_islemler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kullanici_id INT NOT NULL,
    islem_tipi ENUM('kategori_degistir', 'fiyat_guncelle', 'stok_guncelle', 'sil') NOT NULL,
    urun_ids TEXT NOT NULL, -- JSON array olarak saklanacak
    eski_degerler TEXT, -- JSON olarak eski değerler
    yeni_degerler TEXT, -- JSON olarak yeni değerler
    islem_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (kullanici_id) REFERENCES kullanicilar(id)
);
