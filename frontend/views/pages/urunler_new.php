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

require_once __DIR__ . '/../../../config/database.php';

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
} catch (PDOException $e) {
    $error = "Kategoriler yüklenemedi: " . $e->getMessage();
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
        $where_conditions[] = "(u.ad LIKE ? OR u.aciklama LIKE ?)";
        $params[] = "%$arama%";
        $params[] = "%$arama%";
    }
    
    $where_clause = implode(" AND ", $where_conditions);
    
    $sql = "SELECT u.*, k.ad as kategori_ad 
            FROM urunler u 
            LEFT JOIN kategoriler k ON u.kategori_id = k.id 
            WHERE $where_clause 
            ORDER BY u.ad ASC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $urunler = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Ürünler yüklenemedi: " . $e->getMessage();
}

$success = '';
$error = '';

// Form işlemleri
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                // Ürün ekleme
                $ad = trim($_POST['ad'] ?? '');
                $aciklama = trim($_POST['aciklama'] ?? '');
                $kategori_id_form = intval($_POST['kategori_id'] ?? 0);
                $fiyat = floatval($_POST['fiyat'] ?? 0);
                $stok = intval($_POST['stok'] ?? 0);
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
                        $stmt = $pdo->prepare("INSERT INTO urunler (ad, aciklama, kategori_id, fiyat, stok, resim) VALUES (?, ?, ?, ?, ?, ?)");
                        $stmt->execute([$ad, $aciklama, $kategori_id_form, $fiyat, $stok, $resim_path]);
                        $success = "Ürün başarıyla eklendi!";
                        header("Refresh:2");
                    } catch (PDOException $e) {
                        $error = "Ürün eklenirken hata: " . $e->getMessage();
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
                $stok = intval($_POST['stok'] ?? 0);
                
                if ($id > 0 && !empty($ad) && $kategori_id_form > 0) {
                    try {
                        // Mevcut ürün bilgilerini al
                        $stmt = $pdo->prepare("SELECT * FROM urunler WHERE id = ?");
                        $stmt->execute([$id]);
                        $mevcut_urun = $stmt->fetch(PDO::FETCH_ASSOC);
                        
                        if ($mevcut_urun) {
                            $eski_fiyat = $mevcut_urun['fiyat'];
                            $resim_path = $mevcut_urun['resim'];
                            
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
                            $stmt = $pdo->prepare("UPDATE urunler SET ad = ?, aciklama = ?, kategori_id = ?, fiyat = ?, stok = ?, resim = ? WHERE id = ?");
                            $stmt->execute([$ad, $aciklama, $kategori_id_form, $yeni_fiyat, $stok, $resim_path, $id]);
                            
                            // Fiyat geçmişi kaydet
                            kaydetFiyatGecmisi($pdo, $id, $eski_fiyat, $yeni_fiyat, $_SESSION['user_id'], 'Manuel düzenleme');
                            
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
                $urun_ids = $_POST['urun_ids'] ?? [];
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
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ürünler - Hicret Kuruyemiş</title>
    <script src="https://cdn.tailwindcss.com"></script>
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
    </style>
</head>
<body class="bg-gray-50">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <main class="min-h-screen">
        <!-- Header -->
        <header class="bg-white border-b border-gray-200 sticky top-0 z-40">
            <div class="px-8 py-5">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">Ürünler</h1>
                        <p class="text-gray-600 text-sm mt-1">Ürünlerinizi yönetin ve düzenleyin</p>
                    </div>
                    
                    <!-- Toplu İşlemler -->
                    <div class="flex items-center gap-3">
                        <div id="bulkActions" class="hidden flex items-center gap-2 bg-blue-50 px-4 py-2 rounded-lg border border-blue-200">
                            <span class="text-sm font-medium text-blue-700">
                                <span id="selectedCount">0</span> ürün seçili
                            </span>
                            <button onclick="showBulkCategoryModal()" class="px-3 py-1 bg-blue-600 text-white text-sm rounded-lg hover:bg-blue-700 transition-colors">
                                <i class="fas fa-tags mr-1"></i> Kategori Değiştir
                            </button>
                            <button onclick="bulkDelete()" class="px-3 py-1 bg-red-600 text-white text-sm rounded-lg hover:bg-red-700 transition-colors">
                                <i class="fas fa-trash mr-1"></i> Sil
                            </button>
                        </div>
                        
                        <button 
                            onclick="showAddModal()"
                            class="bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white px-4 py-2 rounded-lg font-semibold text-sm shadow-lg shadow-blue-500/30 hover:shadow-xl hover:shadow-blue-500/50 transition-all duration-200 flex items-center gap-2"
                        >
                            <i class="fas fa-plus w-4 h-4"></i>
                            Yeni Ürün
                        </button>
                    </div>
                </div>
                
                <!-- Filtreler -->
                <div class="flex items-center gap-4">
                    <!-- Kategori Filtresi -->
                    <div class="flex items-center gap-2">
                        <label class="text-sm font-medium text-gray-700">Kategori:</label>
                        <select onchange="filterByCategory(this.value)" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="0">Tüm Kategoriler</option>
                            <?php foreach ($kategoriler as $kat): ?>
                                <option value="<?php echo $kat['id']; ?>" <?php echo $kategori_id == $kat['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($kat['ad']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Arama -->
                    <div class="flex items-center gap-2">
                        <label class="text-sm font-medium text-gray-700">Arama:</label>
                        <div class="relative">
                            <input 
                                type="text" 
                                placeholder="Ürün adı veya açıklama..." 
                                value="<?php echo htmlspecialchars($arama); ?>"
                                onkeyup="if(event.key==='Enter') searchProducts(this.value)"
                                class="pl-10 pr-4 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 w-64"
                            >
                            <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        </div>
                    </div>
                    
                    <!-- Sonuç Sayısı -->
                    <div class="text-sm text-gray-600">
                        <i class="fas fa-box mr-1"></i>
                        <?php echo count($urunler); ?> ürün bulundu
                    </div>
                </div>
            </div>
        </header>

        <!-- Ana İçerik -->
        <div class="p-8">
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

            <!-- Ürünler Grid -->
            <?php if (empty($urunler)): ?>
                <div class="bg-white rounded-xl shadow-sm p-12 text-center border border-gray-100">
                    <i class="fas fa-box-open text-gray-300 text-6xl mb-4"></i>
                    <h3 class="text-xl font-semibold text-gray-700 mb-2">Henüz ürün yok</h3>
                    <p class="text-gray-500 mb-6">İlk ürününüzü ekleyerek başlayın</p>
                    <button onclick="showAddModal()" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg font-medium transition-colors">
                        <i class="fas fa-plus mr-2"></i>Ürün Ekle
                    </button>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5 gap-6">
                    <?php foreach ($urunler as $urun): ?>
                        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-lg hover:-translate-y-1 transition-all duration-300 group relative">
                            <!-- Checkbox -->
                            <div class="absolute top-3 left-3 z-10">
                                <input type="checkbox" class="product-checkbox w-5 h-5 text-blue-600 bg-white border-2 border-gray-300 rounded focus:ring-blue-500 focus:ring-2" value="<?php echo $urun['id']; ?>" onchange="updateBulkActions()">
                            </div>
                            
                            <!-- Düzenleme Butonları -->
                            <div class="absolute top-3 right-3 z-10 flex gap-2 opacity-0 group-hover:opacity-100 transition-opacity duration-200">
                                <button onclick="showPriceHistory(<?php echo $urun['id']; ?>)" class="p-2 bg-white/90 backdrop-blur-sm text-green-600 hover:bg-green-50 rounded-lg shadow-sm transition-colors" title="Fiyat Geçmişi">
                                    <i class="fas fa-chart-line w-4 h-4"></i>
                                </button>
                                <button onclick="editProduct(<?php echo $urun['id']; ?>)" class="p-2 bg-white/90 backdrop-blur-sm text-blue-600 hover:bg-blue-50 rounded-lg shadow-sm transition-colors" title="Düzenle">
                                    <i class="fas fa-edit w-4 h-4"></i>
                                </button>
                                <button onclick="deleteProduct(<?php echo $urun['id']; ?>)" class="p-2 bg-white/90 backdrop-blur-sm text-red-600 hover:bg-red-50 rounded-lg shadow-sm transition-colors" title="Sil">
                                    <i class="fas fa-trash-alt w-4 h-4"></i>
                                </button>
                            </div>

                            <!-- Ürün Resmi -->
                            <?php if (!empty($urun['resim']) && file_exists(__DIR__ . '/../../' . $urun['resim'])): ?>
                                <div class="h-48 bg-gray-100 overflow-hidden relative">
                                    <img src="<?php echo htmlspecialchars($urun['resim']); ?>" alt="<?php echo htmlspecialchars($urun['ad']); ?>" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                                    <div class="absolute inset-0 bg-gradient-to-t from-black/20 via-transparent to-transparent"></div>
                                </div>
                            <?php else: ?>
                                <div class="h-48 bg-gradient-to-br from-blue-50 via-indigo-50 to-purple-50 flex items-center justify-center relative">
                                    <div class="text-center">
                                        <i class="fas fa-image text-4xl text-gray-300 mb-2"></i>
                                        <p class="text-xs text-gray-400">Resim Yok</p>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- Ürün Bilgileri -->
                            <div class="p-4">
                                <!-- Başlık -->
                                <h3 class="text-lg font-bold text-gray-900 mb-2 line-clamp-1 group-hover:text-blue-600 transition-colors">
                                    <?php echo htmlspecialchars($urun['ad']); ?>
                                </h3>

                                <!-- Kategori -->
                                <div class="mb-3">
                                    <span class="inline-block px-2 py-1 bg-purple-100 text-purple-700 rounded-full text-xs font-medium">
                                        <i class="fas fa-tag mr-1"></i><?php echo htmlspecialchars($urun['kategori_ad'] ?? 'Kategori Yok'); ?>
                                    </span>
                                </div>

                                <!-- Açıklama -->
                                <?php if (!empty($urun['aciklama'])): ?>
                                    <p class="text-gray-600 text-sm mb-3 line-clamp-2 leading-relaxed">
                                        <?php echo htmlspecialchars($urun['aciklama']); ?>
                                    </p>
                                <?php endif; ?>

                                <!-- Alt Bilgiler -->
                                <div class="flex items-center justify-between pt-3 border-t border-gray-100">
                                    <!-- Fiyat -->
                                    <div>
                                        <p class="text-xs text-gray-500">Fiyat</p>
                                        <p class="text-lg font-bold text-green-600">
                                            ₺<?php echo number_format($urun['fiyat'], 2, ',', '.'); ?>
                                        </p>
                                    </div>

                                    <!-- Stok -->
                                    <div class="text-right">
                                        <p class="text-xs text-gray-500">Stok</p>
                                        <p class="text-sm font-semibold <?php echo $urun['stok'] > 0 ? 'text-blue-600' : 'text-red-600'; ?>">
                                            <?php echo $urun['stok']; ?> adet
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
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

                            <!-- Fiyat -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">
                                    Fiyat (₺) *
                                </label>
                                <input type="number" name="fiyat" id="productPrice" step="0.01" min="0" required class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all" placeholder="0.00">
                            </div>

                            <!-- Stok -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">
                                    Stok Adedi *
                                </label>
                                <input type="number" name="stok" id="productStock" min="0" required class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all" placeholder="0">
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
                // AJAX ile ürün bilgilerini getir
                fetch(`get_product.php?id=${id}`)
                    .then(response => response.json())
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
                            document.getElementById('productStock').value = product.stok;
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
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Ürün bilgileri yüklenirken hata oluştu.');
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
                
                if (selectedProducts.length > 0) {
                    bulkActions.classList.remove('hidden');
                    selectedCount.textContent = selectedProducts.length;
                } else {
                    bulkActions.classList.add('hidden');
                }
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
                fetch(`get_price_history.php?id=${productId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            document.getElementById('priceHistoryContent').innerHTML = data.html;
                            document.getElementById('priceHistoryModal').classList.remove('hidden');
                        } else {
                            alert('Fiyat geçmişi yüklenirken hata oluştu.');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Fiyat geçmişi yüklenirken hata oluştu.');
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

            function searchProducts(query) {
                const url = new URL(window.location);
                if (query.trim() === '') {
                    url.searchParams.delete('arama');
                } else {
                    url.searchParams.set('arama', query.trim());
                }
                window.location.href = url.toString();
            }
        </script>
    </main>
</body>
</html>
