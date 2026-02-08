<?php
/**
 * Mobil Ürünler Sayfası
 * - Mobil cihazlar için optimize edilmiş
 * - Basit liste görünümü
 * - Ürün detay modalları
 */

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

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

$user_role = $_SESSION['user_role'] ?? 'kullanici';
$can_edit_price = in_array($user_role, ['admin', 'fiyat_editoru']);
$can_add_product = in_array($user_role, ['admin', 'fiyat_editoru']);
$can_manage_users = in_array($user_role, ['admin', 'fiyat_editoru']);
$vapid_public_key = '';
$vapid_file = __DIR__ . '/../../../config/vapid_keys.json';
if (file_exists($vapid_file)) {
    $vapid_data = json_decode(file_get_contents($vapid_file), true);
    $vapid_public_key = hicret_normalize_vapid_key($vapid_data['publicKey'] ?? '');
}

// Kullanıcının grubunu ve fiyat artışını getir
$user_group_markup = 0;
$user_group_name = 'Standart';
try {
    $user_id = $_SESSION['user_id'] ?? null;
    if ($user_id) {
        $stmt = $pdo->prepare("
            SELECT kg.fiyat_artisi, kg.ad 
            FROM kullanicilar k 
            LEFT JOIN kullanici_gruplari kg ON k.grup_id = kg.id 
            WHERE k.id = ?
        ");
        $stmt->execute([$user_id]);
        $user_group = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user_group) {
            $user_group_markup = floatval($user_group['fiyat_artisi'] ?? 0);
            $user_group_name = $user_group['ad'] ?? 'Standart';
        }
    }
} catch (PDOException $e) {
    // Hata durumunda varsayılan değerler kullanılır
}

// Kategorileri getir
$kategoriler = [];
try {
    $stmt = $pdo->query("SELECT * FROM kategoriler WHERE aktif = 1 ORDER BY ad ASC");
    $kategoriler = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Kategoriler yüklenemedi: " . $e->getMessage();
}

$basePath = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '\\/');
if ($basePath === '.' || $basePath === '/') {
    $basePath = '';
}

// Filtreleme
$kategori_id = isset($_GET['kategori']) ? intval($_GET['kategori']) : 0;
$arama = isset($_GET['arama']) ? trim($_GET['arama']) : '';

// Ürünleri getir
$urunler = [];
try {
    $where_conditions = ["u.aktif = 1"];
    $params = [];
    
    if ($kategori_id > 0) {
        $where_conditions[] = "u.kategori_id = ?";
        $params[] = $kategori_id;
    }
    
    if (!empty($arama)) {
        $where_conditions[] = "(u.ad LIKE ? OR u.aciklama LIKE ? OR (
            REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(u.ad), 'ı', 'i'), 'İ', 'i'), 'i̇', 'i'), 'ş', 's'), 'Ş', 's'), 'ğ', 'g'), 'Ğ', 'g'), 'ü', 'u'), 'Ü', 'u'), 'ö', 'o'), 'Ö', 'o'), 'ç', 'c'), 'Ç', 'c') COLLATE utf8mb4_general_ci LIKE ?
            OR REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(u.aciklama), 'ı', 'i'), 'İ', 'i'), 'i̇', 'i'), 'ş', 's'), 'Ş', 's'), 'ğ', 'g'), 'Ğ', 'g'), 'ü', 'u'), 'Ü', 'u'), 'ö', 'o'), 'Ö', 'o'), 'ç', 'c'), 'Ç', 'c') COLLATE utf8mb4_general_ci LIKE ?
        ))";
        $params[] = "%$arama%";
        $params[] = "%$arama%";

        $arama_norm = mb_strtolower($arama, 'UTF-8');
        $arama_norm = str_replace(['ı', 'İ', 'i̇'], ['i', 'i', 'i'], $arama_norm);
        $arama_norm = str_replace(['ş','Ş','ğ','Ğ','ü','Ü','ö','Ö','ç','Ç'], ['s','s','g','g','u','u','o','o','c','c'], $arama_norm);
        $arama_norm = trim($arama_norm);
        $params[] = "%$arama_norm%";
        $params[] = "%$arama_norm%";
    }
    
    $where_clause = implode(" AND ", $where_conditions);
    
    $sql = "SELECT u.*, k.ad as kategori_ad 
            FROM urunler u 
            LEFT JOIN kategoriler k ON u.kategori_id = k.id 
            WHERE $where_clause 
            ORDER BY u.guncelleme_tarihi DESC, u.sira_no ASC, u.ad ASC";
    
    $pageSize = 40;
    $sql .= " LIMIT " . (int)$pageSize;
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $urunler = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Ürünler yüklenemedi: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="theme-color" content="#16a34a">
    <link rel="manifest" href="/public/manifest.json">
    <link rel="apple-touch-icon" href="/frontend/images/logo-192.png">
    <title>Ürünler - Mobil | Hicret Kuruyemiş</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        body { 
            font-family: 'Inter', sans-serif;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        
        /* Mobil optimizasyonları */
        .mobile-header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 50;
            background: white;
            border-bottom: 1px solid #e5e7eb;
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
            margin-top: calc(90px + env(safe-area-inset-top)); /* Header yüksekliği (arama) + safe-area */
            padding-bottom: 70px; /* Alt menü için yer */
            transition: margin-top 0.3s ease;
        }
        
        .mobile-content.search-open {
            margin-top: calc(200px + env(safe-area-inset-top)); /* Header + Arama bölümü + safe-area */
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
        
        .product-card {
            background: #ffffff;
            border-radius: 1.125rem;
            border: 1px solid rgba(0, 0, 0, 0.06);
            padding: 1rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08), 0 2px 6px rgba(0, 0, 0, 0.04);
            transition: box-shadow 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            touch-action: manipulation;
            -ms-user-select: none;
            -webkit-user-select: none;
            user-select: none;
        }
        
        .product-card * {
            -ms-user-select: none;
            -webkit-user-select: none;
            user-select: none;
        }
        
        .product-card:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12), 0 8px 16px rgba(0, 0, 0, 0.06);
        }
        
        .product-card:active {
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        }
        
        /* Modal Animasyonları */
        .modal-enter {
            animation: modalEnter 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        
        @keyframes modalEnter {
            from {
                opacity: 0;
                transform: translateY(40px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Modal Tasarımı */
        .modal-container {
            background: #ffffff;
            border-radius: 1.5rem 1.5rem 0 0;
            box-shadow: 0 -8px 32px rgba(0, 0, 0, 0.15), 0 -4px 16px rgba(0, 0, 0, 0.08);
        }
        
        .modal-header {
            background: linear-gradient(135deg, #16a34a 0%, #15803d 100%);
            border-radius: 1.5rem 1.5rem 0 0;
            padding: 1.5rem;
            box-shadow: 0 2px 8px rgba(22, 163, 74, 0.2);
        }
        
        .modal-close-btn {
            width: 2.5rem;
            height: 2.5rem;
            border-radius: 0.75rem;
            background: rgba(255, 255, 255, 0.2);
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .modal-close-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: scale(1.05);
        }
        
        .modal-close-btn:active {
            transform: scale(0.95);
        }
        
        /* Masaüstü için modal tam ekran */
        @media (min-width: 768px) {
            #productDetailModal {
                align-items: center !important;
                justify-content: center !important;
            }
            
            .modal-container {
                width: 90% !important;
                max-width: 900px !important;
                max-height: 90vh !important;
                border-radius: 1.5rem !important;
            }
            
            .modal-header {
                border-radius: 1.5rem 1.5rem 0 0 !important;
            }
            
            /* Masaüstüde yazı boyutlarını büyüt */
            .product-card h3 {
                font-size: 0.95rem !important;
            }
            
            .product-card .category-badge {
                font-size: 0.75rem !important;
            }
            
            .product-card .update-time,
            .product-card .text-\[10px\] {
                font-size: 0.8rem !important;
            }
            
            .product-card .price-text {
                font-size: 1rem !important;
            }
            
            .product-card .price-edit-btn {
                font-size: 0.875rem !important;
            }
        }
        
        .modal-tab {
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            border-bottom-width: 2px;
            font-weight: 500;
        }
        
        .modal-tab.active {
            color: #16a34a;
            border-bottom-color: #16a34a;
            background: rgba(22, 163, 74, 0.05);
        }
        
        .modal-tab:not(.active) {
            color: #9ca3af;
            border-bottom-color: transparent;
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
        
        .modal-tab:hover:not(.active) {
            color: #6b7280;
        }
        
        .price-display {
            font-size: 2rem;
            font-weight: 700;
            letter-spacing: -0.5px;
        }
        
        .price-history-item {
            background: #f9fafb;
            border-radius: 0.875rem;
            padding: 0.875rem;
            border: 1px solid rgba(0, 0, 0, 0.04);
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .price-history-item:hover {
            background: #f3f4f6;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.06);
        }
        
        .product-image {
            border-radius: 0.875rem;
            background: linear-gradient(135deg, #f0f4f8 0%, #d9e2ec 100%);
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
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
        
        /* Checkbox sadece seçim modunda alan kaplasın */
        .product-checkbox {
            width: 1.25rem;
            height: 1.25rem;
            margin: 0;
            padding: 0;
            border: none;
            flex-shrink: 0;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.2s ease;
        }
        
        body:not(.selection-mode) .product-checkbox:not(:checked) {
            display: none;
        }
        
        body.selection-mode .product-checkbox,
        .product-checkbox:checked {
            display: inline-flex;
            opacity: 1;
            pointer-events: auto;
        }
        
        /* Checkbox container */
        .product-card > .flex {
            position: relative;
        }
        
        /* Dropdown animasyonu */
        .dropdown-menu {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
        }
        
        .dropdown-menu.open {
            max-height: 300px;
        }
        
        /* Modal animasyonları */
        .modal-enter {
            animation: modalEnter 0.3s ease-out;
        }
        
        @keyframes modalEnter {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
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
                    value="<?php echo htmlspecialchars($arama); ?>"
                    placeholder="Ürün, kategori ara..." 
                    class="w-full pl-9 pr-6 py-2 border border-green-400 rounded-lg text-sm text-gray-900 bg-white focus:outline-none focus:border-white focus:ring-2 focus:ring-white/30 transition-all"
                    oninput="liveSearch(this.value)"
                >
                <i class="fas fa-search absolute left-3 text-gray-400 text-sm"></i>
                
                <!-- Kategoriler Butonu -->
                <div class="flex items-center gap-1">
                    <button type="button" onclick="toggleCategoryDropdown()" class="p-2 text-white hover:bg-white/20 rounded-lg transition-colors" title="Kategoriler">
                        <i class="fas fa-list text-lg"></i>
                    </button>
                </div>
                
                <!-- Ürün Ekleme Butonu (Yetkili Kullanıcılar İçin) -->
                <?php if ($can_add_product): ?>
                <button type="button" onclick="openAddProductModal()" class="p-2 text-white hover:bg-white/20 rounded-lg transition-colors ml-2" title="Ürün Ekle">
                    <i class="fas fa-plus text-lg"></i>
                </button>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Seçili Kategori Badge -->
        <div id="selectedCategoryBadge" class="hidden px-4 pb-3">
            <div class="inline-flex items-center gap-2 bg-white/20 backdrop-blur-sm px-3 py-1.5 rounded-full">
                <i class="fas fa-tag text-xs"></i>
                <span id="selectedCategoryName" class="text-xs font-semibold">Kategori</span>
                <button onclick="clearCategory()" class="ml-1 hover:bg-white/20 rounded-full p-0.5 transition-colors">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
        </div>
        
        <!-- Kategori Dropdown Menü -->
        <div id="categoryDropdown" class="hidden absolute top-20 left-4 right-4 bg-white border border-gray-300 rounded-lg shadow-lg z-[60] max-h-60 overflow-y-auto">
            <button onclick="selectCategory(0, 'Tüm Kategoriler')" class="w-full px-4 py-2 text-left text-sm hover:bg-green-50 border-b border-gray-100 transition-colors">
                Tüm Kategoriler
            </button>
            <?php foreach ($kategoriler as $kat): ?>
                <button data-category-id="<?php echo $kat['id']; ?>" data-category-name="<?php echo htmlspecialchars($kat['ad']); ?>" class="category-select-btn w-full px-4 py-2 text-left text-sm hover:bg-green-50 border-b border-gray-100 transition-colors">
                    <?php echo htmlspecialchars($kat['ad']); ?>
                </button>
            <?php endforeach; ?>
        </div>
        
    </div>

    <!-- Toplu Fiyat Güncelleme Toolbar (Yetkili Kullanıcılar İçin) -->
    <?php if ($can_edit_price): ?>
    <div id="bulkPriceToolbar" class="hidden fixed bottom-20 left-0 right-0 bg-white border-t border-gray-200 shadow-lg z-40">
        <div class="px-3 py-2">
            <div class="flex items-center justify-between mb-2">
                <span id="selectedCount" class="text-sm font-semibold text-gray-700">0 seçildi</span>
            </div>

            <div class="grid grid-cols-4 gap-2">
                <button onclick="selectAllVisibleProducts()" class="flex flex-col items-center justify-center py-2 rounded-lg bg-gray-100 text-gray-700 hover:bg-gray-200 transition-colors">
                    <i class="fas fa-check-double text-sm"></i>
                    <span class="text-[10px] leading-3 mt-1">Tümü</span>
                </button>
                <button onclick="clearBulkSelection()" class="flex flex-col items-center justify-center py-2 rounded-lg bg-gray-100 text-gray-700 hover:bg-gray-200 transition-colors">
                    <i class="fas fa-eraser text-sm"></i>
                    <span class="text-[10px] leading-3 mt-1">Temizle</span>
                </button>
                <button onclick="openEditProductFromSelection()" class="flex flex-col items-center justify-center py-2 rounded-lg bg-blue-600 text-white hover:bg-blue-700 transition-colors">
                    <i class="fas fa-pen text-sm"></i>
                    <span class="text-[10px] leading-3 mt-1">Düzenle</span>
                </button>
                <button onclick="openBulkSetPricesModal()" class="flex flex-col items-center justify-center py-2 rounded-lg bg-green-600 text-white hover:bg-green-700 transition-colors">
                    <i class="fas fa-tag text-sm"></i>
                    <span class="text-[10px] leading-3 mt-1">Fiyat</span>
                </button>
            </div>

            <?php if (isset($_SESSION['user_id']) && (int)$_SESSION['user_id'] === 20): ?>
            <div class="mt-2">
                <button onclick="bulkDeleteSelectedProducts()" class="w-full flex items-center justify-center gap-2 py-2 rounded-lg bg-red-600 text-white hover:bg-red-700 transition-colors">
                    <i class="fas fa-trash text-sm"></i>
                    <span class="text-sm font-semibold">Toplu Sil</span>
                </button>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Ana İçerik -->
    <div class="mobile-content">
        <div class="px-4">
            <!-- Ürünler Listesi -->
            <?php if (empty($urunler)): ?>
                <div class="text-center py-12">
                    <i class="fas fa-box-open text-gray-300 text-6xl mb-4"></i>
                    <h3 class="text-lg font-semibold text-gray-700 mb-2">Ürün bulunamadı</h3>
                    <p class="text-gray-500">Arama kriterlerinizi değiştirmeyi deneyin</p>
                </div>
            <?php else: ?>
                <div class="space-y-2.5">
                    <?php foreach ($urunler as $urun): 
                        $updateTime = '';
                        if (!empty($urun['guncelleme_tarihi'])) {
                            $date = new DateTime($urun['guncelleme_tarihi']);
                            $now = new DateTime();
                            $diff = $now->diff($date);
                            if ($diff->days == 0 && $diff->h == 0 && $diff->i < 60) {
                                $updateTime = 'az önce';
                            } elseif ($diff->days == 0 && $diff->h < 24) {
                                $updateTime = $diff->h . ' saat önce';
                            } elseif ($diff->days < 7) {
                                $updateTime = $diff->days . ' gün önce';
                            } else {
                                $updateTime = $date->format('d.m.y');
                            }
                        }
                    ?>
                        <div class="product-card" data-product-id="<?php echo $urun['id']; ?>" data-updated="<?php echo htmlspecialchars($urun['guncelleme_tarihi'] ?? ''); ?>" data-price="<?php echo floatval($urun['fiyat'] ?? 0); ?>">
                            <div class="flex items-center gap-3">
                                <!-- Checkbox (Her Zaman Görünür) -->
                                <input type="checkbox" class="product-checkbox w-5 h-5 rounded border-gray-300 text-green-600 focus:ring-green-500 cursor-pointer" data-product-id="<?php echo intval($urun['id']); ?>" data-price="<?php echo floatval($urun['fiyat'] ?? 0); ?>" <?php echo !$can_edit_price ? 'disabled' : ''; ?>>

                                <div class="flex items-center gap-3 flex-1 min-w-0">
                                    <!-- Ürün Resmi -->
                                    <div class="product-image w-14 h-14 flex-shrink-0">
                                        <?php if (!empty($urun['resim']) && file_exists(__DIR__ . '/../../' . $urun['resim'])): ?>
                                            <img src="<?php echo htmlspecialchars($urun['resim']); ?>" alt="<?php echo htmlspecialchars($urun['ad']); ?>">
                                        <?php else: ?>
                                            <i class="fas fa-image text-gray-300 text-sm"></i>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Ürün Bilgileri -->
                                    <div class="flex-1 min-w-0">
                                        <h3 class="font-semibold text-gray-900 text-xs mb-0.5">
                                            <?php echo htmlspecialchars($urun['ad']); ?>
                                        </h3>
                                    
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="category-badge text-[10px]">
                                            <i class="fas fa-tag"></i>
                                            <?php echo htmlspecialchars($urun['kategori_ad'] ?? 'Kategori Yok'); ?>
                                        </span>

                                        <span class="inline-flex items-center justify-center min-w-[1.75rem] px-1.5 h-5 rounded-md bg-gray-100 text-gray-700 text-[10px]">
                                            <?php echo htmlspecialchars((string)($urun['sira_no'] ?? '-')); ?>
                                        </span>
                                        
                                        <span class="update-time text-[10px] text-gray-500">
                                            <i class="fas fa-clock text-gray-400" style="font-size: 0.55rem;"></i>
                                            <span class="relative-time"><?php echo $updateTime ?: 'bilinmiyor'; ?></span>
                                        </span>
                                    </div>
                                </div>
                                </div>

                                <!-- Sağ Taraf: Fiyat ve Ok İkonu -->
                                <div class="flex items-center gap-1.5 flex-shrink-0 price-wrapper">
                                    <div class="price-section">
                                        <?php 
                                            $original_price = floatval($urun['fiyat'] ?? 0);
                                            $display_price = $original_price + $user_group_markup;
                                        ?>
                                        <div class="price-text text-sm product-price" data-original-price="<?php echo $original_price; ?>" data-product-id="<?php echo intval($urun['id']); ?>">
                                            <?php echo number_format($display_price, 2, ',', '.'); ?> ₺
                                        </div>
                                        <?php if ($can_edit_price): ?>
                                            <button type="button" class="price-edit-btn text-xs" data-product-id="<?php echo intval($urun['id']); ?>" data-price="<?php echo $original_price; ?>">
                                                <i class="fas fa-pen"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                    <i class="fas fa-chevron-right chevron-icon text-sm"></i>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Alt Menü (Bottom Navigation) - iOS Tarzı -->
    <div class="bottom-nav">
        <div class="flex items-center justify-around">
            <!-- Ürünler (Aktif) -->
            <a href="urunler_mobil" class="nav-item active">
                <i class="fas fa-box"></i>
                <span class="nav-label">Ürünler</span>
                <div class="nav-indicator"></div>
            </a>
            
            <!-- Ara -->
            <a href="ara" class="nav-item">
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

    <?php if ($can_manage_users): ?>
    <!-- Kullanıcı Yönetimi Modal -->
    <div id="userManagementModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-end justify-center z-50">
        <div class="bg-white w-full max-w-md rounded-t-2xl p-4 modal-enter max-h-[85vh] overflow-y-auto">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-lg font-bold text-gray-900">Kullanıcılar</h3>
                <button type="button" onclick="closeUserManagementModal()" class="p-2 text-gray-600 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="flex items-center gap-2 mb-3">
                <input id="userSearchInput" type="text" placeholder="Ara..." class="flex-1 px-3 py-2 border border-gray-300 rounded-lg text-sm" oninput="filterUserList(this.value)">
                <button type="button" onclick="openUserCreateForm()" class="px-3 py-2 bg-green-600 text-white rounded-lg text-sm font-semibold">
                    <i class="fas fa-plus mr-1"></i> Ekle
                </button>
            </div>

            <div id="userList" class="space-y-2"></div>
        </div>
    </div>

    <!-- Kullanıcı Form Modal -->
    <div id="userFormModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-end justify-center z-50">
        <div class="bg-white w-full max-w-md rounded-t-2xl p-4 modal-enter max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between mb-3">
                <h3 id="userFormTitle" class="text-lg font-bold text-gray-900">Kullanıcı</h3>
                <button type="button" onclick="closeUserFormModal()" class="p-2 text-gray-600 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form id="userForm" onsubmit="submitUserForm(event)" class="space-y-3">
                <input type="hidden" id="userFormMode" value="create">
                <input type="hidden" id="userId" value="">

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Ad</label>
                        <input id="userAd" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm" required>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Soyad</label>
                        <input id="userSoyad" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">E-posta</label>
                    <input id="userEmail" type="email" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm" required>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Telefon</label>
                    <input id="userTelefon" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Rol</label>
                        <select id="userRol" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                            <option value="kullanici">Kullanıcı</option>
                            <option value="fiyat_editoru">Fiyat Editörü</option>
                            <option value="admin" id="roleAdminOption">Admin</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Müşteri Grubu</label>
                        <select id="userGroup" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                            <option value="">Seçiniz</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Şifre <span class="text-gray-400" id="passwordHint">(zorunlu)</span></label>
                    <input id="userPassword" type="password" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>

                <div class="flex items-center gap-2 pt-2">
                    <button type="submit" class="flex-1 px-4 py-2 bg-blue-600 text-white rounded-lg font-semibold">Kaydet</button>
                    <button type="button" onclick="closeUserFormModal()" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg font-semibold">İptal</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Toplu Tekil Fiyat Girişi Modalı -->
    <div id="bulkSetPricesModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-[80] overflow-y-auto">
        <div class="bg-white rounded-xl p-6 w-11/12 max-w-md mx-auto relative my-8">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-bold text-gray-900">Seçili Ürünlerde Fiyat Gir</h3>
                <button type="button" onclick="closeBulkSetPricesModal()" class="p-2 text-gray-600 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <p class="text-sm text-gray-600 mb-3">Seçtiğin ürünlerin her birine ayrı ayrı fiyat girip tek seferde kaydedebilirsin.</p>

            <form id="bulkSetPricesForm" onsubmit="submitBulkSetPrices(event)">
                <div id="bulkSetPricesList" class="space-y-2 max-h-[55vh] overflow-y-auto border border-gray-200 rounded-lg p-3 bg-gray-50"></div>

                <div class="flex gap-3 mt-4">
                    <button type="button" onclick="closeBulkSetPricesModal()" class="flex-1 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg font-medium hover:bg-gray-200 transition-colors">İptal</button>
                    <button type="submit" class="flex-1 px-4 py-2 bg-green-600 text-white rounded-lg font-medium hover:bg-green-700 transition-colors">Kaydet</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- Ürün Detay Modalı -->
    <div id="productDetailModal" class="hidden fixed inset-0 bg-black bg-opacity-40 flex items-end justify-center z-50 backdrop-blur-sm">
        <div class="modal-container w-full max-w-md max-h-[85vh] overflow-hidden modal-enter">
            <!-- Modal Header -->
            <div class="modal-header p-3">
                <div class="flex items-center justify-between">
                    <h3 id="modalProductName" class="text-base font-bold text-white">Ürün Detayı</h3>
                    <button onclick="closeProductDetail()" class="modal-close-btn w-8 h-8">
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
                        <button onclick="showTab('satis')" id="tabSatis" class="modal-tab flex-1 py-2 px-3 text-xs font-medium text-center border-b-2 border-green-500 text-green-600 bg-white active">
                            <i class="fas fa-money-bill-wave mr-0.5"></i>
                            Satış
                        </button>
                        <button onclick="showTab('satin')" id="tabSatin" class="modal-tab flex-1 py-2 px-3 text-xs font-medium text-center border-b-2 border-transparent text-gray-500">
                            <i class="fas fa-shopping-cart mr-0.5"></i>
                            Satın Alma
                        </button>
                    </div>
                </div>
                
                <!-- Satış Fiyatı Sekmesi -->
                <div id="contentSatis" class="p-4">
                    <div class="text-center mb-4">
                        <div id="currentSalesPrice" class="text-2xl font-bold text-green-600 mb-1" data-original-price="0">₺0.00</div>
                        <p class="text-xs text-gray-600">Güncel Satış Fiyatı</p>
                    </div>
                    
                    <div class="bg-gray-50 rounded-lg p-3 border border-gray-100">
                        <h5 class="font-semibold text-gray-900 mb-2 flex items-center text-xs">
                            <i class="fas fa-history mr-1.5 text-blue-600"></i>
                            Fiyat Geçmişi
                        </h5>
                        <div id="priceHistory" class="space-y-1.5">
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
                    
                    <!-- Satın Alma Fiyat Geçmişi -->
                    <div class="bg-gray-50 rounded-lg p-3 border border-gray-100">
                        <h4 class="text-xs font-semibold text-gray-900 flex items-center mb-2">
                            <i class="fas fa-chart-line text-orange-500 mr-1.5"></i>
                            Satın Alma Fiyat Geçmişi
                        </h4>
                        <div id="purchasePriceHistory" class="space-y-1.5">
                            <!-- Satın alma fiyat geçmişi buraya yüklenecek -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Fiyat Düzenleme Modalı -->
    <div id="priceEditModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-[70]">
        <div class="bg-white rounded-xl p-6 w-11/12 max-w-sm mx-auto relative">
            <h3 class="text-lg font-bold text-gray-900 mb-4">Fiyat Düzenle</h3>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Yeni Satış Fiyatı</label>
                <input type="number" id="newPriceInput" step="0.01" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-green-500 focus:border-green-500 outline-none anti-zoom-input">
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Ürün Adı</label>
                <input type="text" id="editPriceProductName" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-green-500 focus:border-green-500 outline-none">
            </div>
            <div class="flex gap-3">
                <button onclick="closePriceEditModal()" class="flex-1 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg font-medium hover:bg-gray-200 transition-colors">İptal</button>
                <button onclick="savePrice()" class="flex-1 px-4 py-2 bg-green-600 text-white rounded-lg font-medium hover:bg-green-700 transition-colors">Kaydet</button>
            </div>
        </div>
    </div>

    <!-- Ürün Ekleme Modalı -->
    <div id="addProductModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-[70] overflow-y-auto">
        <div class="bg-white rounded-xl p-6 w-11/12 max-w-sm mx-auto relative my-8">
            <h3 class="text-lg font-bold text-gray-900 mb-4">Yeni Ürün Ekle</h3>
            <form id="addProductForm" onsubmit="submitAddProduct(event)">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Ürün Adı *</label>
                    <input type="text" id="productName" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-green-500 focus:border-green-500 outline-none">
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Kategori *</label>
                    <select id="productCategory" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-green-500 focus:border-green-500 outline-none">
                        <option value="">Kategori Seçin</option>
                        <?php foreach ($kategoriler as $kat): ?>
                            <option value="<?php echo $kat['id']; ?>"><?php echo htmlspecialchars($kat['ad']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Satış Fiyatı (₺) *</label>
                    <input type="number" id="productPrice" step="0.01" min="0" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-green-500 focus:border-green-500 outline-none">
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Satın Alma Fiyatı (₺)</label>
                    <input type="number" id="productPurchasePrice" step="0.01" min="0" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-green-500 focus:border-green-500 outline-none">
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Açıklama</label>
                    <textarea id="productDescription" rows="3" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-green-500 focus:border-green-500 outline-none resize-none"></textarea>
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Barkod</label>
                    <input type="text" id="productBarcode" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-green-500 focus:border-green-500 outline-none">
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Ürün Resmi</label>
                    <input type="file" id="productImage" accept="image/*" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-green-500 focus:border-green-500 outline-none">
                </div>
                
                <div class="flex gap-3">
                    <button type="button" onclick="closeAddProductModal()" class="flex-1 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg font-medium hover:bg-gray-200 transition-colors">İptal</button>
                    <button type="submit" class="flex-1 px-4 py-2 bg-green-600 text-white rounded-lg font-medium hover:bg-green-700 transition-colors">Ekle</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Ürün Düzenleme Modalı -->
    <div id="editProductModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-[70] overflow-y-auto">
        <div class="bg-white rounded-xl p-6 w-11/12 max-w-sm mx-auto relative my-8">
            <h3 class="text-lg font-bold text-gray-900 mb-4">Ürün Düzenle</h3>
            <form id="editProductForm" onsubmit="submitEditProduct(event)">
                <input type="hidden" id="editProductId">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Ürün Adı *</label>
                    <input type="text" id="editProductName" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none">
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Kategori *</label>
                    <select id="editProductCategory" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none">
                        <option value="">Kategori Seçin</option>
                        <?php foreach ($kategoriler as $kat): ?>
                            <option value="<?php echo $kat['id']; ?>"><?php echo htmlspecialchars($kat['ad']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Satış Fiyatı (₺) *</label>
                    <input type="number" id="editProductPrice" step="0.01" min="0" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none">
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Satın Alma Fiyatı (₺)</label>
                    <input type="number" id="editProductPurchasePrice" step="0.01" min="0" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none">
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Stok</label>
                    <input type="number" id="editProductStock" min="0" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none">
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Barkod</label>
                    <input type="text" id="editProductBarcode" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none">
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Açıklama</label>
                    <textarea id="editProductDescription" rows="3" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none resize-none"></textarea>
                </div>

                <div class="flex gap-3">
                    <button type="button" onclick="confirmDeleteEditedProduct()" class="px-4 py-2 bg-red-600 text-white rounded-lg font-medium hover:bg-red-700 transition-colors">Sil</button>
                    <button type="button" onclick="closeEditProductModal()" class="flex-1 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg font-medium hover:bg-gray-200 transition-colors">İptal</button>
                    <button type="submit" class="flex-1 px-4 py-2 bg-blue-600 text-white rounded-lg font-medium hover:bg-blue-700 transition-colors">Kaydet</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Toplu Fiyat Güncelleme Modalı -->
    <div id="bulkPriceModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-[70] overflow-y-auto">
        <div class="bg-white rounded-xl p-6 w-11/12 max-w-sm mx-auto relative my-8">
            <h3 class="text-lg font-bold text-gray-900 mb-4">Toplu Fiyat Güncelle</h3>
            <form id="bulkPriceForm" onsubmit="submitBulkPriceUpdate(event)">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">İşlem *</label>
                    <select id="bulkOperation" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-green-500 focus:border-green-500 outline-none">
                        <option value="">Seçin</option>
                        <option value="increase">Arttır</option>
                        <option value="decrease">Azalt</option>
                    </select>
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Miktar *</label>
                    <input type="number" id="bulkAmount" step="0.01" min="0" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-green-500 focus:border-green-500 outline-none">
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Tür *</label>
                    <select id="bulkAmountType" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-green-500 focus:border-green-500 outline-none">
                        <option value="value">Sabit Tutar (₺)</option>
                        <option value="percent">Yüzde (%)</option>
                    </select>
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Açıklama</label>
                    <textarea id="bulkDescription" rows="2" placeholder="İşlem açıklaması..." class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-green-500 focus:border-green-500 outline-none resize-none"></textarea>
                </div>
                
                <div class="flex gap-3">
                    <button type="button" onclick="closeBulkPriceModal()" class="flex-1 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg font-medium hover:bg-gray-200 transition-colors">İptal</button>
                    <button type="submit" class="flex-1 px-4 py-2 bg-green-600 text-white rounded-lg font-medium hover:bg-green-700 transition-colors">Güncelle</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const canManageUsers = <?php echo $can_manage_users ? 'true' : 'false'; ?>;
        const currentUserRole = <?php echo json_encode($user_role); ?>;
        let userGroupsCache = [];
        let usersCache = [];

        function openUserManagementModal() {
            if (!canManageUsers) return;
            const modal = document.getElementById('userManagementModal');
            if (!modal) return;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            reloadUserManagementData();
        }

        function closeUserManagementModal() {
            const modal = document.getElementById('userManagementModal');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function openUserCreateForm() {
            openUserFormModal('create', null);
        }

        function openUserEditForm(userId) {
            fetch('index.php?action=get_user&id=' + encodeURIComponent(userId), { method: 'GET' })
                .then(r => r.json())
                .then(data => {
                    if (!data.success) {
                        alert(data.message || 'Kullanıcı alınamadı');
                        return;
                    }
                    openUserFormModal('edit', data.data);
                })
                .catch(err => {
                    console.error(err);
                    alert('Kullanıcı alınırken hata oluştu');
                });
        }

        async function bulkDeleteSelectedProducts() {
            const ids = Array.from(selectedProducts);
            if (ids.length === 0) {
                alert('Lütfen en az bir ürün seçin');
                return;
            }

            if (!confirm(`Seçili ${ids.length} ürünü kalıcı olarak silmek istediğinizden emin misiniz? Bu işlem geri alınamaz.`)) {
                return;
            }

            try {
                const response = await fetch('index.php?action=bulk_delete_products', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ ids })
                });
                const data = await response.json();
                if (!response.ok || !data || !data.success) {
                    throw new Error((data && data.message) ? data.message : `HTTP ${response.status}`);
                }

                const deletedSet = new Set(ids.map(x => Number(x)));
                for (let i = initialProducts.length - 1; i >= 0; i--) {
                    if (deletedSet.has(Number(initialProducts[i].id))) {
                        initialProducts.splice(i, 1);
                    }
                }

                // Ekrandan da kaldır
                ids.forEach(id => {
                    const card = document.querySelector(`.product-card[data-product-id="${id}"]`);
                    if (card) card.remove();
                });

                clearBulkSelection();
                alert(`${data.deleted_count || 0} ürün silindi`);
            } catch (err) {
                console.error('Toplu silme hatası:', err);
                alert('Silme başarısız: ' + (err && err.message ? err.message : err));
            }
        }

        function openUserFormModal(mode, user) {
            const modal = document.getElementById('userFormModal');
            if (!modal) return;
            document.getElementById('userFormMode').value = mode;
            document.getElementById('userFormTitle').textContent = mode === 'create' ? 'Kullanıcı Ekle' : 'Kullanıcı Düzenle';
            document.getElementById('passwordHint').textContent = mode === 'create' ? '(zorunlu)' : '(boş bırak: değişmez)';
            document.getElementById('userId').value = user?.id || '';
            document.getElementById('userAd').value = user?.ad || '';
            document.getElementById('userSoyad').value = user?.soyad || '';
            document.getElementById('userEmail').value = user?.email || '';
            document.getElementById('userTelefon').value = user?.telefon || '';
            document.getElementById('userRol').value = user?.rol || 'kullanici';
            document.getElementById('userGroup').value = (user && user.grup_id !== null && user.grup_id !== undefined) ? String(user.grup_id) : '';
            document.getElementById('userPassword').value = '';

            const adminOption = document.getElementById('roleAdminOption');
            if (adminOption) {
                adminOption.style.display = currentUserRole === 'fiyat_editoru' ? 'none' : 'block';
            }
            if (currentUserRole === 'fiyat_editoru' && document.getElementById('userRol').value === 'admin') {
                document.getElementById('userRol').value = 'kullanici';
            }

            fillUserGroupsSelect();

            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeUserFormModal() {
            const modal = document.getElementById('userFormModal');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function fillUserGroupsSelect() {
            const select = document.getElementById('userGroup');
            if (!select) return;
            const current = select.value;
            select.innerHTML = '<option value="">Seçiniz</option>';
            userGroupsCache.forEach(g => {
                const opt = document.createElement('option');
                opt.value = String(g.id);
                opt.textContent = g.ad;
                select.appendChild(opt);
            });
            select.value = current;
        }

        function renderUserList(list) {
            const container = document.getElementById('userList');
            if (!container) return;
            if (!list || list.length === 0) {
                container.innerHTML = '<div class="text-sm text-gray-500 py-6 text-center">Kullanıcı yok</div>';
                return;
            }
            container.innerHTML = '';
            list.forEach(u => {
                const isAdminUser = (u.rol || '') === 'admin';
                const disableActions = currentUserRole === 'fiyat_editoru' && isAdminUser;
                const row = document.createElement('div');
                row.className = 'border border-gray-200 rounded-lg p-3 flex items-center justify-between gap-2';
                const left = document.createElement('div');
                left.className = 'min-w-0';
                left.innerHTML = `
                    <div class="font-semibold text-gray-900 text-sm truncate">${escapeHtml((u.ad || '') + ' ' + (u.soyad || ''))}</div>
                    <div class="text-xs text-gray-500 truncate">${escapeHtml(u.email || '')}</div>
                    <div class="text-xs text-gray-500">Rol: ${escapeHtml(u.rol || 'kullanici')} • Grup: ${escapeHtml(u.grup_ad || '-')}</div>
                `;
                const right = document.createElement('div');
                right.className = 'flex items-center gap-2 flex-shrink-0';

                const editBtn = document.createElement('button');
                editBtn.type = 'button';
                editBtn.className = 'px-3 py-1.5 text-xs bg-blue-600 text-white rounded-lg' + (disableActions ? ' opacity-50 cursor-not-allowed' : '');
                editBtn.textContent = 'Düzenle';
                editBtn.onclick = () => { if (!disableActions) openUserEditForm(u.id); };

                const delBtn = document.createElement('button');
                delBtn.type = 'button';
                delBtn.className = 'px-3 py-1.5 text-xs bg-red-600 text-white rounded-lg' + (disableActions ? ' opacity-50 cursor-not-allowed' : '');
                delBtn.textContent = 'Sil';
                delBtn.onclick = () => { if (!disableActions) confirmDeleteUser(u.id); };

                right.appendChild(editBtn);
                right.appendChild(delBtn);
                row.appendChild(left);
                row.appendChild(right);
                container.appendChild(row);
            });
        }

        function filterUserList(query) {
            const q = (query || '').toLowerCase().trim();
            if (!q) {
                renderUserList(usersCache);
                return;
            }
            const filtered = usersCache.filter(u => {
                const full = ((u.ad || '') + ' ' + (u.soyad || '')).toLowerCase();
                return full.includes(q) || (u.email || '').toLowerCase().includes(q) || (u.telefon || '').toLowerCase().includes(q);
            });
            renderUserList(filtered);
        }

        function reloadUserManagementData() {
            const readJsonSafe = (response) => {
                return response.text().then(text => {
                    try {
                        return JSON.parse(text);
                    } catch (e) {
                        const snippet = String(text || '').slice(0, 200);
                        throw new Error('JSON parse edilemedi. İlk 200 karakter: ' + snippet);
                    }
                });
            };

            Promise.all([
                fetch('index.php?action=list_user_groups').then(readJsonSafe),
                fetch('index.php?action=list_users').then(readJsonSafe)
            ])
            .then(([groupsRes, usersRes]) => {
                userGroupsCache = groupsRes && groupsRes.success ? (groupsRes.data || []) : [];
                if (usersRes && usersRes.success) {
                    usersCache = usersRes.data || [];
                } else {
                    usersCache = [];
                    alert((usersRes && usersRes.message) ? usersRes.message : 'Kullanıcılar alınamadı');
                }
                fillUserGroupsSelect();
                renderUserList(usersCache);
            })
            .catch(err => {
                console.error(err);
                alert('Kullanıcı verileri yüklenürken hata oluştu: ' + (err && err.message ? err.message : err));
            });
        }

        function submitUserForm(event) {
            event.preventDefault();
            const mode = document.getElementById('userFormMode').value;
            const id = document.getElementById('userId').value;
            const ad = document.getElementById('userAd').value.trim();
            const soyad = document.getElementById('userSoyad').value.trim();
            const email = document.getElementById('userEmail').value.trim();
            const telefon = document.getElementById('userTelefon').value.trim();
            const rol = document.getElementById('userRol').value;
            const grup_id = document.getElementById('userGroup').value;
            const password = document.getElementById('userPassword').value;

            if (!ad || !email) {
                alert('Ad ve e-posta zorunlu');
                return;
            }
            if (mode === 'create' && !password) {
                alert('Şifre zorunlu');
                return;
            }

            const formData = new FormData();
            if (mode === 'edit') formData.append('id', id);
            formData.append('ad', ad);
            formData.append('soyad', soyad);
            formData.append('email', email);
            formData.append('telefon', telefon);
            formData.append('rol', rol);
            formData.append('grup_id', grup_id);
            if (password) formData.append('password', password);

            const endpoint = mode === 'create' ? 'add_user' : 'update_user';
            fetch('index.php?action=' + endpoint, {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                if (!data.success) {
                    alert(data.message || 'İşlem başarısız');
                    return;
                }
                closeUserFormModal();
                reloadUserManagementData();
            })
            .catch(err => {
                console.error(err);
                alert('Kayıt sırasında hata oluştu');
            });
        }

        function confirmDeleteUser(userId) {
            if (!confirm('Kullanıcı silinsin mi?')) return;
            const formData = new FormData();
            formData.append('id', userId);
            fetch('index.php?action=delete_user', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                if (!data.success) {
                    alert(data.message || 'Silme başarısız');
                    return;
                }
                reloadUserManagementData();
            })
            .catch(err => {
                console.error(err);
                alert('Silme sırasında hata oluştu');
            });
        }

        // ===== GLOBAL VARIABLES =====
        let isSearchOpen = false;
        let currentProductId = null;
        let currentCategoryId = 0;
        let currentEditProductId = null;
        let searchTimeout = null;
        let lastNotificationCheck = Math.floor(Date.now() / 1000);
        let eventSource = null;
        
        const initialProducts = <?php echo json_encode($urunler, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
        const canEditPrice = <?php echo $can_edit_price ? 'true' : 'false'; ?>;
        const canAddProduct = <?php echo $can_add_product ? 'true' : 'false'; ?>;
        const vapidPublicKey = '<?php echo htmlspecialchars($vapid_public_key, ENT_QUOTES, 'UTF-8'); ?>';
        const userGroupMarkup = <?php echo $user_group_markup; ?>; // Kullanıcı grubunun fiyat artışı
        
        console.log('VAPID Public Key:', vapidPublicKey ? 'Yüklendi (' + vapidPublicKey.substring(0, 20) + '...)' : 'BOŞ!');
        console.log('Kullanıcı Grubu Fiyat Artışı:', userGroupMarkup + ' ₺');
        console.log('Ürün Ekleme Yetkisi:', canAddProduct ? 'Var' : 'Yok');
        
        // ===== FİYAT ARTIŞI FONKSİYONU =====
        function applyUserGroupMarkup() {
            // Ürün kartlarındaki fiyatları güncelle
            const priceElements = document.querySelectorAll('.product-price');
            priceElements.forEach(element => {
                const originalPrice = parseFloat(element.dataset.originalPrice);
                const newPrice = originalPrice + userGroupMarkup;
                element.textContent = newPrice.toLocaleString('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ₺';
            });
            
            // Modal'da açık ürün varsa onun fiyatını da güncelle
            const currentSalesPriceElement = document.getElementById('currentSalesPrice');
            if (currentSalesPriceElement && currentSalesPriceElement.dataset.originalPrice) {
                const originalPrice = parseFloat(currentSalesPriceElement.dataset.originalPrice);
                const newPrice = originalPrice + userGroupMarkup;
                currentSalesPriceElement.textContent = newPrice.toLocaleString('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ₺';
            }
        }
        
        function urlBase64ToUint8Array(base64String) {
            if (!base64String) return new Uint8Array();
            const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
            const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
            const rawData = window.atob(base64);
            return Uint8Array.from([...rawData].map(char => char.charCodeAt(0)));
        }
        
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
        
        // HTML escape fonksiyonu - XSS ve syntax hatalarını önlemek için
        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        // Kategori dropdown toggle
        function toggleCategoryDropdown() {
            const dropdown = document.getElementById('categoryDropdown');
            dropdown.classList.toggle('hidden');
        }
        
        // Kategori seç
        function selectCategory(categoryId, categoryName) {
            currentCategoryId = categoryId;
            const badge = document.getElementById('selectedCategoryBadge');
            const nameEl = document.getElementById('selectedCategoryName');
            
            if (categoryId === 0) {
                badge.classList.add('hidden');
            } else {
                nameEl.textContent = categoryName;
                badge.classList.remove('hidden');
            }
            
            document.getElementById('categoryDropdown').classList.add('hidden');
            
            // Arama inputunu temizle ve filtrele
            document.getElementById('searchInput').value = '';
            
            if (categoryId === 0) {
                displayProducts(initialProducts);
                return;
            }
            
            filterByCategory(categoryId);
        }
        
        // Kategori temizle
        function clearCategory() {
            selectCategory(0, 'Tüm Kategoriler');
        }
        
        // Arama toggle
        function toggleSearch() {
            const searchSection = document.getElementById('searchSection');
            const mobileContent = document.querySelector('.mobile-content');
            isSearchOpen = !isSearchOpen;
            
            if (isSearchOpen) {
                searchSection.classList.remove('hidden');
                mobileContent.classList.add('search-open');
                // Smooth açılış animasyonu
                setTimeout(() => {
                    searchSection.style.maxHeight = '200px';
                }, 10);
                document.getElementById('searchInput').focus();
            } else {
                searchSection.style.maxHeight = '0';
                mobileContent.classList.remove('search-open');
                setTimeout(() => {
                    searchSection.classList.add('hidden');
                }, 300);
            }
        }
        
        // Dışarıya tıklanınca dropdown kapat
        document.addEventListener('click', function(e) {
            const dropdown = document.getElementById('categoryDropdown');
            if (!dropdown) return;
            const button = e.target.closest('button[onclick*="toggleCategoryDropdown"]');
            if (!button && !dropdown.contains(e.target)) {
                dropdown.classList.add('hidden');
            }
        });
        
        // Kategori filtreleme - AJAX ile
        function filterByCategory(categoryId) {
            const query = document.getElementById('searchInput').value.trim();
            
            if (categoryId === 0 && !query) {
                displayProducts(initialProducts);
                return;
            }
            
            // AJAX ile ürünleri getir
            const params = new URLSearchParams();
            if (query) params.append('q', query);
            if (categoryId > 0) params.append('kategori', categoryId);
            
            const queryString = params.toString();
            const url = 'index.php?action=search' + (queryString ? '&' + queryString : '');
            console.log('Filtreleme URL:', url);
            
            fetch(url)
                .then(response => {
                    console.log('Response status:', response.status);
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('Filtreleme sonucu:', data);
                    if (data.success) {
                        displaySearchResults(query, data.urunler, data.duyurular || []);
                    } else {
                        console.error('Filtreleme başarısız:', data.message);
                        alert('Filtreleme başarısız: ' + (data.message || 'Bilinmeyen hata'));
                    }
                })
                .catch(error => {
                    console.error('Filtreleme hatası:', error);
                    alert('Filtreleme hatası: ' + error.message);
                });
        }
        
        // ===== LIVE SEARCH =====
        function liveSearch(inputValue) {
            clearTimeout(searchTimeout);
            let query = (typeof inputValue === 'string') ? inputValue.trim() : document.getElementById('searchInput').value.trim();
            const isNumericQuery = /^[0-9]+$/.test(query);
            
            if (!isNumericQuery && query.length < 2) {
                if (query.length === 0) {
                    if (currentCategoryId > 0) {
                        filterByCategory(currentCategoryId);
                    } else {
                        displayProducts(initialProducts);
                    }
                }
                return;
            }
            
            searchTimeout = setTimeout(() => {
                // AJAX ile ürünleri getir
                const params = new URLSearchParams();
                params.append('q', query);
                
                const queryString = params.toString();
                const url = 'index.php?action=search' + (queryString ? '&' + queryString : '');
                console.log('Arama URL:', url);
                
                fetch(url)
                    .then(response => {
                        console.log('Response status:', response.status);
                        if (!response.ok) {
                            throw new Error(`HTTP error! status: ${response.status}`);
                        }
                        return response.json();
                    })
                    .then(data => {
                        console.log('Arama sonucu:', data);
                        if (data.success) {
                            displaySearchResults(query, data.urunler, data.duyurular || []);
                        } else {
                            console.error('Arama başarısız:', data.message);
                            alert('Arama başarısız: ' + (data.message || 'Bilinmeyen hata'));
                        }
                    })
                    .catch(error => {
                        console.error('Arama hatası:', error);
                        alert('Arama hatası: ' + error.message);
                    });
            }, 500);
        }
        
        // ===== DISPLAY SEARCH RESULTS =====
        function displaySearchResults(query, urunler, duyurular) {
            const contentDiv = document.querySelector('.mobile-content .px-4');
            if (!contentDiv) return;
            
            let html = '';
            
            if (urunler.length > 0) {
                html += '<div class="mb-6"><h3 class="font-semibold text-gray-900 mb-3 flex items-center"><i class="fas fa-box mr-2 text-blue-600"></i>Ürünler (' + urunler.length + ')</h3><div class="space-y-3">';
                
                urunler.forEach(function(urun) {
                    const numericPrice = Number(urun.fiyat || 0);
                    const updateTime = formatRelativeTime(urun.guncelleme_tarihi);
                    const escapedName = escapeHtml(urun.ad);
                    const orderNoRaw = (urun.sira_no !== undefined && urun.sira_no !== null && urun.sira_no !== '') ? urun.sira_no : '-';
                    const orderNo = escapeHtml(String(orderNoRaw));
                    const escapedCategory = escapeHtml(urun.kategori_ad || 'Kategori Yok');
                    const imageMarkup = urun.resim ? '<img src="' + urun.resim + '" alt="' + escapedName + '">' : '<i class="fas fa-image text-gray-300 text-sm"></i>';
                    const editBtn = canEditPrice ? '<button type="button" class="price-edit-btn text-xs" data-product-id="' + urun.id + '" data-price="' + numericPrice + '"><i class="fas fa-pen"></i></button>' : '';
                    const isChecked = selectedProducts.has(parseInt(urun.id)) ? 'checked' : '';
                    const checkbox = '<input type="checkbox" class="product-checkbox w-5 h-5 rounded border-gray-300 text-green-600 focus:ring-green-500 cursor-pointer" data-product-id="' + urun.id + '" data-price="' + numericPrice + '"' + (canEditPrice ? '' : ' disabled') + ' ' + isChecked + '>';
                    
                    html += '<div class="product-card" data-product-id="' + urun.id + '" data-price="' + numericPrice + '">';
                    html += '<div class="flex items-center gap-2">';
                    html += checkbox;
                    html += '<div class="flex items-center gap-2 flex-1 min-w-0">';
                    html += '<div class="product-image w-11 h-11 flex-shrink-0">' + imageMarkup + '</div>';
                    html += '<div class="flex-1 min-w-0"><h4 class="font-semibold text-gray-900 text-xs mb-0.5">' + escapedName + '</h4>';
                    html += '<div class="flex items-center gap-1.5 flex-wrap"><span class="category-badge text-[10px]"><i class="fas fa-tag"></i>' + escapedCategory + '</span>';
                    html += '<span class="inline-flex items-center justify-center min-w-[1.75rem] px-1.5 h-5 rounded-md bg-gray-100 text-gray-700 text-[10px]">' + orderNo + '</span>';
                    html += '<span class="update-time text-[10px] text-gray-500"><i class="fas fa-clock text-gray-400" style="font-size: 0.55rem;"></i>' + (updateTime || 'bilinmiyor') + '</span></div></div>';
                    html += '</div>';
                    html += '<div class="flex items-center gap-1.5 flex-shrink-0 price-wrapper"><div class="price-section"><div class="price-text text-sm">' + numericPrice.toLocaleString('tr-TR', {minimumFractionDigits: 2}) + ' ₺</div>' + editBtn + '</div>';
                    html += '<i class="fas fa-chevron-right chevron-icon text-sm"></i></div></div></div>';
                });
                
                html += '</div></div>';
            } else {
                const emptyText = query ? '"' + query + '" için ürün bulunamadı' : 'Bu kriterlere uygun ürün bulunamadı';
                html += '<div class="text-center py-12"><i class="fas fa-search text-gray-300 text-6xl mb-4"></i><h3 class="text-lg font-semibold text-gray-700 mb-2">Sonuç bulunamadı</h3><p class="text-gray-500">' + emptyText + '</p></div>';
            }
            
            contentDiv.innerHTML = html;
            
            // Yeni render edilen checkboxlara event listener ekle
            attachCheckboxListeners();
        }
        
        // ===== PRICE EDITOR FUNCTIONS =====
        function openPriceEditor(productId, currentPrice) {
            if (!canEditPrice) return;
            currentEditProductId = productId;
            const current = Number(currentPrice ?? 0).toFixed(2);
            document.getElementById('newPriceInput').value = current;
            const product = initialProducts.find(p => Number(p.id) === Number(productId));
            document.getElementById('editPriceProductName').value = product ? (product.ad || '') : '';
            document.getElementById('priceEditModal').classList.remove('hidden');
            document.getElementById('priceEditModal').classList.add('flex');
            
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
        
        // ===== PRODUCT ADD FUNCTIONS =====
        function openAddProductModal() {
            document.getElementById('addProductForm').reset();
            document.getElementById('addProductModal').classList.remove('hidden');
            document.getElementById('addProductModal').classList.add('flex');
        }
        
        function closeAddProductModal() {
            document.getElementById('addProductModal').classList.add('hidden');
            document.getElementById('addProductModal').classList.remove('flex');
        }

        function openEditProductFromSelection() {
            const ids = Array.from(selectedProducts);
            if (ids.length === 0) {
                alert('Lütfen bir ürün seçin');
                return;
            }
            if (ids.length > 1) {
                alert('Düzenleme için tek ürün seçmelisiniz');
                return;
            }
            openEditProductModal(ids[0]);
        }

        function openEditProductModal(productId) {
            fetch(`index.php?action=get_product&id=${productId}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    if (!data.success || !data.product) {
                        throw new Error(data.message || 'Ürün bulunamadı');
                    }
                    const p = data.product;
                    document.getElementById('editProductId').value = p.id;
                    document.getElementById('editProductName').value = p.ad || '';
                    document.getElementById('editProductCategory').value = p.kategori_id || '';
                    document.getElementById('editProductPrice').value = p.fiyat || 0;
                    document.getElementById('editProductPurchasePrice').value = p.satin_alma_fiyati || 0;
                    document.getElementById('editProductStock').value = p.stok || 0;
                    document.getElementById('editProductBarcode').value = p.barkod || '';
                    document.getElementById('editProductDescription').value = p.aciklama || '';
                    document.getElementById('editProductModal').classList.remove('hidden');
                    document.getElementById('editProductModal').classList.add('flex');
                })
                .catch(err => {
                    console.error('Ürün düzenleme açma hatası:', err);
                    alert('Ürün bilgileri alınamadı: ' + err.message);
                });
        }

        function closeEditProductModal() {
            document.getElementById('editProductModal').classList.add('hidden');
            document.getElementById('editProductModal').classList.remove('flex');
        }

        function submitEditProduct(event) {
            event.preventDefault();

            const productId = parseInt(document.getElementById('editProductId').value);
            const name = document.getElementById('editProductName').value.trim();
            const categoryId = document.getElementById('editProductCategory').value;
            const price = parseFloat(document.getElementById('editProductPrice').value);
            const purchasePrice = parseFloat(document.getElementById('editProductPurchasePrice').value) || 0;
            const stock = parseInt(document.getElementById('editProductStock').value) || 0;
            const barcode = document.getElementById('editProductBarcode').value.trim();
            const description = document.getElementById('editProductDescription').value.trim();

            if (!productId || !name || !categoryId || Number.isNaN(price) || price < 0) {
                alert('Lütfen tüm gerekli alanları doldurun');
                return;
            }

            const formData = new FormData();
            formData.append('id', productId);
            formData.append('ad', name);
            formData.append('kategori_id', categoryId);
            formData.append('fiyat', price);
            formData.append('satin_alma_fiyati', purchasePrice);
            formData.append('stok', stock);
            formData.append('barkod', barcode);
            formData.append('aciklama', description);

            fetch('index.php?action=update_product', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    return response.text().then(text => {
                        throw new Error(`HTTP ${response.status}: ${text}`);
                    });
                }
                return response.json();
            })
            .then(data => {
                if (data.success && data.product) {
                    const idx = initialProducts.findIndex(p => p.id == data.product.id);
                    if (idx !== -1) {
                        initialProducts[idx] = { ...initialProducts[idx], ...data.product };
                    }
                    displayProducts(initialProducts);
                    alert('Ürün güncellendi');
                    closeEditProductModal();
                    clearBulkSelection();
                } else {
                    alert('Hata: ' + (data.message || 'Ürün güncellenemedi'));
                }
            })
            .catch(err => {
                console.error('Ürün güncelleme hatası:', err);
                alert('Ürün güncellenirken hata oluştu: ' + err.message);
            });
        }
        
        function submitAddProduct(event) {
            event.preventDefault();
            
            const productName = document.getElementById('productName').value.trim();
            const productCategory = document.getElementById('productCategory').value;
            const productPrice = parseFloat(document.getElementById('productPrice').value);
            const productPurchasePrice = parseFloat(document.getElementById('productPurchasePrice').value) || 0;
            const productDescription = document.getElementById('productDescription').value.trim();
            const productBarcode = document.getElementById('productBarcode').value.trim();
            const productImageInput = document.getElementById('productImage');
            const productImageFile = productImageInput ? productImageInput.files[0] : null;
            
            if (!productName || !productCategory || isNaN(productPrice) || productPrice < 0) {
                alert('Lütfen tüm gerekli alanları doldurun');
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'add');
            formData.append('ad', productName);
            formData.append('kategori_id', productCategory);
            formData.append('fiyat', productPrice);
            formData.append('satin_alma_fiyati', productPurchasePrice);
            formData.append('aciklama', productDescription);
            formData.append('barkod', productBarcode);
            if (productImageFile) {
                formData.append('resim', productImageFile);
            }
            
            fetch('index.php?action=add_product', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    return response.text().then(text => {
                        throw new Error(`HTTP ${response.status}: ${text}`);
                    });
                }
                return response.json();
            })
            .then(data => {
                console.log('Ürün ekleme yanıtı:', data);
                if (data.success) {
                    alert('Ürün başarıyla eklendi!');
                    closeAddProductModal();
                    // Yeni ürünü listeye ekle
                    if (data.product) {
                        initialProducts.unshift(data.product);
                        displayProducts(initialProducts);
                    } else {
                        location.reload();
                    }
                } else {
                    alert('Hata: ' + (data.message || 'Ürün eklenemedi'));
                }
            })
            .catch(error => {
                console.error('Ürün ekleme hatası:', error);
                alert('Ürün eklenirken hata oluştu: ' + error.message);
            });
        }
        
        // ===== BULK PRICE UPDATE FUNCTIONS =====
        let selectedProducts = new Set();
        
        function updateBulkToolbar() {
            const toolbar = document.getElementById('bulkPriceToolbar');
            const count = selectedProducts.size;
            
            if (count > 0) {
                document.getElementById('selectedCount').textContent = count + ' seçildi';
                toolbar.classList.remove('hidden');
                // Seçim modu aktif
                document.body.classList.add('selection-mode');
                isSelectionMode = true;
            } else {
                toolbar.classList.add('hidden');
                // Seçim modu kapat
                document.body.classList.remove('selection-mode');
                isSelectionMode = false;
            }
        }
        
        function clearBulkSelection() {
            selectedProducts.clear();
            document.querySelectorAll('.product-checkbox').forEach(cb => cb.checked = false);
            document.body.classList.remove('selection-mode');
            isSelectionMode = false;
            updateBulkToolbar();
        }

        function selectAllVisibleProducts() {
            const checkboxes = Array.from(document.querySelectorAll('.product-checkbox'));
            if (checkboxes.length === 0) {
                alert('Listede seçilecek ürün yok');
                return;
            }
            checkboxes.forEach(cb => {
                if (cb.disabled) return;
                cb.checked = true;
                const productId = parseInt(cb.getAttribute('data-product-id'));
                if (productId) {
                    selectedProducts.add(productId);
                }
            });
            document.body.classList.add('selection-mode');
            isSelectionMode = true;
            updateBulkToolbar();
        }
        
        function openBulkPriceModal() {
            if (selectedProducts.size === 0) {
                alert('Lütfen en az bir ürün seçin');
                return;
            }
            document.getElementById('bulkPriceForm').reset();
            document.getElementById('bulkPriceModal').classList.remove('hidden');
            document.getElementById('bulkPriceModal').classList.add('flex');
        }
        
        function closeBulkPriceModal() {
            document.getElementById('bulkPriceModal').classList.add('hidden');
            document.getElementById('bulkPriceModal').classList.remove('flex');
        }
        
        function submitBulkPriceUpdate(event) {
            event.preventDefault();
            
            const operation = document.getElementById('bulkOperation').value;
            const amount = parseFloat(document.getElementById('bulkAmount').value);
            const amountType = document.getElementById('bulkAmountType').value;
            const description = document.getElementById('bulkDescription').value.trim() || 'Toplu fiyat güncelleme';
            
            if (!operation || isNaN(amount) || amount <= 0) {
                alert('Lütfen tüm gerekli alanları doldurun');
                return;
            }
            
            const urunIds = Array.from(selectedProducts);
            
            const formData = new FormData();
            formData.append('urun_ids', JSON.stringify(urunIds));
            formData.append('operation', operation);
            formData.append('amount', amount);
            formData.append('amount_type', amountType);
            formData.append('aciklama', description);
            
            fetch('index.php?action=bulk_price_adjust', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                console.log('Fiyat güncelleme yanıtı:', data);
                if (data.success) {
                    alert('Fiyatlar başarıyla güncellendi!');
                    closeBulkPriceModal();
                    clearBulkSelection();
                    // Güncellenmiş ürünleri listeye yansıt
                    if (data.updated_products) {
                        data.updated_products.forEach(updated => {
                            const index = initialProducts.findIndex(p => p.id == updated.id);
                            if (index !== -1) {
                                initialProducts[index].fiyat = updated.fiyat;
                            }
                        });
                    }
                    displayProducts(initialProducts);
                } else {
                    alert('Hata: ' + (data.message || 'Fiyatlar güncellenemedi'));
                }
            })
            .catch(error => {
                console.error('Toplu fiyat güncelleme hatası:', error);
                alert('Fiyatlar güncellenirken hata oluştu: ' + error.message);
            });
        }

        function openBulkSetPricesModal() {
            if (selectedProducts.size === 0) {
                alert('Lütfen en az bir ürün seçin');
                return;
            }
            const modal = document.getElementById('bulkSetPricesModal');
            const list = document.getElementById('bulkSetPricesList');
            if (!modal || !list) return;
            list.innerHTML = '';

            const ids = Array.from(selectedProducts);
            ids.forEach(id => {
                const p = initialProducts.find(x => Number(x.id) === Number(id));
                let name = p ? (p.ad || '') : '';
                let oldPrice = p ? Number(p.fiyat || 0) : Number.NaN;

                if (!name || Number.isNaN(oldPrice)) {
                    const card = document.querySelector(`.product-card[data-product-id="${id}"]`);
                    if (card) {
                        if (!name) {
                            const title = card.querySelector('h3, h4');
                            if (title) {
                                name = title.textContent.trim();
                            }
                        }
                        if (Number.isNaN(oldPrice)) {
                            const priceAttr = card.getAttribute('data-price');
                            if (priceAttr !== null && priceAttr !== '') {
                                const parsed = parseFloat(priceAttr);
                                if (!Number.isNaN(parsed)) oldPrice = parsed;
                            }
                        }
                    }
                }

                if (!name) name = '#' + id;
                if (Number.isNaN(oldPrice)) oldPrice = 0;

                const row = document.createElement('div');
                row.className = 'bg-white border border-gray-200 rounded-lg p-3 flex items-center gap-3';
                row.innerHTML = `
                    <div class="flex-1 min-w-0">
                        <div class="text-sm font-semibold text-gray-900 truncate">${escapeHtml(name)}</div>
                        <div class="text-xs text-gray-500">Mevcut: ${oldPrice.toLocaleString('tr-TR', {minimumFractionDigits: 2})} ₺</div>
                    </div>
                    <div class="w-16">
                        <input type="number" step="0.01" min="0" class="bulk-new-price w-full border border-gray-300 rounded-lg px-2 py-1.5 text-xs focus:ring-2 focus:ring-green-500 focus:border-green-500 outline-none" data-product-id="${id}" value="${oldPrice}">
                    </div>
                `;
                list.appendChild(row);
            });

            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeBulkSetPricesModal() {
            const modal = document.getElementById('bulkSetPricesModal');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function submitBulkSetPrices(event) {
            event.preventDefault();

            const desc = 'Toplu tekil fiyat güncelleme';
            const inputs = Array.from(document.querySelectorAll('#bulkSetPricesList .bulk-new-price'));
            if (inputs.length === 0) {
                alert('Liste boş');
                return;
            }

            const items = [];
            for (const input of inputs) {
                const id = parseInt(input.getAttribute('data-product-id'));
                const fiyat = parseFloat(input.value);
                if (!id || Number.isNaN(fiyat) || fiyat < 0) {
                    alert('Geçersiz fiyat girildi');
                    return;
                }
                items.push({ id, fiyat, aciklama: desc });
            }

            const formData = new FormData();
            formData.append('items', JSON.stringify(items));

            fetch('index.php?action=bulk_set_prices', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                if (!data.success) {
                    alert('Hata: ' + (data.message || 'İşlem başarısız'));
                    return;
                }
                if (Array.isArray(data.updated)) {
                    data.updated.forEach(u => {
                        const idx = initialProducts.findIndex(p => Number(p.id) === Number(u.id));
                        if (idx !== -1) {
                            initialProducts[idx].fiyat = u.fiyat;
                        }
                        applyUpdatedPrice(u.id, parseFloat(u.fiyat));
                    });
                }
                alert(data.message || 'Fiyatlar güncellendi');
                closeBulkSetPricesModal();
                clearBulkSelection();
            })
            .catch(err => {
                console.error(err);
                alert('Fiyatlar güncellenirken hata oluştu: ' + err.message);
            });
        }
        
        function confirmDeleteEditedProduct() {
            const id = parseInt(document.getElementById('editProductId').value);
            if (!id) {
                alert('Ürün bulunamadı');
                return;
            }
            if (!confirm('Bu ürünü silmek istediğinizden emin misiniz? Bu işlem geri alınamaz.')) return;
            deleteSingleProduct(id);
        }

        function deleteSingleProduct(productId) {
            const formData = new FormData();
            formData.append('urun_ids', JSON.stringify([productId]));
            formData.append('aciklama', 'Mobil ürün düzenleme içinden silindi');

            fetch('index.php?action=bulk_delete', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                if (!data.success) {
                    alert('Silme başarısız: ' + (data.message || 'Bilinmeyen hata'));
                    return;
                }

                const index = initialProducts.findIndex(p => p.id == productId);
                if (index !== -1) {
                    initialProducts.splice(index, 1);
                }
                displayProducts(initialProducts);
                closeEditProductModal();
                clearBulkSelection();
                alert('Ürün silindi');
            })
            .catch(err => {
                console.error(err);
                alert('Silme sırasında hata oluştu: ' + (err && err.message ? err.message : err));
            });
        }
        
        // ===== DISPLAY PRODUCTS =====
        function displayProducts(urunler) {
            const contentDiv = document.querySelector('.mobile-content .px-4');
            if (!contentDiv) return;
            
            if (!urunler || urunler.length === 0) {
                contentDiv.innerHTML = '<div class="text-center py-12"><i class="fas fa-box-open text-gray-300 text-6xl mb-4"></i><h3 class="text-lg font-semibold text-gray-700 mb-2">Ürün bulunamadı</h3><p class="text-gray-500">Arama kriterlerinizi değiştirmeyi deneyin</p></div>';
                return;
            }
            
            let html = '<div class="space-y-2.5">';
            
            urunler.forEach(function(urun) {
                const numericPrice = Number(urun.fiyat || 0);
                const updateTime = formatRelativeTime(urun.guncelleme_tarihi);
                const escapedName = escapeHtml(urun.ad);
                const orderNoRaw = (urun.sira_no !== undefined && urun.sira_no !== null && urun.sira_no !== '') ? urun.sira_no : '-';
                const orderNo = escapeHtml(String(orderNoRaw));
                const escapedCategory = escapeHtml(urun.kategori_ad || 'Kategori Yok');
                const imageMarkup = urun.resim ? '<img src="' + urun.resim + '" alt="' + escapedName + '">' : '<i class="fas fa-image text-gray-300 text-sm"></i>';
                const editBtn = canEditPrice ? '<button type="button" class="price-edit-btn text-xs" data-product-id="' + urun.id + '" data-price="' + numericPrice + '"><i class="fas fa-pen"></i></button>' : '';
                const isChecked = selectedProducts.has(parseInt(urun.id)) ? 'checked' : '';
                const checkbox = '<input type="checkbox" class="product-checkbox w-5 h-5 rounded border-gray-300 text-green-600 focus:ring-green-500 cursor-pointer" data-product-id="' + urun.id + '" data-price="' + numericPrice + '"' + (canEditPrice ? '' : ' disabled') + ' ' + isChecked + '>';
                
                html += '<div class="product-card" data-product-id="' + urun.id + '" data-updated="' + (urun.guncelleme_tarihi || '') + '" data-price="' + numericPrice + '">';
                html += '<div class="flex items-center gap-3">';
                html += checkbox;
                html += '<div class="flex items-center gap-3 flex-1 min-w-0">';
                html += '<div class="product-image w-14 h-14 flex-shrink-0">' + imageMarkup + '</div>';
                html += '<div class="flex-1 min-w-0"><h3 class="font-semibold text-gray-900 text-xs mb-0.5">' + escapedName + '</h3>';
                html += '<div class="flex items-center gap-1.5 flex-wrap"><span class="category-badge text-[10px]"><i class="fas fa-tag"></i>' + escapedCategory + '</span>';
                html += '<span class="inline-flex items-center justify-center min-w-[1.75rem] px-1.5 h-5 rounded-md bg-gray-100 text-gray-700 text-[10px]">' + orderNo + '</span>';
                html += '<span class="update-time text-[10px] text-gray-500"><i class="fas fa-clock text-gray-400" style="font-size: 0.55rem;"></i><span class="relative-time">' + (updateTime || 'bilinmiyor') + '</span></span></div></div>';
                html += '</div>';
                html += '<div class="flex items-center gap-1.5 flex-shrink-0 price-wrapper"><div class="price-section"><div class="price-text text-sm">' + numericPrice.toLocaleString('tr-TR', {minimumFractionDigits: 2}) + ' ₺</div>' + editBtn + '</div>';
                html += '<i class="fas fa-chevron-right chevron-icon text-sm"></i></div></div></div>';
            });
            
            html += '</div>';
            contentDiv.innerHTML = html;
            
            // Yeni render edilen checkboxlara event listener ekle
            attachCheckboxListeners();
        }
        
        // Checkboxlara event listener ekle
        function attachCheckboxListeners() {
            document.querySelectorAll('.product-checkbox').forEach(checkbox => {
                checkbox.addEventListener('change', function(e) {
                    const productId = parseInt(this.getAttribute('data-product-id'));
                    if (this.checked) {
                        selectedProducts.add(productId);
                    } else {
                        selectedProducts.delete(productId);
                    }
                    updateBulkToolbar();
                });
            });
        }
        
        function toggleProductSelection(productCard) {
            if (!productCard) return false;
            const checkbox = productCard.querySelector('.product-checkbox');
            if (!checkbox || checkbox.disabled) return false;
            
            checkbox.checked = !checkbox.checked;
            const productId = parseInt(checkbox.getAttribute('data-product-id'));
            if (checkbox.checked) {
                selectedProducts.add(productId);
            } else {
                selectedProducts.delete(productId);
            }
            updateBulkToolbar();
            return true;
        }
        
        // Ürün detayını göster
        function showProductDetail(productId) {
            currentProductId = productId;
            
            // AJAX ile ürün detaylarını getir
            fetch(`index.php?action=get_product&id=${productId}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        const product = data.product;
                        
                        // Modal bilgilerini doldur
                        document.getElementById('modalProductName').textContent = product.ad;
                        document.getElementById('modalProductTitle').textContent = product.ad;
                        document.getElementById('modalProductCategory').textContent = product.kategori_ad || 'Kategori Yok';
                        document.getElementById('modalProductBarcode').textContent = product.barkod ? `Barkod: ${product.barkod}` : '';
                        const relativeUpdate = formatRelativeTime(product.guncelleme_tarihi || product.guncelleme || product.updated_at);
                        document.getElementById('modalProductUpdated').textContent = relativeUpdate ? `Son güncelleme: ${relativeUpdate}` : '';
                        document.getElementById('modalProductDescription').textContent = product.aciklama || 'Açıklama bulunmuyor.';
                        
                        // Resim
                        const imageContainer = document.getElementById('modalProductImage');
                        if (product.resim) {
                            imageContainer.innerHTML = `<img src="${product.resim}" alt="${product.ad}" class="w-full h-full object-cover">`;
                        } else {
                            imageContainer.innerHTML = '<i class="fas fa-image text-gray-300 text-2xl"></i>';
                        }
                        
                        // Fiyatları güncelle (kullanıcı grubu fiyat artışı ile)
                        const salesPriceElement = document.getElementById('currentSalesPrice');
                        const originalPrice = parseFloat(product.fiyat);
                        const displayPrice = originalPrice + userGroupMarkup;
                        
                        salesPriceElement.dataset.originalPrice = originalPrice;
                        salesPriceElement.textContent = `${parseFloat(product.fiyat).toLocaleString('tr-TR', {minimumFractionDigits: 2})} ₺`;
                        document.getElementById('currentPurchasePrice').textContent = `${parseFloat(product.satin_alma_fiyati || 0).toLocaleString('tr-TR', {minimumFractionDigits: 2})} ₺`;
                        
                        
                        // Fiyat geçmişini yükle
                        loadPriceHistory(productId);
                        
                        // Modalı göster
                        document.getElementById('productDetailModal').classList.remove('hidden');
                    } else {
                        alert('Ürün detayları yüklenirken hata oluştu.');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    console.error('Product ID:', productId);
                    alert('Ürün detayları yüklenirken hata oluştu: ' + error.message);
                });
        }
        
        // Modalı kapat
        function closeProductDetail() {
            document.getElementById('productDetailModal').classList.add('hidden');
            currentProductId = null;
        }
        
        // Sekme değiştir
        function showTab(tab) {
            // Sekme butonları
            document.getElementById('tabSatis').className = 'modal-tab flex-1 py-2 px-3 text-xs font-medium text-center border-b-2 border-transparent text-gray-500';
            document.getElementById('tabSatin').className = 'modal-tab flex-1 py-2 px-3 text-xs font-medium text-center border-b-2 border-transparent text-gray-500';
            
            // İçerik alanları
            document.getElementById('contentSatis').classList.add('hidden');
            document.getElementById('contentSatin').classList.add('hidden');
            
            if (tab === 'satis') {
                document.getElementById('tabSatis').className = 'modal-tab flex-1 py-2 px-3 text-xs font-medium text-center border-b-2 border-green-500 text-green-600 bg-white active';
                document.getElementById('contentSatis').classList.remove('hidden');
            } else {
                document.getElementById('tabSatin').className = 'modal-tab flex-1 py-2 px-3 text-xs font-medium text-center border-b-2 border-orange-500 text-orange-600 bg-white active';
                document.getElementById('contentSatin').classList.remove('hidden');
            }
        }
        
        // Fiyat geçmişini yükle
        function loadPriceHistory(productId) {
            fetch(`index.php?action=get_price_history&id=${productId}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    const historyContainer = document.getElementById('priceHistory');
                    const purchaseHistoryContainer = document.getElementById('purchasePriceHistory');
                    
                    if (data.success && data.history.length > 0) {
                        // Satış fiyat geçmişi
                        historyContainer.innerHTML = data.history.map(item => `
                            <div class="price-history-item">
                                <div class="flex items-center justify-between gap-3">
                                    <div class="text-xs text-gray-600 truncate flex-1">
                                        ${item.kullanici_ad ? `Güncelleme: <span class="text-blue-600">${item.kullanici_ad}</span>` : (item.aciklama || 'Fiyat güncelleme')}
                                    </div>
                                    <div class="text-xs text-gray-500 flex-shrink-0 whitespace-nowrap">
                                        ${new Date(item.degisim_tarihi).toLocaleDateString('tr-TR')} • <span class="font-semibold text-gray-900">${parseFloat(item.yeni_fiyat).toLocaleString('tr-TR', {minimumFractionDigits: 2})} ₺</span>
                                    </div>
                                </div>
                            </div>
                        `).join('');
                        
                        // Satın alma fiyat geçmişi
                        const purchaseHistory = data.history.filter(item => 
                            item.yeni_satin_alma_fiyati && item.yeni_satin_alma_fiyati > 0
                        );
                        
                        if (purchaseHistory.length > 0) {
                            purchaseHistoryContainer.innerHTML = purchaseHistory.map(item => `
                                <div class="price-history-item">
                                    <div class="flex items-center justify-between gap-3">
                                        <div class="text-xs text-gray-600 truncate flex-1">
                                            ${item.kullanici_ad ? `Güncelleme: <span class="text-orange-600">${item.kullanici_ad}</span>` : (item.aciklama || 'Satın alma fiyatı güncelleme')}
                                        </div>
                                        <div class="text-xs text-gray-500 flex-shrink-0 whitespace-nowrap">
                                            ${new Date(item.degisim_tarihi).toLocaleDateString('tr-TR')} • <span class="font-semibold text-gray-900">${parseFloat(item.yeni_satin_alma_fiyati).toLocaleString('tr-TR', {minimumFractionDigits: 2})} ₺</span>
                                        </div>
                                    </div>
                                </div>
                            `).join('');
                        } else {
                            purchaseHistoryContainer.innerHTML = '<div class="text-sm text-gray-500 text-center py-4">Satın alma fiyat geçmişi bulunamadı</div>';
                        }
                    } else {
                        historyContainer.innerHTML = '<div class="text-sm text-gray-500 text-center py-4">Fiyat geçmişi bulunamadı</div>';
                        purchaseHistoryContainer.innerHTML = '<div class="text-sm text-gray-500 text-center py-4">Satın alma fiyat geçmişi bulunamadı</div>';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('priceHistory').innerHTML = '<div class="text-sm text-red-500 text-center py-4">Fiyat geçmişi yüklenirken hata oluştu</div>';
                    document.getElementById('purchasePriceHistory').innerHTML = '<div class="text-sm text-red-500 text-center py-4">Satın alma fiyat geçmişi yüklenirken hata oluştu</div>';
                });
        }
        
        
        function savePrice() {
            if (!currentEditProductId) return;
            
            const input = document.getElementById('newPriceInput');
            const newPrice = parseFloat(input.value);
            const nameInput = document.getElementById('editPriceProductName');
            const newName = (nameInput && typeof nameInput.value === 'string') ? nameInput.value.trim() : '';
            
            if (Number.isNaN(newPrice) || newPrice < 0) {
                alert('Lütfen geçerli bir fiyat girin');
                return;
            }
            
            updateProductPrice(currentEditProductId, newPrice, newName);
            closePriceEditModal();
        }
        
        const priceUpdateInProgress = new Set();
        async function updateProductPrice(productId, newPrice, newName) {
            if (priceUpdateInProgress.has(productId)) return;
            priceUpdateInProgress.add(productId);

            const controller = new AbortController();
            const timeoutId = setTimeout(() => controller.abort(), 10000); // 10 saniye timeout

            let fetchOptions = {
                method: 'POST',
                signal: controller.signal,
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: productId, fiyat: newPrice, ad: newName })
            };

            try {
                const response = await fetch('index.php?action=update_product_price', fetchOptions);
                clearTimeout(timeoutId);

                const text = await response.text();
                let data = null;
                try {
                    data = JSON.parse(text);
                } catch (e) {
                    throw new Error('Sunucudan geçersiz JSON döndü: ' + text.slice(0, 200));
                }

                if (!response.ok) {
                    throw new Error((data && data.message) ? data.message : (`HTTP ${response.status}`));
                }

                if (data && data.success && data.product) {
                    applyUpdatedPrice(data.product.id, parseFloat(data.product.fiyat));
                    if (data.product && typeof data.product.ad === 'string' && data.product.ad.trim()) {
                        applyUpdatedName(data.product.id, data.product.ad);
                    }
                    alert(data.message || 'Fiyat güncellendi');
                    closePriceEditModal();
                } else {
                    throw new Error((data && data.message) ? data.message : 'Fiyat güncellenemedi');
                }
            } catch (error) {
                clearTimeout(timeoutId);
                console.error('Fiyat güncelleme hatası:', error);
                alert('Fiyat güncellenemedi: ' + (error && error.message ? error.message : error));
            } finally {
                clearTimeout(timeoutId);
                priceUpdateInProgress.delete(productId);
            }
        }
        
        function applyUpdatedPrice(productId, updatedPrice) {
            if (Number.isNaN(updatedPrice)) return;
            const formattedPrice = updatedPrice.toLocaleString('tr-TR', { minimumFractionDigits: 2 });
            document.querySelectorAll(`[data-product-id="${productId}"] .price-text`).forEach(el => {
                el.textContent = `${formattedPrice} ₺`;
            });
            
            const productIndex = initialProducts.findIndex(p => Number(p.id) === Number(productId));
            if (productIndex !== -1) {
                initialProducts[productIndex].fiyat = updatedPrice;
            }
            
            if (currentProductId === productId) {
                const modalPrice = document.getElementById('currentSalesPrice');
                if (modalPrice) {
                    modalPrice.textContent = `${formattedPrice} ₺`;
                }
                const updateLabel = document.getElementById('modalProductUpdated');
                if (updateLabel) {
                    updateLabel.textContent = 'Son güncelleme: az önce';
                }
            }
        }

        function applyUpdatedName(productId, updatedName) {
            const safeName = escapeHtml(updatedName);
            document.querySelectorAll(`[data-product-id="${productId}"] h4`).forEach(el => {
                el.innerHTML = safeName;
            });

            const productIndex = initialProducts.findIndex(p => Number(p.id) === Number(productId));
            if (productIndex !== -1) {
                initialProducts[productIndex].ad = updatedName;
            }
        }
        
        // Modal dışına tıklanınca kapat
        document.getElementById('productDetailModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeProductDetail();
            }
        });
        
        // Ürün ekleme modalı dışına tıklanınca kapat
        document.getElementById('addProductModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeAddProductModal();
            }
        });
        
        // Toplu fiyat güncelleme modalı dışına tıklanınca kapat
        document.getElementById('bulkPriceModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeBulkPriceModal();
            }
        });
        
        // Tüm ürün kartlarındaki son güncelleme zamanlarını formatla
        function updateAllRelativeTimes() {
            document.querySelectorAll('.product-card').forEach(card => {
                const updatedDate = card.getAttribute('data-updated');
                const relativeTimeEl = card.querySelector('.relative-time');
                if (relativeTimeEl && updatedDate) {
                    const formattedTime = formatRelativeTime(updatedDate);
                    relativeTimeEl.textContent = formattedTime || 'bilinmiyor';
                }
            });
        }
        
        // Sayfa yüklendiğinde
        document.addEventListener('DOMContentLoaded', function() {
            // İlk render: server sadece ilk sayfayı gömüyor, JS ile çizdiriyoruz
            if (Array.isArray(initialProducts) && initialProducts.length > 0) {
                displayProducts(initialProducts);
            }

            // Tüm ürün kartlarının son güncelleme zamanlarını formatla
            updateAllRelativeTimes();
            
            const openProductId = sessionStorage.getItem('openProductId');
            if (openProductId) {
                sessionStorage.removeItem('openProductId');
                setTimeout(() => {
                    showProductDetail(parseInt(openProductId));
                }, 500);
            }
            
        });

        // ===== INFINITE SCROLL (DEFAULT LIST) =====
        const pageSize = 40;
        let infiniteOffset = Array.isArray(initialProducts) ? initialProducts.length : 0;
        let infiniteLoading = false;
        let infiniteDone = false;
        
        async function loadMoreProductsIfNeeded() {
            if (infiniteDone || infiniteLoading) return;
            if (currentCategoryId > 0) return;
            const query = document.getElementById('searchInput') ? document.getElementById('searchInput').value.trim() : '';
            if (query) return;

            const thresholdPx = 300;
            const scrollTop = window.scrollY || document.documentElement.scrollTop || document.body.scrollTop || 0;
            const scrollPos = window.innerHeight + scrollTop;
            const docHeight = document.documentElement.scrollHeight;
            if (docHeight - scrollPos > thresholdPx) return;

            infiniteLoading = true;
            try {
                const params = new URLSearchParams();
                params.append('limit', String(pageSize));
                params.append('offset', String(infiniteOffset));
                const url = 'index.php?action=products_page&' + params.toString();

                console.log('Infinite scroll load:', url);
                const response = await fetch(url);
                if (!response.ok) throw new Error(`HTTP ${response.status}`);
                const data = await response.json();
                if (!data || !data.success || !Array.isArray(data.urunler)) {
                    throw new Error((data && data.message) ? data.message : 'Arama sonucu alınamadı');
                }

                if (data.urunler.length === 0) {
                    infiniteDone = true;
                    return;
                }

                // initialProducts'i büyüt ve yeniden çiz
                data.urunler.forEach(p => initialProducts.push(p));
                infiniteOffset = initialProducts.length;
                displayProducts(initialProducts);
                updateAllRelativeTimes();
            } catch (err) {
                console.error('Infinite scroll yükleme hatası:', err);
            } finally {
                infiniteLoading = false;
            }
        }

        window.addEventListener('scroll', function() {
            loadMoreProductsIfNeeded();
        }, { passive: true });

        // İlk ekranda içerik kısa kalırsa (scroll oluşmazsa) yine de devamını yükle
        setTimeout(() => {
            loadMoreProductsIfNeeded();
        }, 200);
        
        // Checkbox change event listener
        document.addEventListener('change', function(e) {
            const checkbox = e.target.closest('.product-checkbox');
            if (checkbox) {
                const productId = parseInt(checkbox.getAttribute('data-product-id'));
                if (checkbox.checked) {
                    selectedProducts.add(productId);
                } else {
                    selectedProducts.delete(productId);
                }
                updateBulkToolbar();
            }
        });
        
        // Long press event listener - Ürün kartlarında long press yapıldığında checkbox'ı işaretle
        let longPressTimer = null;
        let longPressStarted = false;
        let isSelectionMode = false; // Seçim modu aktif mi?
        
        document.addEventListener('touchstart', function(e) {
            const productCard = e.target.closest('.product-card');
            if (!productCard || !canEditPrice) return;
            
            // Checkbox'a doğrudan tıklanmışsa long press başlatma
            if (e.target.closest('.product-checkbox')) return;
            
            longPressStarted = true;
            longPressTimer = setTimeout(() => {
                if (!longPressStarted) return;
                
                isSelectionMode = true; // Seçim modunu aç
                const toggled = toggleProductSelection(productCard);
                if (toggled && navigator.vibrate) {
                    navigator.vibrate(50);
                }
            }, 500); // 500ms long press
        });
        
        document.addEventListener('touchend', function(e) {
            longPressStarted = false;
            if (longPressTimer) {
                clearTimeout(longPressTimer);
                longPressTimer = null;
            }
        });
        
        document.addEventListener('touchmove', function(e) {
            longPressStarted = false;
            if (longPressTimer) {
                clearTimeout(longPressTimer);
                longPressTimer = null;
            }
        });
        
        // Ürün kartlarına click event listener ekle (DOMContentLoaded dışında)
        // Ürün kartlarına, kategori butonlarına ve fiyat düzenleme butonlarına click event listener ekle (DOMContentLoaded dışında)
        document.addEventListener('click', function(e) {
            // Checkbox kontrolü (click event'i tetiklemesin)
            if (e.target.closest('.product-checkbox')) {
                return;
            }
            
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
            const productCard = e.target.closest('.product-card');
            if (productCard) {
                if (isSelectionMode) {
                    e.preventDefault();
                    toggleProductSelection(productCard);
                    return;
                }
                
                const productId = productCard.getAttribute('data-product-id');
                if (productId) {
                    showProductDetail(parseInt(productId));
                }
                return;
            }
            
            // Kategori butonu kontrolü
            const categoryBtn = e.target.closest('.category-select-btn');
            if (categoryBtn) {
                const categoryId = parseInt(categoryBtn.getAttribute('data-category-id'));
                const categoryName = categoryBtn.getAttribute('data-category-name');
                selectCategory(categoryId, categoryName);
            }
        });
        
        
    </script>
</body>
</html>
