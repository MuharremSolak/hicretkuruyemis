<?php
/**
 * Gelişmiş Ürünler Sayfası
 * - Ürün ekleme/düzenleme/silme
 * - Toplu işlemler
 * - Fiyat geçmişi
 * - Resim yükleme
 */

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

// Kullanıcı rolünü kontrol et
$user_role = $_SESSION['user_role'] ?? 'kullanici';
$can_edit_price = in_array($user_role, ['admin', 'fiyat_editoru']);
$is_admin = ($user_role === 'admin');
$readonly_mode = !$is_admin; // Yalnızca admin tüm işlemleri görebilir

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../services/TelegramService.php';

// Telegram servisi başlat
$telegramService = new TelegramService($pdo);

// Fiyat geçmişi kaydetme fonksiyonu
function kaydetFiyatGecmisi($pdo, $urun_id, $eski_fiyat, $yeni_fiyat, $kullanici_id, $aciklama = '') {
    if ($eski_fiyat != $yeni_fiyat) {
        $stmt = $pdo->prepare("INSERT INTO urun_fiyat_gecmisi (urun_id, eski_fiyat, yeni_fiyat, degistiren_kullanici_id, aciklama) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$urun_id, $eski_fiyat, $yeni_fiyat, $kullanici_id, $aciklama]);
    }
}

// Kategorileri getir
$kategoriler = [];
try {
    $stmt = $pdo->query("SELECT * FROM kategoriler WHERE aktif = 1 ORDER BY ad ASC");
    $kategoriler = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Debug kategoriler - kaldırıldı
} catch (PDOException $e) {
    $error = "Kategoriler yüklenemedi: " . $e->getMessage();
}

// Filtreleme
$kategori_id = isset($_GET['kategori']) ? intval($_GET['kategori']) : 0;
$arama = isset($_GET['arama']) ? trim($_GET['arama']) : '';

// Debug kaldırıldı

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
        $where_conditions[] = "(u.ad LIKE ? OR u.aciklama LIKE ?)";
        $params[] = "%$arama%";
        $params[] = "%$arama%";
    }
    
    $where_clause = implode(" AND ", $where_conditions);
    
    $sql = "SELECT u.*, k.ad as kategori_ad 
            FROM urunler u 
            LEFT JOIN kategoriler k ON u.kategori_id = k.id 
            WHERE $where_clause 
            ORDER BY u.id ASC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $urunler = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Debug kaldırıldı
} catch (PDOException $e) {
    $error = "Ürünler yüklenemedi: " . $e->getMessage();
}

// Form işlemleri - Sadece admin kullanıcılar için
$success = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $can_edit_price) {
    if (isset($_POST['action'])) {
        $currentAction = $_POST['action'];
        if (!$is_admin) {
            $priceEditorAllowed = ['bulk_price_adjust', 'all_price_adjust'];
            if (!in_array($currentAction, $priceEditorAllowed, true)) {
                $error = "Bu işlem için yetkiniz yok!";
                goto after_post_actions;
            }
        }
        switch ($_POST['action']) {
            case 'add':
                // Ürün ekleme
                $ad = trim($_POST['ad'] ?? '');
                $aciklama = trim($_POST['aciklama'] ?? '');
                $kategori_id_form = intval($_POST['kategori_id'] ?? 0);
                $fiyat = floatval($_POST['fiyat'] ?? 0);
                $satin_alma_fiyati = floatval($_POST['satin_alma_fiyati'] ?? 0);
                $barkod = trim($_POST['barkod'] ?? '');
                $stok = 0;
                $resim_path = null;
                
                // Resim yükleme
                if (isset($_FILES['resim']) && $_FILES['resim']['error'] === UPLOAD_ERR_OK) {
                    $upload_dir = __DIR__ . '/../../images/urunler/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    
                    $file_extension = strtolower(pathinfo($_FILES['resim']['name'], PATHINFO_EXTENSION));
                    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                    
                    if (in_array($file_extension, $allowed_extensions)) {
                        $file_name = uniqid() . '.' . $file_extension;
                        $file_path = $upload_dir . $file_name;
                        
                        if (move_uploaded_file($_FILES['resim']['tmp_name'], $file_path)) {
                            $resim_path = 'images/urunler/' . $file_name;
                        }
                    }
                }
                
                if (!empty($ad) && $kategori_id_form > 0) {
                    try {
                        $stmt = $pdo->prepare("INSERT INTO urunler (ad, aciklama, kategori_id, fiyat, satin_alma_fiyati, stok, resim, barkod) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                        $stmt->execute([$ad, $aciklama, $kategori_id_form, $fiyat, $satin_alma_fiyati, $stok, $resim_path, $barkod]);
                        $success = "Ürün başarıyla eklendi!";
                        header("Refresh:2");
                    } catch (PDOException $e) {
                        $error = "Ürün eklenirken hata: " . $e->getMessage();
                    }
                }
                break;

            case 'bulk_price_adjust':
                $urun_ids_json = $_POST['urun_ids'] ?? '[]';
                $urun_ids = array_map('intval', json_decode($urun_ids_json, true) ?: []);
                $operation = $_POST['operation'] === 'decrease' ? 'decrease' : 'increase';
                $amount = floatval($_POST['amount'] ?? 0);
                $amount_type = $_POST['amount_type'] === 'percent' ? 'percent' : 'value';
                $description = trim($_POST['aciklama'] ?? 'Toplu fiyat güncelleme');

                if (!empty($urun_ids) && $amount > 0) {
                    try {
                        $placeholders = str_repeat('?,', count($urun_ids) - 1) . '?';
                        $stmt = $pdo->prepare("SELECT id, fiyat FROM urunler WHERE id IN ($placeholders) AND aktif = 1");
                        $stmt->execute($urun_ids);
                        $secili_urunler = $stmt->fetchAll(PDO::FETCH_ASSOC);

                        foreach ($secili_urunler as $urun) {
                            $eski_fiyat = floatval($urun['fiyat']);
                            $degisim = $amount_type === 'percent'
                                ? ($eski_fiyat * $amount / 100)
                                : $amount;

                            if ($operation === 'decrease') {
                                $degisim *= -1;
                            }

                            $yeni_fiyat = max(0, $eski_fiyat + $degisim);

                            if ($yeni_fiyat !== $eski_fiyat) {
                                $update_stmt = $pdo->prepare("UPDATE urunler SET fiyat = ? WHERE id = ?");
                                $update_stmt->execute([$yeni_fiyat, $urun['id']]);
                                kaydetFiyatGecmisi($pdo, $urun['id'], $eski_fiyat, $yeni_fiyat, $_SESSION['user_id'], $description);

                                // Telegram mesajı gönder
                                try {
                                    $kullanici_ad = $_SESSION['user_name'] ?? 'Sistem';
                                    $telegramService->sendPriceChangeNotification($urun_ad, $eski_fiyat, $yeni_fiyat, $kullanici_ad);
                                } catch (Exception $telegram_error) {
                                    error_log("Telegram hatası: " . $telegram_error->getMessage());
                                }
                            }
                        }

                        $success = count($secili_urunler) . " ürünün fiyatı güncellendi!";
                        header("Refresh:2");
                    } catch (PDOException $e) {
                        $error = "Toplu fiyat güncellemesi sırasında hata: " . $e->getMessage();
                    }
                }
                break;

            case 'all_price_adjust':
                $operation = $_POST['operation'] === 'decrease' ? 'decrease' : 'increase';
                $amount = floatval($_POST['amount'] ?? 0);
                $amount_type = $_POST['amount_type'] === 'percent' ? 'percent' : 'value';
                $description = trim($_POST['aciklama'] ?? 'Toplu fiyat güncelleme (tüm ürünler)');

                if ($amount > 0) {
                    try {
                        $stmt = $pdo->query("SELECT id, fiyat FROM urunler WHERE aktif = 1");
                        $tum_urunler = $stmt->fetchAll(PDO::FETCH_ASSOC);

                        foreach ($tum_urunler as $urun) {
                            $eski_fiyat = floatval($urun['fiyat']);
                            $degisim = $amount_type === 'percent'
                                ? ($eski_fiyat * $amount / 100)
                                : $amount;

                            if ($operation === 'decrease') {
                                $degisim *= -1;
                            }

                            $yeni_fiyat = max(0, $eski_fiyat + $degisim);

                            if ($yeni_fiyat !== $eski_fiyat) {
                                $update_stmt = $pdo->prepare("UPDATE urunler SET fiyat = ? WHERE id = ?");
                                $update_stmt->execute([$yeni_fiyat, $urun['id']]);
                                kaydetFiyatGecmisi($pdo, $urun['id'], $eski_fiyat, $yeni_fiyat, $_SESSION['user_id'], $description);

                                // Bildirim oluştur
                                $urun_bilgi = $pdo->prepare("SELECT ad FROM urunler WHERE id = ?");
                                $urun_bilgi->execute([$urun['id']]);
                                $urun_ad = $urun_bilgi->fetchColumn();

                                $bildirim_baslik = "Fiyat Güncelleme: " . $urun_ad;
                                $bildirim_mesaj = "Ürün fiyatı " . number_format($eski_fiyat, 2) . "₺'den " . number_format($yeni_fiyat, 2) . "₺'ye güncellendi.";

                                $bildirim_stmt = $pdo->prepare("INSERT INTO bildirimler (baslik, mesaj, urun_id, eski_fiyat, yeni_fiyat, degisen_kullanici_id) VALUES (?, ?, ?, ?, ?, ?)");
                                $bildirim_stmt->execute([$bildirim_baslik, $bildirim_mesaj, $urun['id'], $eski_fiyat, $yeni_fiyat, $_SESSION['user_id']]);

                                // Telegram mesajı gönder
                                try {
                                    $kullanici_ad = $_SESSION['user_name'] ?? 'Sistem';
                                    $telegramService->sendPriceChangeNotification($urun_ad, $eski_fiyat, $yeni_fiyat, $kullanici_ad);
                                } catch (Exception $telegram_error) {
                                    error_log("Telegram hatası: " . $telegram_error->getMessage());
                                }
                            }
                        }

                        $success = count($tum_urunler) . " ürünün fiyatı güncellendi!";
                        header("Refresh:2");
                    } catch (PDOException $e) {
                        $error = "Tüm ürünlerin fiyatı güncellenirken hata: " . $e->getMessage();
                    }
                }
                break;
                
            case 'edit':
                // Ürün düzenleme
                $id = intval($_POST['id'] ?? 0);
                $ad = trim($_POST['ad'] ?? '');
                $aciklama = trim($_POST['aciklama'] ?? '');
                $kategori_id_form = intval($_POST['kategori_id'] ?? 0);
                $yeni_fiyat = floatval($_POST['fiyat'] ?? 0);
                $yeni_satin_alma_fiyati = floatval($_POST['satin_alma_fiyati'] ?? 0);
                $barkod = trim($_POST['barkod'] ?? '');
                
                if ($id > 0 && !empty($ad) && $kategori_id_form > 0) {
                    try {
                        // Mevcut ürün bilgilerini al
                        $stmt = $pdo->prepare("SELECT * FROM urunler WHERE id = ?");
                        $stmt->execute([$id]);
                        $mevcut_urun = $stmt->fetch(PDO::FETCH_ASSOC);
                        
                        if ($mevcut_urun) {
                            $eski_fiyat = $mevcut_urun['fiyat'];
                            $eski_satin_alma_fiyati = $mevcut_urun['satin_alma_fiyati'] ?? 0;
                            $resim_path = $mevcut_urun['resim'];
                            $stok = $mevcut_urun['stok'];
                            
                            // Yeni resim yükleme
                            if (isset($_FILES['resim']) && $_FILES['resim']['error'] === UPLOAD_ERR_OK) {
                                $upload_dir = __DIR__ . '/../../images/urunler/';
                                if (!is_dir($upload_dir)) {
                                    mkdir($upload_dir, 0755, true);
                                }
                                
                                $file_extension = strtolower(pathinfo($_FILES['resim']['name'], PATHINFO_EXTENSION));
                                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                                
                                if (in_array($file_extension, $allowed_extensions)) {
                                    $file_name = uniqid() . '.' . $file_extension;
                                    $file_path = $upload_dir . $file_name;
                                    
                                    if (move_uploaded_file($_FILES['resim']['tmp_name'], $file_path)) {
                                        // Eski resmi sil
                                        if ($resim_path && file_exists(__DIR__ . '/../../' . $resim_path)) {
                                            unlink(__DIR__ . '/../../' . $resim_path);
                                        }
                                        $resim_path = 'images/urunler/' . $file_name;
                                    }
                                }
                            }
                            
                            // Ürünü güncelle
                            $stmt = $pdo->prepare("UPDATE urunler SET ad = ?, aciklama = ?, kategori_id = ?, fiyat = ?, satin_alma_fiyati = ?, stok = ?, resim = ?, barkod = ? WHERE id = ?");
                            $stmt->execute([$ad, $aciklama, $kategori_id_form, $yeni_fiyat, $yeni_satin_alma_fiyati, $stok, $resim_path, $barkod, $id]);
                            
                            // Fiyat geçmişi kaydet
                            kaydetFiyatGecmisi($pdo, $id, $eski_fiyat, $yeni_fiyat, $_SESSION['user_id'], 'Manuel düzenleme');
                            
                            // Telegram mesajı gönder (fiyat değişmişse)
                            if ($yeni_fiyat !== $eski_fiyat) {
                                try {
                                    $kullanici_ad = $_SESSION['user_name'] ?? 'Sistem';
                                    $telegramService->sendPriceChangeNotification($ad, $eski_fiyat, $yeni_fiyat, $kullanici_ad);
                                } catch (Exception $telegram_error) {
                                    error_log("Telegram hatası: " . $telegram_error->getMessage());
                                }
                            }
                            
                            $success = "Ürün başarıyla güncellendi!";
                            header("Refresh:2");
                        }
                    } catch (PDOException $e) {
                        $error = "Ürün güncellenirken hata: " . $e->getMessage();
                    }
                }
                break;
                
            case 'delete':
                // Ürün silme
                $id = intval($_POST['id'] ?? 0);
                if ($id > 0) {
                    try {
                        $stmt = $pdo->prepare("UPDATE urunler SET aktif = 0 WHERE id = ?");
                        $stmt->execute([$id]);
                        $success = "Ürün başarıyla silindi!";
                        header("Refresh:2");
                    } catch (PDOException $e) {
                        $error = "Ürün silinirken hata: " . $e->getMessage();
                    }
                }
                break;
                
            case 'bulk_category':
                // Toplu kategori değiştirme
                $urun_ids_json = $_POST['urun_ids'] ?? '[]';
                $urun_ids = json_decode($urun_ids_json, true) ?: [];
                $yeni_kategori = intval($_POST['yeni_kategori'] ?? 0);
                
                if (!empty($urun_ids) && $yeni_kategori > 0) {
                    try {
                        $placeholders = str_repeat('?,', count($urun_ids) - 1) . '?';
                        $stmt = $pdo->prepare("UPDATE urunler SET kategori_id = ? WHERE id IN ($placeholders)");
                        $params = array_merge([$yeni_kategori], $urun_ids);
                        $stmt->execute($params);
                        
                        $success = count($urun_ids) . " ürünün kategorisi güncellendi!";
                        header("Refresh:2");
                    } catch (PDOException $e) {
                        $error = "Toplu kategori güncellemesi sırasında hata: " . $e->getMessage();
                    }
                }
                break;
                
            case 'bulk_delete':
                // Toplu silme
                $urun_ids = $_POST['urun_ids'] ?? [];
                
                if (!empty($urun_ids)) {
                    try {
                        $placeholders = str_repeat('?,', count($urun_ids) - 1) . '?';
                        $stmt = $pdo->prepare("UPDATE urunler SET aktif = 0 WHERE id IN ($placeholders)");
                        $stmt->execute($urun_ids);
                        
                        $success = count($urun_ids) . " ürün silindi!";
                        header("Refresh:2");
                    } catch (PDOException $e) {
                        $error = "Toplu silme sırasında hata: " . $e->getMessage();
                    }
                }
                break;
        }
    }
    
after_post_actions:
    // Form işlemlerinden sonra ürünleri yeniden yükle
    try {
        $where_conditions = ["u.aktif = 1"];
        $params = [];
        
        if ($kategori_id > 0) {
            $where_conditions[] = "u.kategori_id = ?";
            $params[] = $kategori_id;
        }
        
        if (!empty($arama)) {
            $where_conditions[] = "(u.ad LIKE ? OR u.aciklama LIKE ?)";
            $params[] = "%$arama%";
            $params[] = "%$arama%";
        }
        
        $where_clause = implode(" AND ", $where_conditions);
        
        $sql = "SELECT u.*, k.ad as kategori_ad 
                FROM urunler u 
                LEFT JOIN kategoriler k ON u.kategori_id = k.id 
                WHERE $where_clause 
                ORDER BY u.id ASC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $urunler = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Debug kaldırıldı
    } catch (PDOException $e) {
        $error = "Ürünler yeniden yüklenemedi: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ürünler - Hicret Kuruyemiş</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        // Tailwind production warning'ini gizle
        if (typeof tailwind !== 'undefined' && tailwind.config) {
            console.warn = function() {};
        }
    </script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        body { 
            font-family: 'Inter', sans-serif;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        main {
            margin-left: 20rem; /* w-80 = 20rem */
        }
        
        /* Mobil uyumluluk */
        @media (max-width: 1024px) {
            main {
                margin-left: 0;
                padding-top: 0;
            }
            
            .mobile-hidden {
                display: none;
            }
            
            .mobile-full {
                width: 100%;
            }
            
            .mobile-text-sm {
                font-size: 0.875rem;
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
            header .py-6 {
                padding-top: 1rem;
                padding-bottom: 1rem;
            }
            header .flex.items-center.justify-between {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            .products-table {
                font-size: 0.8rem;
            }
            /* Mobilde resim ve checkbox alanını gizle */
            .products-table .image-col,
            .products-table .w-5 {
                display: none;
            }
            /* Mobilde tablo başlığını gizle */
            .products-table .bg-gradient-to-r.from-gray-50 {
                display: none;
            }
            /* Mobilde sadece ürün adı, fiyat ve işlemler göster */
            .products-table .table-grid {
                display: flex;
                flex-direction: column;
                gap: 0;
            }
            /* Ürün adı - her zaman göster */
            .products-table .table-grid > .mobile-field[data-label="Ürün Adı"] {
                display: block;
                padding: 0.75rem 0 0.5rem 0;
                border-bottom: 1px solid #f3f4f6;
            }
            /* Satış Fiyatı - göster */
            .products-table .table-grid > .mobile-field[data-label="Satış Fiyatı"] {
                display: flex;
                align-items: center;
                justify-content: space-between;
                padding: 0.75rem 0;
                border-bottom: 1px solid #f3f4f6;
            }
            .products-table .table-grid > .mobile-field[data-label="Satış Fiyatı"]::before {
                content: "Fiyat:";
                font-weight: 600;
                color: #6b7280;
                font-size: 0.875rem;
                margin-right: 1rem;
                flex-shrink: 0;
            }
            /* İşlemler - göster */
            .products-table .table-grid > .mobile-field[data-label="İşlemler"] {
                display: flex;
                justify-content: flex-end;
                padding: 0.75rem 0 0 0;
                border-bottom: none;
            }
            .products-table .table-grid > .mobile-field[data-label="İşlemler"]::before {
                display: none;
            }
            /* Diğer alanları gizle (Kategori, Tarih, Satın Alma, Barkod) */
            .products-table .table-grid > .mobile-field[data-label="Kategori"],
            .products-table .table-grid > .mobile-field[data-label="Tarih"],
            .products-table .table-grid > .mobile-field[data-label="Satın Alma Fiyatı"],
            .products-table .table-grid > .mobile-field[data-label="Barkod"] {
                display: none;
            }
            .products-table .table-row {
                padding: 1rem;
                border-bottom: 1px solid #e5e7eb;
            }
        }
        
        /* Line clamp utilities */
        .line-clamp-1 {
            display: -webkit-box;
            -webkit-line-clamp: 1;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .line-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        /* Custom scrollbar */
        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
        }
        .custom-scrollbar::-webkit-scrollbar-track {
            background: #f1f5f9;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 3px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
        
        /* Daha kompakt tablo */
        .products-table {
            font-size: 0.92rem;
        }
        .products-table .table-header {
            font-size: 0.68rem;
            letter-spacing: 0.05em;
            padding-top: 0.6rem;
            padding-bottom: 0.6rem;
        }
        .products-table .table-row {
            padding-top: 0.75rem;
            padding-bottom: 0.75rem;
        }
        .products-table .table-row .meta-text {
            font-size: 0.78rem;
        }
        .products-table .table-grid {
            display: grid;
            grid-template-columns: minmax(200px, 2.5fr) minmax(150px, 1.6fr) minmax(120px, 1fr) minmax(150px, 1.1fr) minmax(150px, 1.1fr) minmax(150px, 1.1fr) minmax(100px, 0.8fr);
            column-gap: 0.75rem;
            align-items: center;
        }
        .products-table .image-col {
            width: 60px;
            flex: 0 0 60px;
        }
        @media (max-width: 1280px) {
            .products-table .table-grid {
                grid-template-columns: minmax(180px, 2.3fr) minmax(130px, 1.4fr) minmax(110px, 1fr) repeat(3, minmax(130px, 1fr)) minmax(90px, 0.8fr);
            }
        }
        @media (max-width: 1440px) {
            .products-table {
                font-size: 0.88rem;
            }
            .products-table .table-row {
                gap: 0.5rem;
            }
            .products-table .product-name {
                font-size: 0.95rem;
            }
        }
    </style>
</head>
<body class="bg-gray-50">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <main class="min-h-screen">
        <!-- Header -->
        <header class="bg-gradient-to-r from-white to-gray-50 border-b border-gray-200 sticky top-0 z-40 shadow-sm">
            <div class="px-4 sm:px-6 lg:px-12 py-4 sm:py-6">
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-5">
                    <div>
                        <div class="flex items-center gap-3 mb-2">
                            <div class="w-10 h-10 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-xl flex items-center justify-center shadow-lg shadow-blue-500/30">
                                <i class="fas fa-box text-white"></i>
                            </div>
                            <div>
                                <h1 class="text-xl sm:text-2xl font-bold text-gray-900">Ürünler</h1>
                                <p class="text-gray-500 text-xs">
                                    <?php if ($readonly_mode): ?>
                                        Sadece görüntüleme modu
                                    <?php else: ?>
                                        Ürünlerinizi yönetin ve düzenleyin
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <?php if (!$readonly_mode): ?>
                        <!-- Toplu İşlemler - Sadece Admin -->
                        <div class="flex items-center gap-2">
                            <div id="bulkActions" class="hidden flex items-center gap-2 bg-gradient-to-r from-blue-50 to-indigo-50 px-4 py-2 rounded-xl border border-blue-200 shadow-sm">
                                <span class="text-sm font-semibold text-blue-700">
                                    <span id="selectedCount">0</span> seçili
                                </span>
                                <button onclick="showBulkCategoryModal()" class="px-3 py-1.5 bg-blue-600 text-white text-xs font-medium rounded-lg hover:bg-blue-700 transition-colors shadow-sm">
                                    <i class="fas fa-tags mr-1"></i> Kategori
                                </button>
                                <button onclick="showBulkPriceModal()" class="px-3 py-1.5 bg-amber-500 text-white text-xs font-medium rounded-lg hover:bg-amber-600 transition-colors shadow-sm">
                                    <i class="fas fa-coins mr-1"></i> Fiyat
                                </button>
                                <button onclick="bulkDelete()" class="px-3 py-1.5 bg-red-500 text-white text-xs font-medium rounded-lg hover:bg-red-600 transition-colors shadow-sm">
                                    <i class="fas fa-trash mr-1"></i> Sil
                                </button>
                            </div>

                            <a
                                href="export_urunler_xls"
                                class="bg-gradient-to-r from-green-600 to-emerald-600 hover:from-green-700 hover:to-emerald-700 text-white px-5 py-2.5 rounded-xl font-semibold text-sm shadow-lg shadow-green-500/30 hover:shadow-xl hover:shadow-green-500/40 transition-all duration-200 flex items-center gap-2"
                            >
                                <i class="fas fa-file-excel"></i>
                                Excel İndir
                            </a>
                            <a
                                href="import_urunler"
                                class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-5 py-2.5 rounded-xl font-semibold text-sm shadow-lg shadow-blue-500/30 hover:shadow-xl hover:shadow-blue-500/40 transition-all duration-200 flex items-center gap-2"
                            >
                                <i class="fas fa-file-import"></i>
                                İçe Aktar
                            </a>
                            <button
                                onclick="showAddModal()"
                                class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-5 py-2.5 rounded-xl font-semibold text-sm shadow-lg shadow-blue-500/30 hover:shadow-xl hover:shadow-blue-500/40 transition-all duration-200 flex items-center gap-2"
                            >
                                <i class="fas fa-plus"></i>
                                Yeni Ürün Ekle
                            </button>
                        </div>
                    <?php else: ?>
                        <!-- Kullanıcı Modu Bilgilendirmesi -->
                        <div class="bg-gradient-to-r from-green-50 to-emerald-50 border border-green-200 px-4 py-2 rounded-xl flex items-center gap-2 shadow-sm">
                            <i class="fas fa-eye text-green-600"></i>
                            <span class="text-sm font-medium text-green-800">Sadece Görüntüleme</span>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Filtreler -->
                <div class="flex items-center gap-3 bg-white/80 backdrop-blur-sm p-4 rounded-xl border border-gray-200">
                    <!-- Tümünü Seç -->
                    <?php if (!$readonly_mode): ?>
                    <div class="flex items-center gap-2 pr-3 border-r border-gray-200">
                        <input type="checkbox" id="selectAll" onchange="toggleSelectAll()" class="w-4 h-4 text-blue-600 bg-white border-2 border-gray-300 rounded focus:ring-blue-500 focus:ring-2">
                        <label for="selectAll" class="text-xs font-medium text-gray-600 cursor-pointer">Tümü</label>
                    </div>
                    <?php endif; ?>

                    <!-- Kategori Filtresi -->
                    <div class="flex items-center gap-2">
                        <i class="fas fa-filter text-gray-400 text-sm"></i>
                        <select onchange="filterByCategory(this.value)" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                            <option value="0">Tüm Kategoriler</option>
                            <?php foreach ($kategoriler as $kat): ?>
                                <option value="<?php echo $kat['id']; ?>" <?php echo $kategori_id == $kat['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($kat['ad']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Arama -->
                    <div class="flex-1 flex items-center gap-2">
                        <div class="relative flex-1 max-w-md">
                            <input
                                type="text"
                                placeholder="Ürün ara..."
                                value="<?php echo htmlspecialchars($arama); ?>"
                                id="searchInput"
                                oninput="liveSearch()"
                                onkeyup="if(event.key==='Enter') searchProducts()"
                                class="pl-10 pr-20 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 w-full bg-white"
                            >
                            <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                            <button type="button" onclick="searchProducts()" class="absolute right-2 top-1/2 -translate-y-1/2 px-3 py-1 text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-md transition-colors">Ara</button>
                        </div>
                    </div>

                    <!-- Sonuç Sayısı -->
                    <div class="flex items-center gap-2 px-3 py-2 bg-gray-100 rounded-lg">
                        <i class="fas fa-box text-gray-500 text-sm"></i>
                        <span class="text-sm font-semibold text-gray-700"><?php echo count($urunler); ?></span>
                        <span class="text-xs text-gray-500">ürün</span>
                    </div>
                </div>
            </div>
        </header>

        <!-- Ana İçerik -->
        <div class="px-4 sm:px-6 lg:px-12 py-4 sm:py-6 lg:py-8">
            <!-- Başarı/Hata Mesajları -->
            <?php if (!empty($success)): ?>
                <div class="mb-6 bg-green-50 border-l-4 border-green-500 text-green-700 p-4 rounded-lg flex items-start">
                    <i class="fas fa-check-circle w-5 h-5 mr-3 flex-shrink-0 mt-0.5"></i>
                    <span class="text-sm"><?php echo htmlspecialchars($success); ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded-lg flex items-start">
                    <i class="fas fa-exclamation-circle w-5 h-5 mr-3 flex-shrink-0 mt-0.5"></i>
                    <span class="text-sm"><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <!-- Ürünler Liste Görünümü -->
            <?php if (empty($urunler)): ?>
                <div class="bg-gradient-to-br from-white to-gray-50 rounded-2xl shadow-lg p-16 text-center border border-gray-200">
                    <div class="w-24 h-24 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-box-open text-blue-500 text-4xl"></i>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-800 mb-2">Henüz ürün yok</h3>
                    <p class="text-gray-500 mb-8 max-w-md mx-auto">İlk ürününüzü ekleyerek ürün yönetimine başlayın</p>
                    <button onclick="showAddModal()" class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-8 py-3 rounded-xl font-semibold transition-all shadow-lg shadow-blue-500/30 hover:shadow-xl hover:shadow-blue-500/40">
                        <i class="fas fa-plus mr-2"></i>İlk Ürünü Ekle
                    </button>
                </div>
            <?php else: ?>
                <div class="bg-white rounded-2xl shadow-lg border border-gray-200 overflow-hidden products-table">
                    <!-- Tablo Başlığı -->
                    <div class="bg-gradient-to-r from-gray-50 to-slate-50 px-4 py-3.5 border-b border-gray-200">
                        <div class="flex items-center gap-2">
                            <div class="w-5">
                                <!-- Checkbox alanı -->
                            </div>
                            <div class="image-col">
                                <!-- Resim alanı -->
                            </div>
                            <div class="flex-1 table-grid text-xs font-bold text-gray-700 uppercase tracking-wide">
                                <div>Ürün Adı</div>
                                <div>Kategori</div>
                                <div>Tarih</div>
                                <div>Satın Alma</div>
                                <div>Satış Fiyatı</div>
                                <div>Barkod</div>
                                <div class="text-right">İşlemler</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="divide-y divide-gray-100">
                        <?php foreach ($urunler as $urun): ?>
                            <div class="px-4 py-3.5 hover:bg-gradient-to-r hover:from-blue-50 hover:to-indigo-50 transition-all duration-200 group">
                                <div class="flex items-center gap-2">
                                    <?php if (!$readonly_mode): ?>
                                        <!-- Checkbox - Sadece Admin -->
                                        <div class="w-5">
                                            <input type="checkbox" class="product-checkbox w-5 h-5 text-blue-600 bg-white border-2 border-gray-300 rounded focus:ring-blue-500 focus:ring-2" value="<?php echo $urun['id']; ?>" onchange="updateBulkActions()">
                                        </div>
                                    <?php else: ?>
                                        <!-- Mobil Görüntüleme İkonu -->
                                        <div class="w-5 flex justify-center">
                                            <i class="fas fa-mobile-alt text-green-500 text-sm"></i>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Ürün Resmi -->
                                    <div class="image-col">
                                        <div class="w-12 h-12 rounded-xl overflow-hidden border-2 border-gray-200 bg-gradient-to-br from-blue-50 via-indigo-50 to-purple-50 flex items-center justify-center shadow-sm group-hover:shadow-md group-hover:border-blue-300 transition-all">
                                            <?php if (!empty($urun['resim']) && file_exists(__DIR__ . '/../../' . $urun['resim'])): ?>
                                                <img src="<?php echo htmlspecialchars($urun['resim']); ?>" alt="<?php echo htmlspecialchars($urun['ad']); ?>" class="w-full h-full object-cover">
                                            <?php else: ?>
                                                <i class="fas fa-image text-gray-300 text-lg"></i>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <!-- Tablo İçeriği -->
                                    <div class="flex-1 table-grid items-center">
                                        <!-- Ürün Adı -->
                                        <div data-label="Ürün Adı" class="mobile-field">
                                            <h3 class="font-semibold text-gray-900 mb-1 text-sm">
                                                <?php echo htmlspecialchars($urun['ad']); ?>
                                            </h3>
                                            <?php if (!empty($urun['aciklama'])): ?>
                                                <p class="text-xs text-gray-600 line-clamp-1">
                                                    <?php echo htmlspecialchars($urun['aciklama']); ?>
                                                </p>
                                            <?php endif; ?>
                                        </div>

                                        <!-- Kategori -->
                                        <div data-label="Kategori" class="mobile-field">
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-gradient-to-r from-purple-100 to-indigo-100 text-purple-700 border border-purple-200">
                                                <i class="fas fa-tag mr-1.5"></i>
                                                <?php echo htmlspecialchars($urun['kategori_ad'] ?? 'Kategori Yok'); ?>
                                            </span>
                                        </div>

                                        <!-- Tarih -->
                                        <div data-label="Tarih" class="mobile-field">
                                            <div class="text-xs text-gray-500">
                                                <i class="fas fa-clock mr-1"></i>
                                                <?php echo date('d.m.y', strtotime($urun['guncelleme_tarihi'] ?? $urun['olusturma_tarihi'])); ?>
                                            </div>
                                        </div>

                                        <!-- Satın Alma Fiyatı -->
                                        <div data-label="Satın Alma Fiyatı" class="mobile-field">
                                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-orange-100 text-orange-700">
                                                <i class="fas fa-shopping-cart mr-1"></i>
                                                ₺<?php echo number_format(floatval($urun['satin_alma_fiyati'] ?? 0), 2, ',', '.'); ?>
                                            </span>
                                        </div>

                                        <!-- Satış Fiyatı -->
                                        <div data-label="Satış Fiyatı" class="mobile-field">
                                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                                                <i class="fas fa-money-bill-wave mr-1"></i>
                                                ₺<?php echo number_format(floatval($urun['fiyat'] ?? 0), 2, ',', '.'); ?>
                                            </span>
                                        </div>

                                        <!-- Barkod -->
                                        <div data-label="Barkod" class="mobile-field">
                                            <?php if (!empty($urun['barkod'])): ?>
                                                <div class="text-xs font-mono bg-blue-50 text-blue-700 px-2 py-1 rounded border border-blue-200" title="<?php echo htmlspecialchars($urun['barkod']); ?>">
                                                    <i class="fas fa-barcode mr-1"></i>
                                                    <?php echo htmlspecialchars($urun['barkod']); ?>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-gray-400 text-xs">-</span>
                                            <?php endif; ?>
                                        </div>

                                        <!-- İşlemler -->
                                        <div data-label="İşlemler" class="mobile-field flex justify-end gap-1">
                                            <?php if (!$readonly_mode): ?>
                                                <!-- Admin: Tüm İşlemler -->
                                                <button onclick="showPriceHistory(<?php echo $urun['id']; ?>)" class="p-1.5 text-green-600 hover:bg-green-50 rounded-md transition-colors" title="Fiyat Geçmişi">
                                                    <i class="fas fa-chart-line w-3 h-3"></i>
                                                </button>
                                                <button onclick="editProduct(<?php echo $urun['id']; ?>)" class="p-1.5 text-blue-600 hover:bg-blue-50 rounded-md transition-colors" title="Düzenle">
                                                    <i class="fas fa-edit w-3 h-3"></i>
                                                </button>
                                                <button onclick="deleteProduct(<?php echo $urun['id']; ?>)" class="p-1.5 text-red-600 hover:bg-red-50 rounded-md transition-colors" title="Sil">
                                                    <i class="fas fa-trash-alt w-3 h-3"></i>
                                                </button>
                                            <?php else: ?>
                                                <!-- Kullanıcı: Sadece Fiyat Geçmişi -->
                                                <button onclick="showPriceHistory(<?php echo $urun['id']; ?>)" class="p-1.5 text-green-600 hover:bg-green-50 rounded-md transition-colors" title="Fiyat Geçmişi Görüntüle">
                                                    <i class="fas fa-chart-line w-3 h-3"></i>
                                                </button>
                                                <div class="p-1.5 text-gray-400" title="Sadece Görüntüleme">
                                                    <i class="fas fa-eye w-3 h-3"></i>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Modal: Ürün Ekle/Düzenle -->
        <div id="productModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-xl shadow-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto custom-scrollbar">
                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between sticky top-0 bg-white">
                    <h3 id="modalTitle" class="text-xl font-bold text-gray-900 flex items-center gap-2">
                        <i class="fas fa-plus-circle text-blue-600"></i>
                        Yeni Ürün Ekle
                    </h3>
                    <button onclick="closeModal()" class="text-gray-500 hover:text-gray-700">
                        <i class="fas fa-times w-5 h-5"></i>
                    </button>
                </div>
                
                <form id="productForm" method="POST" enctype="multipart/form-data" class="p-6 space-y-6">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="id" id="productId">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Sol Kolon -->
                        <div class="space-y-4">
                            <!-- Ürün Adı -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">
                                    Ürün Adı *
                                </label>
                                <input type="text" name="ad" id="productName" required class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all" placeholder="Örn: Antep Fıstığı">
                            </div>

                            <!-- Kategori -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">
                                    Kategori *
                                </label>
                                <select name="kategori_id" id="productCategory" required class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all">
                                    <option value="">Kategori Seçin</option>
                                    <?php foreach ($kategoriler as $kat): ?>
                                        <option value="<?php echo $kat['id']; ?>"><?php echo htmlspecialchars($kat['ad']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Satın Alma Fiyatı -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">
                                    Satın Alma Fiyatı (₺)
                                </label>
                                <input type="number" name="satin_alma_fiyati" id="productPurchasePrice" step="0.01" min="0" class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all" placeholder="0.00" oninput="calculateProfitMargin()">
                                <p class="text-xs text-gray-500 mt-1">
                                    <i class="fas fa-info-circle mr-1"></i>
                                    Ürünü satın aldığınız maliyet fiyatı (opsiyonel)
                                </p>
                            </div>

                            <!-- Satış Fiyatı -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">
                                    Satış Fiyatı (₺) *
                                </label>
                                <input type="number" name="fiyat" id="productPrice" step="0.01" min="0" required class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all" placeholder="0.00">
                            </div>

                            <!-- Barkod -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">
                                    Barkod
                                </label>
                                <input type="text" name="barkod" id="productBarcode" class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all" placeholder="Örn: 123456789012">
                                <p class="text-xs text-gray-500 mt-1">
                                    <i class="fas fa-barcode mr-1"></i>
                                    Ürünün barkod numarası (isteğe bağlı)
                                </p>
                            </div>
                        </div>

                        <!-- Sağ Kolon -->
                        <div class="space-y-4">
                            <!-- Açıklama -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">
                                    Açıklama
                                </label>
                                <textarea name="aciklama" id="productDescription" rows="4" class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all" placeholder="Ürün açıklaması..."></textarea>
                            </div>

                            <!-- Resim -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">
                                    Ürün Resmi
                                </label>
                                
                                <!-- Mevcut resim önizlemesi -->
                                <div id="currentImagePreview" class="hidden mb-3">
                                    <p class="text-xs text-gray-600 mb-2">Mevcut resim:</p>
                                    <img id="currentImage" src="" alt="" class="w-32 h-32 object-cover rounded-lg border border-gray-200">
                                </div>
                                
                                <!-- Yeni resim yükleme -->
                                <div class="relative">
                                    <input type="file" name="resim" id="productImage" accept="image/*" class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                                    <p class="text-xs text-gray-500 mt-2">JPG, JPEG, PNG, GIF veya WEBP formatında resim yükleyebilirsiniz.</p>
                                </div>
                                
                                <!-- Resim önizleme -->
                                <div id="imagePreview" class="hidden mt-3">
                                    <img id="previewImage" src="" alt="Önizleme" class="w-32 h-32 object-cover rounded-lg border border-gray-200">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex gap-3 pt-4 border-t border-gray-200">
                        <button type="submit" class="flex-1 bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white py-3 rounded-lg font-semibold shadow-lg shadow-blue-500/30 hover:shadow-xl hover:shadow-blue-500/50 transition-all duration-200 flex items-center justify-center gap-2">
                            <i id="submitIcon" class="fas fa-plus w-4 h-4"></i>
                            <span id="submitText">Ekle</span>
                        </button>
                        <button type="button" onclick="closeModal()" class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-900 py-3 rounded-lg font-semibold transition-all duration-200">
                            İptal
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Toplu Kategori Değiştirme -->
        <div id="bulkCategoryModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-xl shadow-2xl max-w-md w-full">
                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                    <h3 class="text-xl font-bold text-gray-900 flex items-center gap-2">
                        <i class="fas fa-tags text-blue-600"></i>
                        Toplu Kategori Değiştir
                    </h3>
                    <button onclick="closeBulkCategoryModal()" class="text-gray-500 hover:text-gray-700">
                        <i class="fas fa-times w-5 h-5"></i>
                    </button>
                </div>
                
                <form method="POST" class="p-6 space-y-4">
                    <input type="hidden" name="action" value="bulk_category">
                    <input type="hidden" name="urun_ids" id="bulkProductIds">
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            Yeni Kategori
                        </label>
                        <select name="yeni_kategori" required class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all">
                            <option value="">Kategori Seçin</option>
                            <?php foreach ($kategoriler as $kat): ?>
                                <option value="<?php echo $kat['id']; ?>"><?php echo htmlspecialchars($kat['ad']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="bg-blue-50 p-4 rounded-lg">
                        <p class="text-sm text-blue-700">
                            <i class="fas fa-info-circle mr-2"></i>
                            <span id="bulkCategoryCount">0</span> ürünün kategorisi değiştirilecek.
                        </p>
                    </div>

                    <div class="flex gap-3 pt-4">
                        <button type="submit" class="flex-1 bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white py-3 rounded-lg font-semibold transition-all duration-200">
                            <i class="fas fa-check mr-2"></i>Değiştir
                        </button>
                        <button type="button" onclick="closeBulkCategoryModal()" class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-900 py-3 rounded-lg font-semibold transition-all duration-200">
                            İptal
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Fiyat Geçmişi -->
        <div id="priceHistoryModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-xl shadow-2xl max-w-4xl w-full max-h-[80vh] overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                    <h3 class="text-xl font-bold text-gray-900 flex items-center gap-2">
                        <i class="fas fa-chart-line text-green-600"></i>
                        Fiyat Geçmişi
                    </h3>
                    <button onclick="closePriceHistoryModal()" class="text-gray-500 hover:text-gray-700">
                        <i class="fas fa-times w-5 h-5"></i>
                    </button>
                </div>
                
                <div class="p-6">
                    <div id="priceHistoryContent" class="custom-scrollbar max-h-96 overflow-y-auto">
                        <!-- Fiyat geçmişi buraya yüklenecek -->
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal: Toplu Fiyat Güncelleme (Seçili Ürünler) -->
        <div id="bulkPriceModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-xl shadow-2xl max-w-md w-full">
                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                    <h3 class="text-xl font-bold text-gray-900 flex items-center gap-2">
                        <i class="fas fa-coins text-amber-500"></i>
                        Seçili Ürünlerde Fiyat Güncelle
                    </h3>
                    <button onclick="closeBulkPriceModal()" class="text-gray-500 hover:text-gray-700">
                        <i class="fas fa-times w-5 h-5"></i>
                    </button>
                </div>
                
                <form method="POST" class="p-6 space-y-4">
                    <input type="hidden" name="action" value="bulk_price_adjust">
                    <input type="hidden" name="urun_ids" id="bulkPriceProductIds">
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">İşlem</label>
                        <div class="flex items-center gap-4">
                            <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                                <input type="radio" name="operation" value="increase" checked class="text-amber-500 focus:ring-amber-500">
                                <span class="font-medium">Artır</span>
                            </label>
                            <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                                <input type="radio" name="operation" value="decrease" class="text-amber-500 focus:ring-amber-500">
                                <span class="font-medium">Azalt</span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Tutar (₺)</label>
                        <input type="hidden" name="amount_type" value="value">
                        <div class="relative">
                            <input type="number" name="amount" step="0.01" min="0" required class="w-full px-4 py-2 pr-12 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-amber-500 focus:ring-4 focus:ring-amber-500/10 transition-all" placeholder="Örn: 10.00">
                            <span class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-500 font-semibold">₺</span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Açıklama</label>
                        <input type="text" name="aciklama" class="w-full px-4 py-2 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-amber-500 focus:ring-4 focus:ring-amber-500/10 transition-all" placeholder="Örn: Kampanya fiyat güncellemesi">
                    </div>

                    <div class="bg-amber-50 border border-amber-200 rounded-lg p-4 text-sm text-amber-700">
                        <i class="fas fa-info-circle mr-2"></i>
                        <span id="bulkPriceInfo">0 ürün için fiyat güncellenecek.</span>
                    </div>

                    <div class="flex gap-3 pt-4">
                        <button type="submit" class="flex-1 bg-amber-500 hover:bg-amber-600 text-white py-3 rounded-lg font-semibold transition-all duration-200">
                            <i class="fas fa-check mr-2"></i>Uygula
                        </button>
                        <button type="button" onclick="closeBulkPriceModal()" class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-900 py-3 rounded-lg font-semibold transition-all duration-200">
                            İptal
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Toplu Fiyat Güncelleme (Tüm Ürünler) -->
        <div id="allPriceModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-xl shadow-2xl max-w-md w-full">
                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                    <h3 class="text-xl font-bold text-gray-900 flex items-center gap-2">
                        <i class="fas fa-bolt text-amber-500"></i>
                        Tüm Ürünlerde Fiyat Güncelle
                    </h3>
                    <button onclick="closeAllPriceModal()" class="text-gray-500 hover:text-gray-700">
                        <i class="fas fa-times w-5 h-5"></i>
                    </button>
                </div>
                
                <form method="POST" class="p-6 space-y-4">
                    <input type="hidden" name="action" value="all_price_adjust">
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">İşlem</label>
                        <div class="flex items-center gap-4">
                            <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                                <input type="radio" name="operation" value="increase" checked class="text-amber-500 focus:ring-amber-500">
                                <span class="font-medium">Artır</span>
                            </label>
                            <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                                <input type="radio" name="operation" value="decrease" class="text-amber-500 focus:ring-amber-500">
                                <span class="font-medium">Azalt</span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Tutar (₺)</label>
                        <input type="hidden" name="amount_type" value="value">
                        <div class="relative">
                            <input type="number" name="amount" step="0.01" min="0" required class="w-full px-4 py-2 pr-12 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-amber-500 focus:ring-4 focus:ring-amber-500/10 transition-all" placeholder="Örn: 5.00">
                            <span class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-500 font-semibold">₺</span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Açıklama</label>
                        <input type="text" name="aciklama" class="w-full px-4 py-2 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-amber-500 focus:ring-4 focus:ring-amber-500/10 transition-all" placeholder="Örn: Genel fiyat artışı">
                    </div>

                    <div class="bg-amber-50 border border-amber-200 rounded-lg p-4 text-sm text-amber-700">
                        <i class="fas fa-exclamation-triangle mr-2"></i>
                        Bu işlem tüm ürünlerde uygulanacaktır.
                    </div>

                    <div class="flex gap-3 pt-4">
                        <button type="submit" class="flex-1 bg-amber-500 hover:bg-amber-600 text-white py-3 rounded-lg font-semibold transition-all duration-200">
                            <i class="fas fa-check mr-2"></i>Uygula
                        </button>
                        <button type="button" onclick="closeAllPriceModal()" class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-900 py-3 rounded-lg font-semibold transition-all duration-200">
                            İptal
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <script>
            // Global değişkenler
            let selectedProducts = [];
            
            // Sayfa yüklendiğinde
            document.addEventListener('DOMContentLoaded', function() {
                // Resim önizleme
                document.getElementById('productImage').addEventListener('change', function(e) {
                    const file = e.target.files[0];
                    if (file) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            document.getElementById('previewImage').src = e.target.result;
                            document.getElementById('imagePreview').classList.remove('hidden');
                        };
                        reader.readAsDataURL(file);
                    } else {
                        document.getElementById('imagePreview').classList.add('hidden');
                    }
                });
            });

            // Modal fonksiyonları
            function showAddModal() {
                document.getElementById('modalTitle').innerHTML = '<i class="fas fa-plus-circle text-blue-600"></i> Yeni Ürün Ekle';
                document.getElementById('formAction').value = 'add';
                document.getElementById('submitIcon').className = 'fas fa-plus w-4 h-4';
                document.getElementById('submitText').textContent = 'Ekle';
                document.getElementById('productForm').reset();
                document.getElementById('productId').value = '';
                document.getElementById('currentImagePreview').classList.add('hidden');
                document.getElementById('imagePreview').classList.add('hidden');
                document.getElementById('productModal').classList.remove('hidden');
            }

            function editProduct(id) {
                // Routing sistemi üzerinden AJAX ile ürün bilgilerini getir
                const currentUrl = new URL(window.location);
                currentUrl.searchParams.set('action', 'get_product');
                currentUrl.searchParams.set('id', id);
                const apiUrl = currentUrl.toString();
                
                fetch(apiUrl)
                    .then(response => {
                        if (!response.ok) {
                            throw new Error(`HTTP ${response.status}`);
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.success) {
                            const product = data.product;
                            
                            document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit text-blue-600"></i> Ürün Düzenle';
                            document.getElementById('formAction').value = 'edit';
                            document.getElementById('submitIcon').className = 'fas fa-save w-4 h-4';
                            document.getElementById('submitText').textContent = 'Kaydet';
                            
                            document.getElementById('productId').value = product.id;
                            document.getElementById('productName').value = product.ad;
                            document.getElementById('productCategory').value = product.kategori_id;
                            document.getElementById('productPrice').value = product.fiyat;
                            document.getElementById('productPurchasePrice').value = product.satin_alma_fiyati || '';
                            document.getElementById('productBarcode').value = product.barkod || '';
                            document.getElementById('productDescription').value = product.aciklama || '';
                            
                            // Mevcut resim göster
                            if (product.resim) {
                                document.getElementById('currentImage').src = product.resim;
                                document.getElementById('currentImagePreview').classList.remove('hidden');
                            } else {
                                document.getElementById('currentImagePreview').classList.add('hidden');
                            }
                            
                            document.getElementById('imagePreview').classList.add('hidden');
                            document.getElementById('productModal').classList.remove('hidden');
                        } else {
                            alert('Ürün bilgileri yüklenirken hata oluştu: ' + (data.message || 'Bilinmeyen hata'));
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Ürün bilgileri yüklenirken hata oluştu: ' + error.message);
                    });
            }

            function deleteProduct(id) {
                if (confirm('Bu ürünü silmek istediğinize emin misiniz?')) {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.innerHTML = `
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="${id}">
                    `;
                    document.body.appendChild(form);
                    form.submit();
                }
            }

            function closeModal() {
                document.getElementById('productModal').classList.add('hidden');
            }

            // Toplu işlemler
            function updateBulkActions() {
                const checkboxes = document.querySelectorAll('.product-checkbox:checked');
                selectedProducts = Array.from(checkboxes).map(cb => cb.value);
                
                const bulkActions = document.getElementById('bulkActions');
                const selectedCount = document.getElementById('selectedCount');
                const selectAll = document.getElementById('selectAll');
                const allCheckboxes = document.querySelectorAll('.product-checkbox');
                
                if (selectedProducts.length > 0) {
                    bulkActions.classList.remove('hidden');
                    selectedCount.textContent = selectedProducts.length;
                } else {
                    bulkActions.classList.add('hidden');
                }
                
                // Select all checkbox durumunu güncelle
                if (selectedProducts.length === allCheckboxes.length) {
                    selectAll.checked = true;
                    selectAll.indeterminate = false;
                } else if (selectedProducts.length > 0) {
                    selectAll.checked = false;
                    selectAll.indeterminate = true;
                } else {
                    selectAll.checked = false;
                    selectAll.indeterminate = false;
                }
            }

            // Tümünü seç/iptal et
            function toggleSelectAll() {
                const selectAll = document.getElementById('selectAll');
                const checkboxes = document.querySelectorAll('.product-checkbox');
                
                checkboxes.forEach(checkbox => {
                    checkbox.checked = selectAll.checked;
                });
                
                updateBulkActions();
            }

            function showBulkCategoryModal() {
                if (selectedProducts.length === 0) {
                    alert('Lütfen en az bir ürün seçin.');
                    return;
                }
                
                document.getElementById('bulkProductIds').value = JSON.stringify(selectedProducts);
                document.getElementById('bulkCategoryCount').textContent = selectedProducts.length;
                document.getElementById('bulkCategoryModal').classList.remove('hidden');
            }

            function closeBulkCategoryModal() {
                document.getElementById('bulkCategoryModal').classList.add('hidden');
            }

            function bulkDelete() {
                if (selectedProducts.length === 0) {
                    alert('Lütfen en az bir ürün seçin.');
                    return;
                }
                
                if (confirm(`${selectedProducts.length} ürünü silmek istediğinize emin misiniz?`)) {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.innerHTML = `
                        <input type="hidden" name="action" value="bulk_delete">
                        ${selectedProducts.map(id => `<input type="hidden" name="urun_ids[]" value="${id}">`).join('')}
                    `;
                    document.body.appendChild(form);
                    form.submit();
                }
            }

            // Fiyat geçmişi
            function showPriceHistory(productId) {
                // Routing sistemi üzerinden API çağrısı yap
                const currentUrl = new URL(window.location);
                currentUrl.searchParams.set('action', 'get_price_history');
                currentUrl.searchParams.set('id', productId);
                const apiUrl = currentUrl.toString();
                
                fetch(apiUrl)
                    .then(response => {
                        if (!response.ok) {
                            return response.text().then(text => {
                                throw new Error(`HTTP ${response.status}: ${text}`);
                            });
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.success) {
                            // HTML oluştur
                            let html = '<div class="mb-4">';
                            html += '<h4 class="text-lg font-semibold text-gray-900 mb-4">Fiyat Geçmişi</h4>';
                            html += '</div>';
                            
                            if (data.history && data.history.length > 0) {
                                html += '<div class="space-y-3">';
                                data.history.forEach(record => {
                                    const isIncrease = parseFloat(record.yeni_fiyat) > parseFloat(record.eski_fiyat);
                                    const icon = isIncrease ? 'fa-arrow-up' : 'fa-arrow-down';
                                    const color = isIncrease ? 'text-red-600' : 'text-green-600';
                                    const bgColor = isIncrease ? 'bg-red-50' : 'bg-green-50';
                                    
                                    html += '<div class="flex items-center justify-between p-3 ' + bgColor + ' rounded-lg border">';
                                    html += '<div class="flex items-center gap-3">';
                                    html += '<div class="w-8 h-8 ' + bgColor + ' rounded-full flex items-center justify-center">';
                                    html += '<i class="fas ' + icon + ' ' + color + ' text-sm"></i>';
                                    html += '</div>';
                                    html += '<div>';
                                    html += '<div class="flex items-center gap-2 mb-1">';
                                    html += '<span class="text-sm font-medium text-gray-900">₺' + parseFloat(record.eski_fiyat).toFixed(2).replace('.', ',') + '</span>';
                                    html += '<i class="fas fa-arrow-right text-gray-400 text-xs"></i>';
                                    html += '<span class="text-sm font-bold ' + color + '">₺' + parseFloat(record.yeni_fiyat).toFixed(2).replace('.', ',') + '</span>';
                                    html += '</div>';
                                    if (record.aciklama) {
                                        html += '<p class="text-xs text-gray-600">' + record.aciklama + '</p>';
                                    }
                                    html += '</div>';
                                    html += '</div>';
                                    html += '<div class="text-right">';
                                    html += '<p class="text-xs text-gray-500">' + new Date(record.degisim_tarihi).toLocaleDateString('tr-TR') + '</p>';
                                    if (record.kullanici_ad) {
                                        html += '<p class="text-xs text-gray-400">by ' + record.kullanici_ad + '</p>';
                                    }
                                    html += '</div>';
                                    html += '</div>';
                                });
                                html += '</div>';
                            } else {
                                html += '<div class="text-center py-8">';
                                html += '<i class="fas fa-chart-line text-gray-300 text-4xl mb-3"></i>';
                                html += '<p class="text-gray-500">Henüz fiyat değişikliği kaydı bulunmuyor.</p>';
                                html += '</div>';
                            }
                            
                            document.getElementById('priceHistoryContent').innerHTML = html;
                            document.getElementById('priceHistoryModal').classList.remove('hidden');
                        } else {
                            alert('Fiyat geçmişi yüklenirken hata oluştu: ' + (data.message || 'Bilinmeyen hata'));
                        }
                    })
                    .catch(error => {
                        console.error('Fetch error:', error);
                        alert('Fiyat geçmişi yüklenirken hata oluştu: ' + error.message);
                    });
            }

            function closePriceHistoryModal() {
                document.getElementById('priceHistoryModal').classList.add('hidden');
            }

            // Filtreleme fonksiyonları
            function filterByCategory(categoryId) {
                const url = new URL(window.location);
                if (categoryId == 0) {
                    url.searchParams.delete('kategori');
                } else {
                    url.searchParams.set('kategori', categoryId);
                }
                window.location.href = url.toString();
            }

            function searchProducts() {
                const query = document.getElementById('searchInput').value;
                const url = new URL(window.location);
                if (query.trim() === '') {
                    url.searchParams.delete('arama');
                } else {
                    url.searchParams.set('arama', query.trim());
                }
                window.location.href = url.toString();
            }

            // Live search fonksiyonu
            let searchTimeout;
            function liveSearch() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    const query = document.getElementById('searchInput').value.trim();
                    
                    // Minimum 2 karakter veya boş arama için çalışsın
                    if (query.length >= 2 || query.length === 0) {
                        const url = new URL(window.location);
                        if (query === '') {
                            url.searchParams.delete('arama');
                        } else {
                            url.searchParams.set('arama', query);
                        }
                        window.location.href = url.toString();
                    }
                }, 800); // 800ms bekle (kullanıcı yazmayı bitirsin)
            }

            // Toplu fiyat modalları
            function showBulkPriceModal() {
                if (selectedProducts.length === 0) {
                    alert('Lütfen fiyatını güncellemek için en az bir ürün seçin.');
                    return;
                }
                document.getElementById('bulkPriceProductIds').value = JSON.stringify(selectedProducts);
                document.getElementById('bulkPriceInfo').textContent = `${selectedProducts.length} ürün için fiyat güncellenecek.`;
                document.getElementById('bulkPriceModal').classList.remove('hidden');
            }

            function closeBulkPriceModal() {
                document.getElementById('bulkPriceModal').classList.add('hidden');
            }

            function showAllPriceModal() {
                document.getElementById('allPriceModal').classList.remove('hidden');
            }

            function closeAllPriceModal() {
                document.getElementById('allPriceModal').classList.add('hidden');
            }

        </script>
    </main>
</body>
</html>
