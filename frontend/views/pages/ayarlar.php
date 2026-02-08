<?php
/**
 * Ayarlar Sayfası
 */

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

$user = $_SESSION['user'] ?? [];

// Veritabanı bağlantısı
require_once __DIR__ . '/../../../config/database.php';

// Ayarları getir
$ayarlar = [];
$error = '';

// Ayarlar tablosunu kontrol et ve gerekirse oluştur
try {
    $stmt = $pdo->query("SELECT * FROM ayarlar ORDER BY anahtar ASC");
    $ayarlar_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($ayarlar_list as $ayar) {
        $ayarlar[$ayar['anahtar']] = $ayar;
    }
} catch (PDOException $e) {
    // Tablo yoksa oluştur
    if (strpos($e->getMessage(), 'Table') !== false && strpos($e->getMessage(), 'doesn\'t exist') !== false) {
        try {
            // Ayarlar tablosunu oluştur
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `ayarlar` (
                  `id` INT AUTO_INCREMENT PRIMARY KEY,
                  `anahtar` VARCHAR(100) NOT NULL UNIQUE,
                  `deger` LONGTEXT,
                  `aciklama` VARCHAR(255),
                  `tip` VARCHAR(50) DEFAULT 'string',
                  `olusturma_tarihi` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                  `guncelleme_tarihi` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                  INDEX `idx_anahtar` (`anahtar`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // Varsayılan ayarları ekle
            $pdo->exec("
                INSERT INTO `ayarlar` (`anahtar`, `deger`, `aciklama`, `tip`) VALUES
                ('telegram_aktif', '0', 'Telegram API aktif mi?', 'boolean'),
                ('telegram_bot_token', '', 'Telegram Bot Token', 'string'),
                ('telegram_chat_id', '', 'Telegram Chat ID', 'string'),
                ('push_notifications_aktif', '1', 'Push Notifications aktif mi?', 'boolean'),
                ('sistem_adi', 'Hicret Kuruyemiş', 'Sistem Adı', 'string'),
                ('sistem_versiyon', '1.0.0', 'Sistem Versiyonu', 'string')
                ON DUPLICATE KEY UPDATE `deger` = VALUES(`deger`)
            ");

            // Ayarları tekrar yükle
            $stmt = $pdo->query("SELECT * FROM ayarlar ORDER BY anahtar ASC");
            $ayarlar_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($ayarlar_list as $ayar) {
                $ayarlar[$ayar['anahtar']] = $ayar;
            }
        } catch (PDOException $create_error) {
            $error = "Ayarlar tablosu oluşturulamadı: " . $create_error->getMessage();
        }
    } else {
        $error = "Ayarlar yüklenemedi: " . $e->getMessage();
    }
}

// Ayarları güncelle
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_telegram') {
        $telegram_aktif = isset($_POST['telegram_aktif']) ? '1' : '0';
        $telegram_bot_token = trim($_POST['telegram_bot_token'] ?? '');
        $telegram_chat_id = trim($_POST['telegram_chat_id'] ?? '');
        
        try {
            $stmt = $pdo->prepare("UPDATE ayarlar SET deger = ? WHERE anahtar = ?");
            
            // Her ayarı ayrı ayrı güncelle
            $stmt->execute([$telegram_aktif, 'telegram_aktif']);
            $stmt->execute([$telegram_bot_token, 'telegram_bot_token']);
            $stmt->execute([$telegram_chat_id, 'telegram_chat_id']);
            
            $success = "Telegram ayarları başarıyla kaydedildi!";
            
            // Ayarları yeniden yükle
            $ayarlar = [];
            $stmt = $pdo->query("SELECT * FROM ayarlar ORDER BY anahtar ASC");
            $ayarlar_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($ayarlar_list as $ayar) {
                $ayarlar[$ayar['anahtar']] = $ayar;
            }
        } catch (PDOException $e) {
            $error = "Ayarlar kaydedilirken hata: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ayarlar - Hicret Kuruyemiş</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        body { 
            font-family: 'Inter', sans-serif;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        main { margin-left: 20rem; /* w-80 = 20rem */ }
        
        /* Mobil responsive düzeltmeleri */
        @media (max-width: 1024px) {
            main {
                margin-left: 0;
                padding-top: 0;
            }
        }
        
        @media (max-width: 640px) {
            main {
                padding-top: 70px;
            }
            header .px-6 {
                padding-left: 1rem;
                padding-right: 1rem;
            }
            header .py-5 {
                padding-top: 1rem;
                padding-bottom: 1rem;
            }
            header h1 {
                font-size: 1.25rem;
            }
        }
    </style>
</head>
<body class="bg-gray-50">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <main class="min-h-screen">
        <header class="bg-white border-b border-gray-200 sticky top-0 z-40">
            <div class="px-4 sm:px-6 lg:px-12 py-4 sm:py-5 flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Ayarlar</h1>
                    <p class="text-gray-600 text-sm mt-1">Sistem ayarlarını yönetin</p>
                </div>
            </div>
        </header>
        <div class="px-4 sm:px-6 lg:px-12 py-4 sm:py-6 lg:py-8">
            <!-- Başarı Mesajı -->
            <?php if (!empty($success)): ?>
                <div class="mb-6 bg-green-50 border-l-4 border-green-500 text-green-700 p-4 rounded-lg flex items-start">
                    <i class="fas fa-check-circle w-5 h-5 mr-3 flex-shrink-0 mt-0.5"></i>
                    <span class="text-sm"><?php echo htmlspecialchars($success); ?></span>
                </div>
            <?php endif; ?>

            <!-- Hata Mesajı -->
            <?php if (!empty($error)): ?>
                <div class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded-lg flex items-start">
                    <i class="fas fa-exclamation-circle w-5 h-5 mr-3 flex-shrink-0 mt-0.5"></i>
                    <span class="text-sm"><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <!-- Telegram API Ayarları -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 bg-gray-50">
                    <h3 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                        <i class="fas fa-paper-plane text-blue-600"></i>
                        Telegram API Ayarları
                    </h3>
                    <p class="text-gray-600 text-sm mt-1">Telegram bot entegrasyonunu yapılandırın</p>
                </div>

                <form method="POST" class="p-6 space-y-6">
                    <input type="hidden" name="action" value="update_telegram">

                    <!-- Telegram Aktif Durumu -->
                    <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg border border-gray-200">
                        <div>
                            <h4 class="font-semibold text-gray-900">Telegram API'yi Etkinleştir</h4>
                            <p class="text-gray-600 text-sm mt-1">Telegram bot entegrasyonunu aktif hale getirin</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input 
                                type="checkbox" 
                                name="telegram_aktif" 
                                value="1"
                                <?php echo (isset($ayarlar['telegram_aktif']) && $ayarlar['telegram_aktif']['deger'] === '1') ? 'checked' : ''; ?>
                                class="sr-only peer"
                            >
                            <div class="w-11 h-6 bg-gray-300 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                        </label>
                    </div>

                    <!-- Bot Token -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-key mr-2 text-gray-600"></i>
                            Bot Token
                        </label>
                        <input 
                            type="password" 
                            name="telegram_bot_token" 
                            value="<?php echo htmlspecialchars($ayarlar['telegram_bot_token']['deger'] ?? ''); ?>"
                            class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all"
                            placeholder="123456:ABCDefGHIjklmnoPQRstuvwxyz"
                        >
                        <p class="text-gray-600 text-xs mt-2">
                            <i class="fas fa-info-circle mr-1"></i>
                            BotFather'dan alınan token'ı buraya yapıştırın
                        </p>
                    </div>

                    <!-- Chat ID -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-comments mr-2 text-gray-600"></i>
                            Chat ID
                        </label>
                        <input 
                            type="text" 
                            name="telegram_chat_id" 
                            value="<?php echo htmlspecialchars($ayarlar['telegram_chat_id']['deger'] ?? ''); ?>"
                            class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all"
                            placeholder="-1001234567890"
                        >
                        <p class="text-gray-600 text-xs mt-2">
                            <i class="fas fa-info-circle mr-1"></i>
                            Mesajların gönderileceği grup veya kanal ID'si
                        </p>
                    </div>

                    <!-- Bilgi Kutusu -->
                    <div class="p-4 bg-blue-50 border border-blue-200 rounded-lg">
                        <h5 class="font-semibold text-blue-900 mb-2 flex items-center gap-2">
                            <i class="fas fa-lightbulb"></i>
                            Telegram Bot Nasıl Oluşturulur?
                        </h5>
                        <ol class="text-blue-800 text-sm space-y-1 list-decimal list-inside">
                            <li>Telegram'da @BotFather'a mesaj gönderin</li>
                            <li>/newbot komutunu çalıştırın</li>
                            <li>Bot adını ve kullanıcı adını girin</li>
                            <li>Aldığınız token'ı yukarıya yapıştırın</li>
                            <li>Botunuzu bir gruba ekleyin ve Chat ID'sini alın</li>
                        </ol>
                    </div>

                    <!-- Butonlar -->
                    <div class="flex gap-3 pt-4">
                        <button 
                            type="submit" 
                            class="flex-1 bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white py-3 rounded-lg font-semibold shadow-lg shadow-blue-500/30 hover:shadow-xl hover:shadow-blue-500/50 transition-all duration-200 flex items-center justify-center gap-2"
                        >
                            <i class="fas fa-save w-4 h-4"></i>
                            Ayarları Kaydet
                        </button>
                        <button 
                            type="button" 
                            class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-900 py-3 rounded-lg font-semibold transition-all duration-200 flex items-center justify-center gap-2"
                        >
                            <i class="fas fa-redo w-4 h-4"></i>
                            Sıfırla
                        </button>
                    </div>
                </form>
            </div>

            <!-- Durum Göstergesi -->
            <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Telegram Durumu -->
                <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
                    <div class="flex items-center justify-between mb-4">
                        <h4 class="font-semibold text-gray-900">Telegram Durumu</h4>
                        <div class="w-3 h-3 rounded-full <?php echo (isset($ayarlar['telegram_aktif']) && $ayarlar['telegram_aktif']['deger'] === '1') ? 'bg-green-500' : 'bg-gray-300'; ?>"></div>
                    </div>
                    <p class="text-gray-600 text-sm">
                        <?php echo (isset($ayarlar['telegram_aktif']) && $ayarlar['telegram_aktif']['deger'] === '1') ? '✓ Aktif' : '✗ İnaktif'; ?>
                    </p>
                </div>

                <!-- Bot Token Durumu -->
                <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
                    <div class="flex items-center justify-between mb-4">
                        <h4 class="font-semibold text-gray-900">Bot Token</h4>
                        <div class="w-3 h-3 rounded-full <?php echo !empty($ayarlar['telegram_bot_token']['deger']) ? 'bg-green-500' : 'bg-red-500'; ?>"></div>
                    </div>
                    <p class="text-gray-600 text-sm">
                        <?php echo !empty($ayarlar['telegram_bot_token']['deger']) ? '✓ Ayarlanmış' : '✗ Ayarlanmamış'; ?>
                    </p>
                </div>

                <!-- Chat ID Durumu -->
                <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
                    <div class="flex items-center justify-between mb-4">
                        <h4 class="font-semibold text-gray-900">Chat ID</h4>
                        <div class="w-3 h-3 rounded-full <?php echo !empty($ayarlar['telegram_chat_id']['deger']) ? 'bg-green-500' : 'bg-red-500'; ?>"></div>
                    </div>
                    <p class="text-gray-600 text-sm">
                        <?php echo !empty($ayarlar['telegram_chat_id']['deger']) ? '✓ Ayarlanmış' : '✗ Ayarlanmamış'; ?>
                    </p>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
