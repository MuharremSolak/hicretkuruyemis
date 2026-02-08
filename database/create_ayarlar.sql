-- Ayarlar Tablosu
CREATE TABLE IF NOT EXISTS `ayarlar` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `anahtar` VARCHAR(100) NOT NULL UNIQUE,
  `deger` LONGTEXT,
  `aciklama` VARCHAR(255),
  `tip` VARCHAR(50) DEFAULT 'string',
  `olusturma_tarihi` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `guncelleme_tarihi` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_anahtar` (`anahtar`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Varsayılan Ayarlar
INSERT INTO `ayarlar` (`anahtar`, `deger`, `aciklama`, `tip`) VALUES
('telegram_aktif', '0', 'Telegram API aktif mi?', 'boolean'),
('telegram_bot_token', '', 'Telegram Bot Token', 'string'),
('telegram_chat_id', '', 'Telegram Chat ID', 'string'),
('push_notifications_aktif', '1', 'Push Notifications aktif mi?', 'boolean'),
('sistem_adi', 'Hicret Kuruyemiş', 'Sistem Adı', 'string'),
('sistem_versiyon', '1.0.0', 'Sistem Versiyonu', 'string')
ON DUPLICATE KEY UPDATE `deger` = VALUES(`deger`);
