<?php
/**
 * Mobil Arama Sayfası
 * - Ürün ve duyuru arama
 * - Birleşik sonuçlar
 */

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

// Kullanıcı rolünü kontrol et
$user_role = $_SESSION['user_role'] ?? 'kullanici';
$can_edit_price = in_array($user_role, ['admin', 'fiyat_editoru']);

require_once __DIR__ . '/../../../config/database.php';

function hicret_normalize_vapid_key(?string $key): string {
    $key = trim((string) $key);
    if ($key === '') {
        return '';
    }
    if (preg_match('/^[0-9a-f]+$/i', $key)) {
        $binary = @hex2bin($key);
        if ($binary !== false) {
            return rtrim(strtr(base64_encode($binary), '+/', '-_'), '=');
        }
    }
    return $key;
}

$arama_terimi = isset($_GET['q']) ? trim($_GET['q']) : '';
$urunler = [];
$duyurular = [];
$vapid_public_key = '';
$vapid_file = __DIR__ . '/../../../config/vapid_keys.json';
if (file_exists($vapid_file)) {
    $vapid_data = json_decode(file_get_contents($vapid_file), true);
    $vapid_public_key = hicret_normalize_vapid_key($vapid_data['publicKey'] ?? '');
}

// Arama yapılmışsa sonuçları getir
$arama_sayisal = (!empty($arama_terimi) && ctype_digit($arama_terimi)) ? (int)$arama_terimi : null;
$can_search = (!empty($arama_terimi) && (strlen($arama_terimi) >= 2 || $arama_sayisal !== null));

if ($can_search) {
    try {
        // Ürün arama
        // $arama_sayisal yukarıda hesaplandı
        $sayisal_sql = $arama_sayisal !== null ? " OR u.sira_no = ?" : "";
        $stmt = $pdo->prepare(" 
            SELECT u.*, k.ad as kategori_ad 
            FROM urunler u 
            LEFT JOIN kategoriler k ON u.kategori_id = k.id 
            WHERE u.aktif = 1 AND (
                u.ad LIKE ?
                OR u.aciklama LIKE ?
                OR u.barkod LIKE ?
                $sayisal_sql
                OR REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(u.ad), 'ı', 'i'), 'İ', 'i'), 'i̇', 'i'), 'ş', 's'), 'Ş', 's'), 'ğ', 'g'), 'Ğ', 'g'), 'ü', 'u'), 'Ü', 'u'), 'ö', 'o'), 'Ö', 'o'), 'ç', 'c'), 'Ç', 'c') COLLATE utf8mb4_general_ci LIKE ?
                OR REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(u.aciklama), 'ı', 'i'), 'İ', 'i'), 'i̇', 'i'), 'ş', 's'), 'Ş', 's'), 'ğ', 'g'), 'Ğ', 'g'), 'ü', 'u'), 'Ü', 'u'), 'ö', 'o'), 'Ö', 'o'), 'ç', 'c'), 'Ç', 'c') COLLATE utf8mb4_general_ci LIKE ?
                OR REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(u.barkod), 'ı', 'i'), 'İ', 'i'), 'i̇', 'i'), 'ş', 's'), 'Ş', 's'), 'ğ', 'g'), 'Ğ', 'g'), 'ü', 'u'), 'Ü', 'u'), 'ö', 'o'), 'Ö', 'o'), 'ç', 'c'), 'Ç', 'c') COLLATE utf8mb4_general_ci LIKE ?
            )
            ORDER BY u.ad ASC
            LIMIT 20
        ");
        $search_term = "%$arama_terimi%";
        $arama_norm = mb_strtolower($arama_terimi, 'UTF-8');
        $arama_norm = str_replace(['ı', 'İ', 'i̇'], ['i', 'i', 'i'], $arama_norm);
        $arama_norm = str_replace(['ş','Ş','ğ','Ğ','ü','Ü','ö','Ö','ç','Ç'], ['s','s','g','g','u','u','o','o','c','c'], $arama_norm);
        $arama_norm = trim($arama_norm);
        $search_term_norm = "%$arama_norm%";
        $params = [$search_term, $search_term, $search_term];
        if ($arama_sayisal !== null) {
            $params[] = $arama_sayisal;
        }
        $params[] = $search_term_norm;
        $params[] = $search_term_norm;
        $params[] = $search_term_norm;
        $stmt->execute($params);
        $urunler = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Duyuru arama
        $stmt = $pdo->prepare("
            SELECT d.*, k.ad, k.soyad 
            FROM duyurular d 
            JOIN kullanicilar k ON d.yayinlayan_id = k.id 
            WHERE d.aktif = 1 AND (d.baslik LIKE ? OR d.icerik LIKE ?)
            ORDER BY d.olusturma_tarihi DESC
            LIMIT 10
        ");
        $stmt->execute([$search_term, $search_term]);
        $duyurular = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        $error = "Arama sırasında hata: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="theme-color" content="#16a34a">
    <link rel="manifest" href="public/manifest.json">
    <link rel="apple-touch-icon" href="frontend/images/logo-192.png">
    <title>Arama - Mobil | Hicret Kuruyemiş</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        body { 
            font-family: 'Inter', sans-serif;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        
        input,
        button,
        textarea,
        select {
            font-size: 16px;
        }
        
        .anti-zoom-input {
            font-size: 16px !important;
            line-height: 1.4;
        }
        
        /* Mobil optimizasyonları */
        .mobile-header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 40;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(0, 0, 0, 0.06);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            width: 100%;
            -webkit-transform: translateZ(0);
            transform: translateZ(0);
            padding-top: env(safe-area-inset-top);
        }

        .mobile-header .header-inner {
            position: relative;
            z-index: 1;
        }

        #searchInput {
            pointer-events: auto;
            -webkit-appearance: none;
            -webkit-tap-highlight-color: transparent;
        }

        .mobile-header * {
            -webkit-tap-highlight-color: transparent;
        }
        
        .header-logo {
            height: 36px;
            width: auto;
            margin-right: 10px;
            flex-shrink: 0;
        }
        
        .mobile-content {
            margin-top: calc(110px + env(safe-area-inset-top));
            padding-bottom: 80px;
        }
        
        /* Alt menü */
        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            z-index: 50;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(20px);
            border-top: 1px solid rgba(0, 0, 0, 0.06);
            box-shadow: 0 -4px 12px rgba(0, 0, 0, 0.1), 0 -8px 24px rgba(0, 0, 0, 0.05);
            padding: 0;
            border-top-left-radius: 1.25rem;
            border-top-right-radius: 1.25rem;
            overflow: hidden;
        }
        
        .bottom-nav > div {
            display: flex;
            align-items: center;
            justify-content: space-around;
            height: 68px;
        }
        
        .nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 0.35rem 0;
            gap: 0.25rem;
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            color: #8e8e93;
            text-decoration: none;
            position: relative;
        }
        
        .nav-item:hover {
            color: #16a34a;
        }
        
        .nav-item.active {
            color: #16a34a;
        }
        
        .nav-item i {
            font-size: 1.375rem;
            transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .nav-item:active i {
            transform: scale(0.9);
        }
        
        .nav-label {
            font-size: 0.65rem;
            font-weight: 600;
            letter-spacing: -0.3px;
        }
        
        .nav-indicator {
            position: absolute;
            bottom: 0;
            width: 2px;
            height: 2px;
            border-radius: 50%;
            background: currentColor;
            opacity: 0;
            transition: opacity 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .nav-item.active .nav-indicator {
            opacity: 1;
        }
        
        .search-result {
            background: #ffffff;
            border-radius: 1.125rem;
            border: 1px solid rgba(0, 0, 0, 0.06);
            padding: 1rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08), 0 2px 6px rgba(0, 0, 0, 0.04);
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
        }
        
        .search-result:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12), 0 8px 16px rgba(0, 0, 0, 0.06);
            transform: translateY(-1px);
        }
        
        .search-result:active {
            transform: scale(0.98);
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        }

        .category-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.3rem 0.65rem;
            border-radius: 0.625rem;
            background: rgba(124, 58, 237, 0.1);
            color: #7c3aed;
            font-size: 0.75rem;
            font-weight: 600;
            letter-spacing: -0.3px;
        }
        
        .price-text {
            font-size: 0.85rem;
            font-weight: 700;
            color: #22c55e;
            letter-spacing: -0.3px;
        }
        
        .chevron-icon {
            color: #c7c7cc;
            font-size: 0.875rem;
        }
        
        .price-edit-btn {
            background: rgba(22, 163, 74, 0.1);
            color: #15803d;
            width: 28px;
            height: 28px;
            border-radius: 9999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            transition: all 0.2s ease;
            flex-shrink: 0;
        }
        
        .price-edit-btn:hover {
            background: rgba(22, 163, 74, 0.2);
            color: #166534;
        }
        
        .product-card:hover .price-edit-btn {
            opacity: 1;
        }
        
        .price-section {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }
        
        .price-wrapper {
            display: flex;
            align-items: center;
            gap: 0.45rem;
        }
        
        /* Masaüstü için modal tam ekran */
        @media (min-width: 768px) {
            #productDetailModal {
                align-items: center !important;
                justify-content: center !important;
            }
            
            #productDetailModal > div {
                width: 90% !important;
                max-width: 900px !important;
                max-height: 90vh !important;
                border-radius: 1.5rem !important;
            }
            
            /* Masaüstüde yazı boyutlarını büyüt */
            .search-result h4 {
                font-size: 0.95rem !important;
            }
            
            .search-result .category-badge {
                font-size: 0.75rem !important;
            }
            
            .search-result .update-time,
            .search-result .text-\[10px\] {
                font-size: 0.8rem !important;
            }
            
            .search-result .price-text {
                font-size: 1rem !important;
            }
            
            .search-result .price-edit-btn {
                font-size: 0.875rem !important;
            }
        }
        
        /* Notification Toast */
        .notification-toast {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%) translateY(-120px);
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            padding: 1rem 1.5rem;
            border-radius: 0.75rem;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            z-index: 9999;
            animation: slideDown 0.3s ease-out forwards;
            max-width: 90%;
            min-width: 280px;
        }
        
        @keyframes slideDown {
            to {
                transform: translateX(-50%) translateY(0);
            }
        }
        
        .notification-toast.hide {
            animation: slideUp 0.3s ease-out forwards;
        }
        
        @keyframes slideUp {
            to {
                transform: translateX(-50%) translateY(-120px);
            }
        }
        
        .notification-toast .title {
            font-weight: 600;
            margin-bottom: 0.25rem;
        }
        
        .notification-toast .message {
            font-size: 0.875rem;
            opacity: 0.95;
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Notification Toast Container -->
    <div id="notificationContainer"></div>
    <!-- Mobil Header -->
    <div class="mobile-header">
        <!-- Basit Üst Bar -->
        <div class="text-white px-4 py-4 flex items-center rounded-b-2xl" style="background-color:#17a34a;">
            <a href="index.php?page=urunler_mobil">
                <img src="frontend/images/logo.png" alt="Logo" class="header-logo">
            </a>
            <!-- Arama Formu -->
            <div class="relative flex items-center gap-2 flex-1">
                <input 
                    type="text" 
                    name="q" 
                    id="searchInput"
                    value="<?php echo htmlspecialchars($arama_terimi); ?>"
                    placeholder="Ürün, barkod ara..." 
                    class="w-full min-w-0 pl-9 pr-6 py-2 border border-green-400 rounded-lg text-sm text-gray-900 bg-white focus:outline-none focus:border-white focus:ring-2 focus:ring-white/30 transition-all"
                    oninput="liveSearch(this.value)"
                >
                <i class="fas fa-search absolute left-3 text-gray-400 text-sm"></i>
                
                <div class="flex items-center gap-1 flex-shrink-0">
                    <!-- Barkod Okuma Butonu -->
                    <button type="button" onclick="startBarcodeScanner()" class="p-2 text-white hover:bg-white/20 rounded-lg transition-colors anti-zoom-input" title="Barkod Tara">
                        <i class="fas fa-barcode text-lg"></i>
                    </button>
                    
                    <!-- Sesli Arama Butonu -->
                    <button type="button" id="voiceSearchButton" onclick="startVoiceSearch(event)" class="p-2 text-white hover:bg-white/20 rounded-lg transition-colors anti-zoom-input" title="Sesli Arama">
                        <i class="fas fa-microphone text-lg"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Ana İçerik -->
    <div class="mobile-content">
        <div class="px-4">
            <?php if (empty($arama_terimi)): ?>
                <!-- Arama Önerileri -->
                <div class="text-center py-8">
                    <i class="fas fa-search text-green-300 text-5xl mb-3"></i>
                    <h3 class="text-lg font-bold text-gray-900 mb-2">Arama Yapın</h3>
                    <p class="text-sm text-gray-600 mb-6">Ürün, barkod veya duyuru arayabilirsiniz</p>
                    
                    <!-- Hızlı Arama Önerileri -->
                    <div class="space-y-2">
                        <p class="text-sm font-medium text-gray-600 mb-3">Popüler Aramalar:</p>
                        <div class="flex flex-wrap gap-2 justify-center">
                            <button onclick="quickSearch('fındık')" class="px-3 py-1 bg-blue-100 text-blue-700 rounded-full text-sm hover:bg-blue-200 transition-colors">
                                Fındık
                            </button>
                            <button onclick="quickSearch('antep')" class="px-3 py-1 bg-green-100 text-green-700 rounded-full text-sm hover:bg-green-200 transition-colors">
                                Antep Fıstığı
                            </button>
                            <button onclick="quickSearch('ceviz')" class="px-3 py-1 bg-amber-100 text-amber-700 rounded-full text-sm hover:bg-amber-200 transition-colors">
                                Ceviz
                            </button>
                            <button onclick="quickSearch('kaju')" class="px-3 py-1 bg-purple-100 text-purple-700 rounded-full text-sm hover:bg-purple-200 transition-colors">
                                Kaju
                            </button>
                        </div>
                    </div>
                </div>
            <?php elseif (!$can_search): ?>
                <div class="text-center py-12">
                    <i class="fas fa-exclamation-circle text-yellow-400 text-4xl mb-4"></i>
                    <p class="text-gray-600">En az 2 karakter girmelisiniz (sıra no için sayı yazabilirsiniz)</p>
                </div>
            <?php else: ?>
                <!-- Arama Sonuçları -->
                <?php if (!empty($urunler)): ?>
                    <!-- Ürün Sonuçları -->
                    <div class="mb-6">
                        <h3 class="font-semibold text-gray-900 mb-3 flex items-center">
                            <i class="fas fa-box mr-2 text-blue-600"></i>
                            Ürünler (<?php echo count($urunler); ?>)
                        </h3>
                        
                        <div class="space-y-3">
                            <?php foreach ($urunler as $urun): ?>
                                <?php 
                                    $guncelleme = $urun['guncelleme_tarihi'] ?? $urun['guncelleme'] ?? $urun['updated_at'] ?? null;
                                    $relativeTime = '';
                                    if ($guncelleme) {
                                        $time = strtotime($guncelleme);
                                        $diff = time() - $time;
                                        if ($diff < 60) {
                                            $relativeTime = 'az önce';
                                        } elseif ($diff < 3600) {
                                            $relativeTime = floor($diff / 60) . ' dk önce';
                                        } elseif ($diff < 86400) {
                                            $relativeTime = floor($diff / 3600) . ' saat önce';
                                        } elseif ($diff < 2592000) {
                                            $relativeTime = floor($diff / 86400) . ' gün önce';
                                        } elseif ($diff < 31536000) {
                                            $relativeTime = floor($diff / 2592000) . ' ay önce';
                                        } else {
                                            $relativeTime = floor($diff / 31536000) . ' yıl önce';
                                        }
                                    }
                                ?>
                                <div class="search-result bg-white rounded-xl shadow-sm border border-gray-100 p-4" data-product-id="<?php echo $urun['id']; ?>" data-updated="<?php echo htmlspecialchars($guncelleme); ?>">
                                    <div class="flex items-center gap-3">
                                        <!-- Ürün Resmi -->
                                        <div class="w-12 h-12 rounded-lg overflow-hidden border border-gray-200 bg-gradient-to-br from-blue-50 via-indigo-50 to-purple-50 flex items-center justify-center flex-shrink-0">
                                            <?php if (!empty($urun['resim']) && file_exists(__DIR__ . '/../../' . $urun['resim'])): ?>
                                                <img src="<?php echo htmlspecialchars($urun['resim']); ?>" alt="<?php echo htmlspecialchars($urun['ad']); ?>" class="w-full h-full object-cover">
                                            <?php else: ?>
                                                <i class="fas fa-image text-gray-300"></i>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <!-- Ürün Bilgileri -->
                                        <div class="flex-1 min-w-0">
                                            <h4 class="font-semibold text-gray-900 text-sm mb-1 truncate">
                                                <?php echo htmlspecialchars($urun['ad']); ?>
                                            </h4>
                                            
                                            <div class="flex items-center gap-2 mb-1">
                                                <span class="category-badge">
                                                    <i class="fas fa-tag"></i>
                                                    <?php echo htmlspecialchars($urun['kategori_ad'] ?? 'Kategori Yok'); ?>
                                                </span>
                                                <?php if (!empty($urun['barkod'])): ?>
                                                    <span class="text-xs text-gray-500 font-mono">
                                                        <?php echo htmlspecialchars(substr($urun['barkod'], -6)); ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>

                                            <?php if ($relativeTime): ?>
                                                <div class="text-[10px] text-gray-400 flex items-center gap-1 relative-time mt-1">
                                                    <i class="fas fa-clock text-[10px]"></i>
                                                    <?php echo $relativeTime; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="flex items-center gap-3 flex-shrink-0 price-wrapper">
                                            <div class="price-section">
                                                <div class="price-text">
                                                    <?php echo number_format($urun['fiyat'], 2, ',', '.'); ?> ₺
                                                </div>
                                                <?php if ($can_edit_price): ?>
                                                    <button type="button" class="price-edit-btn" data-product-id="<?php echo $urun['id']; ?>" data-price="<?php echo $urun['fiyat']; ?>">
                                                        <i class="fas fa-pen"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                            <i class="fas fa-chevron-right chevron-icon"></i>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($duyurular)): ?>
                    <!-- Duyuru Sonuçları -->
                    <div class="mb-6">
                        <h3 class="font-semibold text-gray-900 mb-3 flex items-center">
                            <i class="fas fa-bullhorn mr-2 text-amber-600"></i>
                            Duyurular (<?php echo count($duyurular); ?>)
                        </h3>
                        
                        <div class="space-y-3">
                            <?php foreach ($duyurular as $duyuru): ?>
                                <div class="search-result bg-white rounded-xl shadow-sm border border-gray-100 p-4" onclick="showAnnouncementDetail(<?php echo $duyuru['id']; ?>)">
                                    <div class="flex items-start gap-3">
                                        <!-- Duyuru İkonu -->
                                        <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-amber-500 to-orange-500 flex items-center justify-center flex-shrink-0">
                                            <i class="fas fa-bullhorn text-white text-sm"></i>
                                        </div>
                                        
                                        <!-- Duyuru Bilgileri -->
                                        <div class="flex-1 min-w-0">
                                            <h4 class="font-semibold text-gray-900 text-sm mb-1 line-clamp-1">
                                                <?php echo htmlspecialchars($duyuru['baslik']); ?>
                                            </h4>
                                            <p class="text-xs text-gray-600 mb-2 line-clamp-2">
                                                <?php echo htmlspecialchars(substr($duyuru['icerik'], 0, 80)); ?>...
                                            </p>
                                            <div class="flex items-center gap-2">
                                                <span class="text-xs text-gray-500">
                                                    <?php echo htmlspecialchars($duyuru['ad'] . ' ' . $duyuru['soyad']); ?>
                                                </span>
                                                <span class="text-gray-400">•</span>
                                                <span class="text-xs text-gray-500">
                                                    <?php echo date('d.m.y', strtotime($duyuru['olusturma_tarihi'])); ?>
                                                </span>
                                            </div>
                                        </div>
                                        
                                        <i class="fas fa-chevron-right text-gray-400"></i>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if (empty($urunler) && empty($duyurular)): ?>
                    <div class="text-center py-12">
                        <i class="fas fa-search text-gray-300 text-6xl mb-4"></i>
                        <h3 class="text-lg font-semibold text-gray-700 mb-2">Sonuç bulunamadı</h3>
                        <p class="text-gray-500 mb-4">
                            "<?php echo htmlspecialchars($arama_terimi); ?>" için hiçbir sonuç bulunamadı
                        </p>
                        <button onclick="clearSearch()" class="px-4 py-2 bg-purple-600 text-white rounded-lg text-sm hover:bg-purple-700 transition-colors">
                            Aramayı Temizle
                        </button>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Ürün Detay Modalı -->
    <div id="productDetailModal" class="hidden fixed inset-0 bg-black bg-opacity-40 flex items-end justify-center z-[60] backdrop-blur-sm">
        <div class="bg-white rounded-t-2xl w-full max-w-md max-h-[85vh] overflow-hidden">
            <!-- Modal Header -->
            <div class="text-white p-3" style="background-color:#17a34a;">
                <div class="flex items-center justify-between">
                    <h3 id="modalProductName" class="text-base font-bold">Ürün Detayı</h3>
                    <button onclick="closeProductDetail()" class="p-2 hover:bg-white/20 rounded transition-colors">
                        <i class="fas fa-times text-white text-sm"></i>
                    </button>
                </div>
            </div>
            
            <!-- Modal İçerik -->
            <div class="overflow-y-auto max-h-[calc(85vh-60px)]">
                <!-- Ürün Bilgileri -->
                <div class="p-4 border-b border-gray-200">
                    <div class="flex items-center gap-3 mb-3">
                        <div id="modalProductImage" class="w-16 h-16 rounded-lg overflow-hidden border border-gray-200 bg-gradient-to-br from-blue-50 via-indigo-50 to-purple-50 flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-image text-gray-300 text-lg"></i>
                        </div>
                        <div class="min-w-0">
                            <h4 id="modalProductTitle" class="text-base font-bold text-gray-900 mb-0.5 truncate">Ürün Adı</h4>
                            <p id="modalProductCategory" class="text-xs text-gray-600 truncate">Kategori</p>
                            <p id="modalProductBarcode" class="text-xs text-gray-500 font-mono mt-0.5"></p>
                            <p id="modalProductSiraNo" class="text-[11px] text-gray-600 mt-0.5"></p>
                            <p id="modalProductUpdated" class="text-xs text-gray-500 mt-0.5"></p>
                        </div>
                    </div>
                    
                    <div id="modalProductDescription" class="text-xs text-gray-700 bg-gray-50 p-2.5 rounded-lg line-clamp-3">
                        Ürün açıklaması...
                    </div>
                </div>
                
                <!-- Fiyat Sekmeleri -->
                <div class="border-b border-gray-100 bg-gray-50">
                    <div class="flex">
                        <button onclick="showTab('satis')" id="tabSatis" class="flex-1 py-2 px-3 text-xs font-medium text-center border-b-2 border-green-500 text-green-600 bg-white">
                            <i class="fas fa-money-bill-wave mr-0.5"></i>
                            Satış
                        </button>
                        <button onclick="showTab('satin')" id="tabSatin" class="flex-1 py-2 px-3 text-xs font-medium text-center border-b-2 border-transparent text-gray-500">
                            <i class="fas fa-shopping-cart mr-0.5"></i>
                            Satın Alma
                        </button>
                    </div>
                </div>
                
                <!-- Satış Fiyatı Sekmesi -->
                <div id="contentSatis" class="p-4">
                    <div class="text-center mb-4">
                        <div id="currentSalesPrice" class="text-2xl font-bold text-green-600 mb-1">₺0.00</div>
                        <p class="text-xs text-gray-600">Güncel Satış Fiyatı</p>
                    </div>
                    
                    <div class="bg-gray-50 rounded-lg p-3 border border-gray-100">
                        <h5 class="font-semibold text-gray-900 mb-2 flex items-center text-xs">
                            <i class="fas fa-history mr-1.5 text-blue-600"></i>
                            Fiyat Geçmişi
                        </h5>
                        <div id="priceHistory" class="space-y-1.5 text-xs">
                            <!-- Fiyat geçmişi buraya yüklenecek -->
                        </div>
                    </div>
                </div>
                
                <!-- Satın Alma Sekmesi -->
                <div id="contentSatin" class="p-4 hidden">
                    <div class="text-center mb-4">
                        <div id="currentPurchasePrice" class="text-2xl font-bold text-orange-600 mb-1">₺0.00</div>
                        <p class="text-xs text-gray-600">Satın Alma Fiyatı</p>
                    </div>
                    
                    <div class="bg-gray-50 rounded-lg p-3 border border-gray-100">
                        <h4 class="text-xs font-semibold text-gray-900 flex items-center mb-2">
                            <i class="fas fa-chart-line text-orange-500 mr-1.5"></i>
                            Satın Alma Fiyat Geçmişi
                        </h4>
                        <div id="purchasePriceHistory" class="space-y-1.5 text-xs">
                            <!-- Satın alma fiyat geçmişi buraya yüklenecek -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Alt Menü (Bottom Navigation) - iOS Tarzı -->
    <div class="bottom-nav">
        <div class="flex items-center justify-around">
            <!-- Ürünler -->
            <a href="urunler_mobil" class="nav-item">
                <i class="fas fa-box"></i>
                <span class="nav-label">Ürünler</span>
                <div class="nav-indicator"></div>
            </a>
            
            <!-- Ara (Aktif) -->
            <a href="ara" class="nav-item active">
                <i class="fas fa-search"></i>
                <span class="nav-label">Ara</span>
                <div class="nav-indicator"></div>
            </a>
            
            <!-- Duyurular -->
            <a href="duyurular_mobil" class="nav-item">
                <i class="fas fa-bullhorn"></i>
                <span class="nav-label">Duyurular</span>
                <div class="nav-indicator"></div>
            </a>
            
            <!-- Profil -->
            <a href="profil" class="nav-item">
                <i class="fas fa-user"></i>
                <span class="nav-label">Profil</span>
                <div class="nav-indicator"></div>
            </a>
        </div>
    </div>

    <!-- Fiyat Düzenleme Modalı -->
    <div id="priceEditModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-[70]">
        <div class="bg-white rounded-xl p-6 w-11/12 max-w-sm mx-auto relative">
            <h3 class="text-lg font-bold text-gray-900 mb-4">Fiyat Düzenle</h3>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Yeni Satış Fiyatı</label>
                <input type="number" id="newPriceInput" step="0.01" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-green-500 focus:border-green-500 outline-none">
            </div>
            <div class="flex gap-3">
                <button onclick="closePriceEditModal()" class="flex-1 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg font-medium hover:bg-gray-200 transition-colors">İptal</button>
                <button onclick="savePrice()" class="flex-1 px-4 py-2 bg-green-600 text-white rounded-lg font-medium hover:bg-green-700 transition-colors">Kaydet</button>
            </div>
        </div>
    </div>

    <script>
        // Yetki kontrolü
        const canEditPrice = <?php echo $can_edit_price ? 'true' : 'false'; ?>;
        const vapidPublicKey = '<?php echo htmlspecialchars($vapid_public_key, ENT_QUOTES, 'UTF-8'); ?>';
        let currentEditProductId = null;
        let currentProductId = null;

        // Göreceli zaman formatlama
        function formatRelativeTime(dateString) {
            if (!dateString) return '';
            const date = new Date(dateString);
            if (Number.isNaN(date.getTime())) return '';
            const diffMs = Date.now() - date.getTime();
            if (diffMs < 60000) return 'az önce';
            const diffMinutes = Math.floor(diffMs / 60000);
            if (diffMinutes < 60) return `${diffMinutes} dk önce`;
            const diffHours = Math.floor(diffMinutes / 60);
            if (diffHours < 24) return `${diffHours} saat önce`;
            const diffDays = Math.floor(diffHours / 24);
            if (diffDays < 30) return `${diffDays} gün önce`;
            const diffMonths = Math.floor(diffDays / 30);
            if (diffMonths < 12) return `${diffMonths} ay önce`;
            const diffYears = Math.floor(diffMonths / 12);
            return `${diffYears} yıl önce`;
        }

        // Fiyat düzenleme modalını aç
        function openPriceEditor(productId, currentPrice) {
            if (!canEditPrice) return;
            currentEditProductId = productId;
            const current = Number(currentPrice ?? 0).toFixed(2);
            document.getElementById('newPriceInput').value = current;
            document.getElementById('priceEditModal').classList.remove('hidden');
            document.getElementById('priceEditModal').classList.add('flex');
            
            // Inputa odaklan
            setTimeout(() => {
                const input = document.getElementById('newPriceInput');
                input.focus();
                input.select();
            }, 100);
        }

        function closePriceEditModal() {
            document.getElementById('priceEditModal').classList.add('hidden');
            document.getElementById('priceEditModal').classList.remove('flex');
            currentEditProductId = null;
        }

        function savePrice() {
            if (!currentEditProductId) return;
            
            const input = document.getElementById('newPriceInput');
            const newPrice = parseFloat(input.value);
            
            if (Number.isNaN(newPrice) || newPrice < 0) {
                alert('Lütfen geçerli bir fiyat girin');
                return;
            }
            
            updateProductPrice(currentEditProductId, newPrice);
            closePriceEditModal();
        }

        const priceUpdateInProgress = new Set();
        function updateProductPrice(productId, newPrice) {
            if (priceUpdateInProgress.has(productId)) return;
            priceUpdateInProgress.add(productId);
            
            fetch('index.php?action=update_price', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ id: productId, fiyat: newPrice })
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                if (data.success && data.product) {
                    applyUpdatedPrice(data.product.id, parseFloat(data.product.fiyat));
                    alert(data.message || 'Fiyat güncellendi');
                } else {
                    alert('Fiyat güncellenemedi: ' + (data.message || 'Bilinmeyen hata'));
                }
            })
            .catch(error => {
                console.error('Fiyat güncelleme hatası:', error);
                alert('Fiyat güncellenemedi: ' + error.message);
            })
            .finally(() => {
                priceUpdateInProgress.delete(productId);
            });
        }
        
        function applyUpdatedPrice(productId, updatedPrice) {
            if (Number.isNaN(updatedPrice)) return;
            const formattedPrice = updatedPrice.toLocaleString('tr-TR', { minimumFractionDigits: 2 });
            
            // Arama sonuçlarındaki fiyatı güncelle
            const priceElements = document.querySelectorAll(`[data-product-id="${productId}"] .price-text`);
            priceElements.forEach(el => {
                el.textContent = `${formattedPrice} ₺`;
            });
            
            // Modal açıksa oradaki fiyatı da güncelle
            const modalPrice = document.getElementById('currentSalesPrice');
            if (modalPrice && currentProductId === productId) {
                modalPrice.textContent = `${formattedPrice} ₺`;
                // Fiyat geçmişini yeniden yükle
                loadPriceHistory(productId);
            }
        }

        let searchTimeout;

        let isSearching = false;
        let isListening = false;
        let barcodeScanAnimationId = null;
        const supportsSpeechRecognition = !!(window.SpeechRecognition || window.webkitSpeechRecognition);
        const supportsBarcodeDetector = typeof window.BarcodeDetector === 'function';
        
        function urlBase64ToUint8Array(base64String) {
            if (!base64String) return new Uint8Array();
            const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
            const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
            const rawData = window.atob(base64);
            return Uint8Array.from([...rawData].map(char => char.charCodeAt(0)));
        }
        
        // Sesli Yazma Fonksiyonu
        function startVoiceSearch(evt) {
            const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
            
            if (!SpeechRecognition) {
                alert('Cihazınız sesli aramayı desteklemiyor.');
                return;
            }
            
            const recognition = new SpeechRecognition();
            recognition.lang = 'tr-TR';
            recognition.continuous = false;
            recognition.interimResults = true;
            
            const btn = (evt && (evt.currentTarget || evt.target.closest('button'))) || document.getElementById('voiceSearchButton');
            const originalIcon = btn.innerHTML;
            
            recognition.onstart = () => {
                isListening = true;
                btn.innerHTML = '<i class="fas fa-microphone-slash text-lg"></i>';
                btn.classList.add('text-red-600', 'bg-red-50');
            };
            
            recognition.onresult = (event) => {
                let transcript = '';
                for (let i = event.resultIndex; i < event.results.length; i++) {
                    transcript += event.results[i][0].transcript;
                }
                document.getElementById('searchInput').value = transcript;
            };
            
            recognition.onend = () => {
                isListening = false;
                btn.innerHTML = originalIcon;
                btn.classList.remove('text-red-600', 'bg-red-50');
                liveSearch(document.getElementById('searchInput').value);
            };
            
            recognition.onerror = (event) => {
                console.error('Sesli yazma hatası:', event.error);
                btn.innerHTML = originalIcon;
                btn.classList.remove('text-red-600', 'bg-red-50');
                isListening = false;
            };
            
            recognition.start();
        }
        
        // Live search fonksiyonu - AJAX ile
        function liveSearch(query) {
            clearTimeout(searchTimeout);
            
            if (query.length < 2 && !/^\d+$/.test(query)) {
                if (query.length === 0) {
                    // Sonuçları temizle
                    document.querySelector('.mobile-content .px-4').innerHTML = `
                        <div class="text-center py-12">
                            <i class="fas fa-search text-gray-300 text-6xl mb-4"></i>
                            <h3 class="text-lg font-semibold text-gray-700 mb-2">Arama Yapın</h3>
                            <p class="text-gray-500 mb-6">Ürün adı, açıklama, barkod veya duyuru başlığı arayabilirsiniz</p>
                            
                            <div class="space-y-2">
                                <p class="text-sm font-medium text-gray-600 mb-3">Popüler Aramalar:</p>
                                <div class="flex flex-wrap gap-2 justify-center">
                                    <button onclick="quickSearch('fındık')" class="px-3 py-1 bg-blue-100 text-blue-700 rounded-full text-sm hover:bg-blue-200 transition-colors">Fındık</button>
                                    <button onclick="quickSearch('antep')" class="px-3 py-1 bg-green-100 text-green-700 rounded-full text-sm hover:bg-green-200 transition-colors">Antep Fıstığı</button>
                                    <button onclick="quickSearch('ceviz')" class="px-3 py-1 bg-amber-100 text-amber-700 rounded-full text-sm hover:bg-amber-200 transition-colors">Ceviz</button>
                                    <button onclick="quickSearch('kaju')" class="px-3 py-1 bg-purple-100 text-purple-700 rounded-full text-sm hover:bg-purple-200 transition-colors">Kaju</button>
                                </div>
                            </div>
                        </div>
                    `;
                }
                return;
            }
            
            searchTimeout = setTimeout(() => {
                if (isSearching) return;
                isSearching = true;
                
                // Loading göster
                document.querySelector('.mobile-content .px-4').innerHTML = `
                    <div class="text-center py-12">
                        <i class="fas fa-spinner fa-spin text-purple-500 text-4xl mb-4"></i>
                        <p class="text-gray-600">Aranıyor...</p>
                    </div>
                `;
                
                // AJAX arama
                fetch(`index.php?action=search&q=${encodeURIComponent(query)}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            displaySearchResults(query, data.urunler, data.duyurular);
                        } else {
                            document.querySelector('.mobile-content .px-4').innerHTML = `
                                <div class="text-center py-12">
                                    <i class="fas fa-exclamation-triangle text-red-500 text-4xl mb-4"></i>
                                    <p class="text-gray-600">Arama hatası: ${data.message}</p>
                                </div>
                            `;
                        }
                        isSearching = false;
                    })
                    .catch(error => {
                        console.error('Arama hatası:', error);
                        document.querySelector('.mobile-content .px-4').innerHTML = `
                            <div class="text-center py-12">
                                <i class="fas fa-exclamation-triangle text-red-500 text-4xl mb-4"></i>
                                <p class="text-gray-600">Arama sırasında hata oluştu</p>
                            </div>
                        `;
                        isSearching = false;
                    });
            }, 500);
        }
        
        // Arama sonuçlarını göster
        function displaySearchResults(query, urunler, duyurular) {
            let html = '';
            
            if (urunler.length > 0) {
                html += `
                    <div class="mb-6">
                        <h3 class="font-semibold text-gray-900 mb-3 flex items-center">
                            <i class="fas fa-box mr-2 text-blue-600"></i>
                            Ürünler (${urunler.length})
                        </h3>
                        <div class="space-y-3">
                `;
                
                urunler.forEach(urun => {
                    const updatedDate = urun.guncelleme_tarihi || urun.guncelleme || urun.updated_at;
                    const relativeTime = formatRelativeTime(updatedDate);
                    const numericPrice = Number(urun.fiyat ?? 0);
                    
                    html += `
                        <div class="search-result bg-white rounded-xl shadow-sm border border-gray-100 p-2.5" data-updated="${updatedDate}" data-product-id="${urun.id}">
                            <div class="flex items-center gap-3">
                                <div class="w-14 h-14 rounded-lg overflow-hidden border border-gray-200 bg-gradient-to-br from-blue-50 via-indigo-50 to-purple-50 flex items-center justify-center flex-shrink-0">
                                    ${urun.resim ? `<img src="${urun.resim}" alt="${urun.ad}" class="w-full h-full object-cover">` : '<i class="fas fa-image text-gray-300 text-sm"></i>'}
                                </div>
                                <div class="flex-1 min-w-0">
                                    <h4 class="font-semibold text-gray-900 text-xs mb-0.5 line-clamp-2">${urun.ad}</h4>
                                    
                                    <div class="flex items-center gap-1.5 mb-0.5 flex-wrap">
                                        <span class="category-badge text-[10px]">
                                            <i class="fas fa-tag"></i>
                                            ${urun.kategori_ad || 'Kategori Yok'}
                                        </span>
                                        ${urun.sira_no ? `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-gray-100 text-gray-700 text-[10px] font-semibold"><i class="fas fa-hashtag text-[9px]"></i>${urun.sira_no}</span>` : ''}
                                        ${urun.barkod ? `<span class="text-[10px] text-gray-500 font-mono">${urun.barkod.slice(-6)}</span>` : ''}
                                    </div>

                                    ${relativeTime ? `
                                        <div class="text-[9px] text-gray-400 flex items-center gap-1 relative-time">
                                            <i class="fas fa-clock text-[9px]"></i>
                                            ${relativeTime}
                                        </div>
                                    ` : ''}
                                </div>
                                
                                <div class="flex items-center gap-1.5 flex-shrink-0 price-wrapper">
                                    <div class="price-section">
                                        <div class="price-text text-sm">
                                            ${numericPrice.toLocaleString('tr-TR', {minimumFractionDigits: 2})} ₺
                                        </div>
                                        ${canEditPrice ? `<button type="button" class="price-edit-btn text-xs" data-product-id="${urun.id}" data-price="${numericPrice}"><i class="fas fa-pen"></i></button>` : ''}
                                    </div>
                                    <i class="fas fa-chevron-right chevron-icon text-sm"></i>
                                </div>
                            </div>
                        </div>
                    `;
                });
                
                html += '</div></div>';
            }
            
            if (duyurular.length > 0) {
                html += `
                    <div class="mb-6">
                        <h3 class="font-semibold text-gray-900 mb-3 flex items-center">
                            <i class="fas fa-bullhorn mr-2 text-amber-600"></i>
                            Duyurular (${duyurular.length})
                        </h3>
                        <div class="space-y-3">
                `;
                
                duyurular.forEach(duyuru => {
                    html += `
                        <div class="search-result bg-white rounded-xl shadow-sm border border-gray-100 p-2.5" onclick="showAnnouncementDetail(${duyuru.id})">
                            <div class="flex items-start gap-2">
                                <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-red-600 to-red-700 flex items-center justify-center flex-shrink-0">
                                    <i class="fas fa-bullhorn text-white text-xs"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <h4 class="font-semibold text-gray-900 text-xs mb-0.5 line-clamp-1">${duyuru.baslik}</h4>
                                    <p class="text-[10px] text-gray-600 mb-1 line-clamp-2">${duyuru.icerik.substring(0, 80)}...</p>
                                    <div class="flex items-center gap-1.5 text-[10px]">
                                        <span class="text-gray-500">${duyuru.ad} ${duyuru.soyad}</span>
                                        <span class="text-gray-400">•</span>
                                        <span class="text-gray-500">${new Date(duyuru.olusturma_tarihi).toLocaleDateString('tr-TR')}</span>
                                    </div>
                                </div>
                                <i class="fas fa-chevron-right text-gray-400 text-sm"></i>
                            </div>
                        </div>
                    `;
                });
                
                html += '</div></div>';
            }
            
            if (urunler.length === 0 && duyurular.length === 0) {
                html += `
                    <div class="text-center py-12">
                        <i class="fas fa-search text-gray-300 text-6xl mb-4"></i>
                        <h3 class="text-lg font-semibold text-gray-700 mb-2">Sonuç bulunamadı</h3>
                        <p class="text-gray-500 mb-4">"${query}" için hiçbir sonuç bulunamadı</p>
                        <button onclick="clearSearch()" class="px-4 py-2 bg-purple-600 text-white rounded-lg text-sm hover:bg-purple-700 transition-colors">Aramayı Temizle</button>
                    </div>
                `;
            }
            
            document.querySelector('.mobile-content .px-4').innerHTML = html;
        }
        
        // Barkod tarama fonksiyonu
        function startBarcodeScanner() {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                alert('Kamera erişimi desteklenmiyor. Lütfen barkodu manuel girin.');
                return;
            }
            
            navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } })
                .then(stream => {
                    const modal = document.createElement('div');
                    modal.className = 'fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center z-50';
                    modal.innerHTML = `
                        <div class="bg-white rounded-lg p-6 max-w-sm w-full mx-4 space-y-4">
                            <div class="text-center">
                                <h3 class="text-lg font-bold mb-1">Barkod Tarama</h3>
                                <p class="text-sm text-gray-600">Barkodu kameranın önüne tutun</p>
                                <p class="text-xs text-gray-500 ${supportsBarcodeDetector ? 'hidden' : ''}" data-barcode-help>
                                    Bu cihaz barkod okumayı desteklemiyor. Lütfen "Manuel Gir" butonunu kullanın.
                                </p>
                            </div>
                            <video id="barcodeVideo" class="w-full rounded-lg bg-black" autoplay playsinline></video>
                            <div class="flex gap-2">
                                <button onclick="closeBarcodeScanner()" class="flex-1 px-4 py-2 bg-gray-500 text-white rounded-lg">İptal</button>
                                <button onclick="manualBarcodeInput()" class="flex-1 px-4 py-2 bg-green-600 text-white rounded-lg">Manuel Gir</button>
                            </div>
                        </div>
                    `;
                    
                    document.body.appendChild(modal);
                    const video = modal.querySelector('#barcodeVideo');
                    video.srcObject = stream;
                    
                    window.currentStream = stream;
                    window.barcodeModal = modal;
                    
                    if (supportsBarcodeDetector) {
                        const detector = new BarcodeDetector({
                            formats: ['ean_13', 'ean_8', 'code_128', 'code_39', 'qr_code', 'upc_a', 'upc_e']
                        });
                        
                        const scanFrame = () => {
                            if (!window.barcodeModal) return;
                            detector.detect(video)
                                .then(barcodes => {
                                    if (barcodes && barcodes.length > 0) {
                                        const value = barcodes[0].rawValue;
                                        if (value) {
                                            document.getElementById('searchInput').value = value;
                                            closeBarcodeScanner();
                                            liveSearch(value);
                                            return;
                                        }
                                    }
                                    barcodeScanAnimationId = requestAnimationFrame(scanFrame);
                                })
                                .catch(() => {
                                    barcodeScanAnimationId = requestAnimationFrame(scanFrame);
                                });
                        };
                        
                        const startScan = () => {
                            if (!window.barcodeModal) return;
                            barcodeScanAnimationId = requestAnimationFrame(scanFrame);
                        };
                        
                        if (video.readyState >= 2) {
                            startScan();
                        } else {
                            video.addEventListener('loadeddata', () => startScan(), { once: true });
                        }
                    }
                    
                    video.addEventListener('loadedmetadata', () => {
                        video.play().catch(() => {});
                    }, { once: true });
                    if (video.readyState >= 2) {
                        video.play().catch(() => {});
                    }
                })
                .catch(error => {
                    console.error('Kamera erişim hatası:', error);
                    alert('Kamera erişimi reddedildi. Lütfen barkodu manuel olarak girin.');
                });
        }
        
        // Manuel barkod girişi
        function manualBarcodeInput() {
            const barcode = prompt('Barkod değerini girin:');
            if (barcode) {
                document.getElementById('searchInput').value = barcode;
                closeBarcodeScanner();
                liveSearch(barcode);
            }
        }
        
        // Barkod tarama kapatma
        function closeBarcodeScanner() {
            if (barcodeScanAnimationId) {
                cancelAnimationFrame(barcodeScanAnimationId);
                barcodeScanAnimationId = null;
            }
            if (window.currentStream) {
                window.currentStream.getTracks().forEach(track => track.stop());
                window.currentStream = null;
            }
            if (window.barcodeModal) {
                document.body.removeChild(window.barcodeModal);
                window.barcodeModal = null;
            }
        }
        
        // Manuel barkod girişi
        function manualBarcode() {
            closeBarcodeScanner();
            const barcode = prompt('Barkod numarasını girin:');
            if (barcode && barcode.trim()) {
                document.getElementById('searchInput').value = barcode.trim();
                liveSearch(barcode.trim());
            }
        }
        
        function quickSearch(term) {
            document.getElementById('searchInput').value = term;
            liveSearch(term);
        }
        
        function clearSearch() {
            window.location.href = 'ara';
        }
        
        function showProductDetail(productId) {
            currentProductId = productId;
            
            // AJAX ile ürün detayını getir
            fetch(`index.php?action=get_product&id=${productId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const product = data.product;
                        
                        // Modal bilgilerini doldur
                        document.getElementById('modalProductName').textContent = product.ad;
                        document.getElementById('modalProductTitle').textContent = product.ad;
                        document.getElementById('modalProductCategory').textContent = product.kategori_ad || 'Kategori Yok';
                        document.getElementById('modalProductBarcode').textContent = product.barkod ? `Barkod: ${product.barkod}` : '';
                        const siraEl = document.getElementById('modalProductSiraNo');
                        if (siraEl) {
                            siraEl.textContent = product.sira_no ? `Sıra No: ${product.sira_no}` : '';
                        }
                        document.getElementById('modalProductUpdated').textContent = product.guncelleme_tarihi ? `Güncelleme: ${formatRelativeTime(product.guncelleme_tarihi)}` : '';
                        
                        // Resim
                        const imageContainer = document.getElementById('modalProductImage');
                        if (product.resim) {
                            imageContainer.innerHTML = `<img src="${product.resim}" alt="${product.ad}" class="w-full h-full object-cover">`;
                        } else {
                            imageContainer.innerHTML = '<i class="fas fa-image text-gray-300 text-lg"></i>';
                        }
                        
                        // Fiyatları güncelle
                        document.getElementById('currentSalesPrice').textContent = `${parseFloat(product.fiyat).toLocaleString('tr-TR', {minimumFractionDigits: 2})} ₺`;
                        document.getElementById('currentPurchasePrice').textContent = `${parseFloat(product.satin_alma_fiyati || 0).toLocaleString('tr-TR', {minimumFractionDigits: 2})} ₺`;
                        
                        // Fiyat geçmişini yükle
                        loadPriceHistory(productId);
                        
                        // Modalı göster
                        document.getElementById('productDetailModal').classList.remove('hidden');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Ürün detayı yüklenirken hata oluştu');
                });
        }
        
        function closeProductDetail() {
            document.getElementById('productDetailModal').classList.add('hidden');
            currentProductId = null;
        }
        
        function showTab(tab) {
            document.getElementById('tabSatis').className = 'flex-1 py-2 px-3 text-xs font-medium text-center border-b-2 border-transparent text-gray-500';
            document.getElementById('tabSatin').className = 'flex-1 py-2 px-3 text-xs font-medium text-center border-b-2 border-transparent text-gray-500';
            
            document.getElementById('contentSatis').classList.add('hidden');
            document.getElementById('contentSatin').classList.add('hidden');
            
            if (tab === 'satis') {
                document.getElementById('tabSatis').className = 'flex-1 py-2 px-3 text-xs font-medium text-center border-b-2 border-green-500 text-green-600 bg-white';
                document.getElementById('contentSatis').classList.remove('hidden');
            } else {
                document.getElementById('tabSatin').className = 'flex-1 py-2 px-3 text-xs font-medium text-center border-b-2 border-orange-500 text-orange-600 bg-white';
                document.getElementById('contentSatin').classList.remove('hidden');
            }
        }
        
        function loadPriceHistory(productId) {
            fetch(`index.php?action=get_price_history&id=${productId}`)
                .then(response => response.json())
                .then(data => {
                    const historyContainer = document.getElementById('priceHistory');
                    const purchaseHistoryContainer = document.getElementById('purchasePriceHistory');
                    
                    if (data.success && data.history.length > 0) {
                        historyContainer.innerHTML = data.history.map(item => `
                            <div class="bg-white p-2 rounded border border-gray-100">
                                <div class="font-semibold text-gray-900">${parseFloat(item.yeni_fiyat).toLocaleString('tr-TR', {minimumFractionDigits: 2})} ₺</div>
                                <div class="text-gray-600 mt-0.5">${item.aciklama || 'Fiyat güncellemesi'}</div>
                                <div class="text-gray-500 mt-0.5">${new Date(item.degisim_tarihi).toLocaleDateString('tr-TR')}</div>
                            </div>
                        `).join('');
                        
                        const purchaseHistory = data.history.filter(item => item.yeni_satin_alma_fiyati && item.yeni_satin_alma_fiyati > 0);
                        if (purchaseHistory.length > 0) {
                            purchaseHistoryContainer.innerHTML = purchaseHistory.map(item => `
                                <div class="bg-white p-2 rounded border border-gray-100">
                                    <div class="font-semibold text-gray-900">${parseFloat(item.yeni_satin_alma_fiyati).toLocaleString('tr-TR', {minimumFractionDigits: 2})} ₺</div>
                                    <div class="text-gray-600 mt-0.5">${item.aciklama || 'Satın alma fiyatı güncellemesi'}</div>
                                    <div class="text-gray-500 mt-0.5">${new Date(item.degisim_tarihi).toLocaleDateString('tr-TR')}</div>
                                </div>
                            `).join('');
                        } else {
                            purchaseHistoryContainer.innerHTML = '<div class="text-gray-500 text-center py-2">Satın alma fiyat geçmişi bulunamadı</div>';
                        }
                    } else {
                        historyContainer.innerHTML = '<div class="text-gray-500 text-center py-2">Fiyat geçmişi bulunamadı</div>';
                        purchaseHistoryContainer.innerHTML = '<div class="text-gray-500 text-center py-2">Satın alma fiyat geçmişi bulunamadı</div>';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('priceHistory').innerHTML = '<div class="text-red-500 text-center py-2">Fiyat geçmişi yüklenirken hata oluştu</div>';
                });
        }
        
        // Modal dışına tıklandığında kapat
        document.getElementById('productDetailModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeProductDetail();
            }
        });
        
        function showAnnouncementDetail(announcementId) {
            // Duyuru detayını göstermek için duyurular sayfasına git
            sessionStorage.setItem('openAnnouncementId', announcementId);
            window.location.href = 'duyurular_mobil';
        }
        
        document.addEventListener('DOMContentLoaded', () => {
            if (!supportsSpeechRecognition) {
                const voiceBtn = document.getElementById('voiceSearchButton');
                if (voiceBtn) {
                    voiceBtn.setAttribute('disabled', 'disabled');
                    voiceBtn.classList.add('opacity-40', 'cursor-not-allowed', 'pointer-events-none');
                    voiceBtn.setAttribute('title', 'Bu cihazda sesli arama desteklenmiyor');
                }
            }
            
        });
        
        
        
        // Ürün kartlarına ve fiyat düzenleme butonlarına click event listener ekle
        document.addEventListener('click', function(e) {
            // Fiyat düzenleme butonu kontrolü
            const editBtn = e.target.closest('.price-edit-btn');
            if (editBtn) {
                e.preventDefault();
                e.stopPropagation();
                const productId = editBtn.getAttribute('data-product-id');
                const price = editBtn.getAttribute('data-price');
                if (productId) {
                    openPriceEditor(parseInt(productId), parseFloat(price));
                }
                return;
            }

            // Ürün kartı kontrolü
            const searchResult = e.target.closest('.search-result[data-product-id]');
            if (searchResult) {
                const productId = searchResult.getAttribute('data-product-id');
                if (productId) {
                    showProductDetail(parseInt(productId));
                }
            }
        });
    </script>
</body>
</html>
