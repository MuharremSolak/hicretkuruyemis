<?php
/**
 * Kategoriler Sayfası
 */

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

$user = $_SESSION['user'] ?? [];

// Veritabanı bağlantısı
require_once __DIR__ . '/../../../config/database.php';

// Kategorileri getir ve her kategorideki ürün sayısını al
$kategoriler = [];
$urun_sayilari = [];
try {
    $stmt = $pdo->query("SELECT * FROM kategoriler WHERE aktif = 1 ORDER BY ad ASC");
    $kategoriler = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Her kategori için ürün sayısını al
    foreach ($kategoriler as $kat) {
        $stmt = $pdo->prepare("SELECT COUNT(*) as sayi FROM urunler WHERE kategori_id = ? AND aktif = 1");
        $stmt->execute([$kat['id']]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $urun_sayilari[$kat['id']] = $result['sayi'] ?? 0;
    }
} catch (PDOException $e) {
    $error = "Kategoriler yüklenemedi: " . $e->getMessage();
}

// Görünüm türü (liste veya grid)
$gorunum = $_GET['gorunum'] ?? 'grid';


// Kategori işlemleri
$success = '';
$edit_kategori = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $ad = trim($_POST['ad'] ?? '');
        $aciklama = trim($_POST['aciklama'] ?? '');
        $resim_path = null;
        
        // Resim yükleme işlemi
        if (isset($_FILES['resim']) && $_FILES['resim']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = __DIR__ . '/../../images/kategoriler/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_extension = strtolower(pathinfo($_FILES['resim']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            
            if (in_array($file_extension, $allowed_extensions)) {
                $file_name = uniqid() . '.' . $file_extension;
                $file_path = $upload_dir . $file_name;
                
                if (move_uploaded_file($_FILES['resim']['tmp_name'], $file_path)) {
                    $resim_path = 'images/kategoriler/' . $file_name;
                }
            }
        }
        
        if (!empty($ad)) {
            try {
                $existing = $pdo->prepare("SELECT id, aktif FROM kategoriler WHERE ad = ? LIMIT 1");
                $existing->execute([$ad]);
                $existingRow = $existing->fetch(PDO::FETCH_ASSOC);
                if ($existingRow) {
                    if (intval($existingRow['aktif'] ?? 1) === 0) {
                        $upd = $pdo->prepare("UPDATE kategoriler SET aktif = 1, aciklama = ?, resim = COALESCE(?, resim) WHERE id = ?");
                        $upd->execute([$aciklama, $resim_path, intval($existingRow['id'])]);
                        $success = "Bu kategori daha önce silinmişti, tekrar aktif edildi!";
                        header("Refresh:2");
                    } else {
                        $error = "Bu kategori adı zaten kayıtlı.";
                    }
                } else {
                    $stmt = $pdo->prepare("INSERT INTO kategoriler (ad, aciklama, resim) VALUES (?, ?, ?)");
                    $stmt->execute([$ad, $aciklama, $resim_path]);
                    $success = "Kategori başarıyla eklendi!";
                    header("Refresh:2");
                }
            } catch (PDOException $e) {
                $error = "Kategori eklenirken hata: " . $e->getMessage();
            }
        }
    } elseif ($_POST['action'] === 'edit') {
        $id = intval($_POST['id'] ?? 0);
        $ad = trim($_POST['ad'] ?? '');
        $aciklama = trim($_POST['aciklama'] ?? '');
        $remove_resim = isset($_POST['remove_resim']) && $_POST['remove_resim'] === '1';
        $resim_path = null;
        
        // Mevcut kategori bilgilerini al
        $stmt = $pdo->prepare("SELECT resim FROM kategoriler WHERE id = ?");
        $stmt->execute([$id]);
        $current_kategori = $stmt->fetch(PDO::FETCH_ASSOC);
        $current_resim = $current_kategori['resim'] ?? null;

        // Resmi kaldırma isteği varsa mevcut resmi sil
        if ($remove_resim) {
            if ($current_resim && file_exists(__DIR__ . '/../../' . $current_resim)) {
                @unlink(__DIR__ . '/../../' . $current_resim);
            }
            $current_resim = null;
        }
        
        // Yeni resim yükleme işlemi
        if (isset($_FILES['resim']) && $_FILES['resim']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = __DIR__ . '/../../images/kategoriler/';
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
                    if ($current_resim && file_exists(__DIR__ . '/../../' . $current_resim)) {
                        unlink(__DIR__ . '/../../' . $current_resim);
                    }
                    $resim_path = 'images/kategoriler/' . $file_name;
                } else {
                    $resim_path = $current_resim;
                }
            } else {
                $resim_path = $current_resim;
            }
        } else {
            $resim_path = $current_resim;
        }
        
        if ($id > 0 && !empty($ad)) {
            try {
                $stmt = $pdo->prepare("UPDATE kategoriler SET ad = ?, aciklama = ?, resim = ? WHERE id = ?");
                $stmt->execute([$ad, $aciklama, $resim_path, $id]);
                $success = "Kategori başarıyla güncellendi!";
                header("Refresh:2");
            } catch (PDOException $e) {
                $error = "Kategori güncellenirken hata: " . $e->getMessage();
            }
        }
    } elseif ($_POST['action'] === 'delete') {
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            try {
                $stmt = $pdo->prepare("UPDATE kategoriler SET aktif = 0 WHERE id = ?");
                $stmt->execute([$id]);
                $success = "Kategori başarıyla silindi!";
                header("Refresh:2");
            } catch (PDOException $e) {
                $error = "Kategori silinirken hata: " . $e->getMessage();
            }
        }
    }
}

// Düzenleme için kategori bilgisini getir
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    try {
        $stmt = $pdo->prepare("SELECT * FROM kategoriler WHERE id = ? AND aktif = 1");
        $stmt->execute([$edit_id]);
        $edit_kategori = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error = "Kategori yüklenemedi: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kategoriler - Hicret Kuruyemiş</title>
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
            header .flex.items-center.justify-between {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            header h1 {
                font-size: 1.25rem;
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
    </style>
</head>
<body class="bg-gray-50">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <main class="min-h-screen">
        <header class="bg-white border-b border-gray-200 sticky top-0 z-40">
            <div class="px-4 sm:px-6 lg:px-12 py-4 sm:py-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Kategoriler</h1>
                    <p class="text-gray-600 text-sm mt-1">Ürün kategorilerini yönetin</p>
                </div>
                <div class="flex items-center gap-3">
                    <!-- Görünüm Seçeneği -->
                    <div class="flex items-center gap-2 bg-gray-100 p-1 rounded-lg">
                        <a href="kategoriler?gorunum=grid" class="p-2 rounded transition-all <?php echo $gorunum === 'grid' ? 'bg-blue-600 text-white shadow-sm' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-200'; ?>" title="Grid Görünüm">
                            <i class="fas fa-th w-4 h-4"></i>
                        </a>
                        <a href="kategoriler?gorunum=liste" class="p-2 rounded transition-all <?php echo $gorunum === 'liste' ? 'bg-blue-600 text-white shadow-sm' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-200'; ?>" title="Liste Görünüm">
                            <i class="fas fa-list w-4 h-4"></i>
                        </a>
                    </div>
                    
                    <!-- Yeni Kategori Butonu -->
                    <button 
                        onclick="document.getElementById('kategoriModal').classList.remove('hidden'); document.getElementById('editForm').style.display='none'; document.getElementById('addForm').style.display='block';"
                        class="bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white px-4 py-2 rounded-lg font-semibold text-sm shadow-lg shadow-blue-500/30 hover:shadow-xl hover:shadow-blue-500/50 transition-all duration-200 flex items-center gap-2"
                    >
                        <i class="fas fa-plus w-4 h-4"></i>
                        Yeni Kategori
                    </button>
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

            <!-- Kategoriler - Grid Görünümü -->
            <?php if ($gorunum === 'grid'): ?>
                <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-6">
                    <?php if (empty($kategoriler)): ?>
                        <div class="col-span-full bg-white rounded-xl shadow-sm p-8 text-center border border-gray-100">
                            <i class="fas fa-inbox text-gray-300 text-4xl mb-3 block"></i>
                            <p class="text-gray-500 font-medium">Henüz kategori eklenmemiş</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($kategoriler as $kat): ?>
                            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-lg hover:-translate-y-1 transition-all duration-300 group relative cursor-pointer" onclick="window.location.href='urunler?kategori=<?php echo $kat['id']; ?>'" title="<?php echo htmlspecialchars($kat['ad']); ?> kategorisindeki ürünleri görüntüle"
                                <!-- Düzenleme Butonları (Üst Sağ) -->
                                <div class="absolute top-3 right-3 z-10 flex gap-2 opacity-0 group-hover:opacity-100 transition-opacity duration-200">
                                    <button 
                                        onclick="event.stopPropagation(); editKategori(<?php echo $kat['id']; ?>, '<?php echo htmlspecialchars($kat['ad'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($kat['aciklama'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($kat['resim'] ?? '', ENT_QUOTES); ?>')"
                                        class="p-2 bg-white/90 backdrop-blur-sm text-blue-600 hover:bg-blue-50 rounded-lg shadow-sm transition-colors"
                                        title="Düzenle"
                                    >
                                        <i class="fas fa-edit w-4 h-4"></i>
                                    </button>
                                    <form method="POST" onsubmit="return confirm('Bu kategoriyi silmek istediğinize emin misiniz?');" style="display:inline;">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $kat['id']; ?>">
                                        <button 
                                            type="submit" 
                                            onclick="event.stopPropagation();"
                                            class="p-2 bg-white/90 backdrop-blur-sm text-red-600 hover:bg-red-50 rounded-lg shadow-sm transition-colors"
                                            title="Sil"
                                        >
                                            <i class="fas fa-trash-alt w-4 h-4"></i>
                                        </button>
                                    </form>
                                </div>
                                
                                <!-- Kategori Resmi -->
                                <?php if (!empty($kat['resim']) && file_exists(__DIR__ . '/../../' . $kat['resim'])): ?>
                                    <div class="h-40 bg-gray-100 overflow-hidden relative">
                                        <img src="<?php echo htmlspecialchars($kat['resim']); ?>" 
                                             alt="<?php echo htmlspecialchars($kat['ad']); ?>" 
                                             class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                                        <!-- Gradient Overlay -->
                                        <div class="absolute inset-0 bg-gradient-to-t from-black/20 via-transparent to-transparent"></div>
                                    </div>
                                <?php else: ?>
                                    <div class="h-40 bg-gradient-to-br from-blue-50 via-indigo-50 to-purple-50 flex items-center justify-center relative">
                                        <div class="text-center">
                                            <i class="fas fa-image text-4xl text-gray-300 mb-2"></i>
                                            <p class="text-xs text-gray-400">Resim Yok</p>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Kart İçeriği -->
                                <div class="p-4">
                                    <!-- Başlık -->
                                    <h4 class="text-lg font-bold text-gray-900 mb-2 group-hover:text-blue-600 transition-colors line-clamp-1">
                                        <?php echo htmlspecialchars($kat['ad']); ?>
                                    </h4>
                                    
                                    <!-- Açıklama -->
                                    <?php if (!empty($kat['aciklama'])): ?>
                                        <p class="text-gray-600 text-sm mb-3 line-clamp-2 leading-relaxed">
                                            <?php echo htmlspecialchars($kat['aciklama']); ?>
                                        </p>
                                    <?php endif; ?>
                                    
                                    <!-- Alt Bilgiler -->
                                    <div class="flex items-center justify-between pt-3 border-t border-gray-100">
                                        <!-- Ürün Sayısı -->
                                        <div class="flex items-center gap-2">
                                            <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center">
                                                <i class="fas fa-box text-blue-600 text-xs"></i>
                                            </div>
                                            <div>
                                                <p class="text-sm font-semibold text-gray-900"><?php echo $urun_sayilari[$kat['id']]; ?></p>
                                                <p class="text-xs text-gray-500">Ürün</p>
                                            </div>
                                        </div>
                                        
                                        <!-- Tarih -->
                                        <div class="text-right">
                                            <p class="text-xs text-gray-500">Oluşturulma</p>
                                            <p class="text-xs font-medium text-gray-700">
                                                <?php echo date('d.m.Y', strtotime($kat['olusturma_tarihi'])); ?>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

            <!-- Kategoriler - Liste Görünümü -->
            <?php else: ?>
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <?php if (empty($kategoriler)): ?>
                        <div class="p-8 text-center">
                            <i class="fas fa-inbox text-gray-300 text-4xl mb-3 block"></i>
                            <p class="text-gray-500 font-medium">Henüz kategori eklenmemiş</p>
                        </div>
                    <?php else: ?>
                        <div class="divide-y divide-gray-100">
                            <?php foreach ($kategoriler as $kat): ?>
                                <div class="p-5 hover:bg-blue-50 transition-colors group cursor-pointer" onclick="window.location.href='urunler?kategori=<?php echo $kat['id']; ?>'" title="<?php echo htmlspecialchars($kat['ad']); ?> kategorisindeki ürünleri görüntüle">
                                    <div class="flex items-start justify-between">
                                        <div class="flex items-start gap-4 flex-1">
                                            <!-- Kategori Resmi (Liste Görünümü) -->
                                            <div class="flex-shrink-0">
                                                <?php if (!empty($kat['resim']) && file_exists(__DIR__ . '/../../' . $kat['resim'])): ?>
                                                    <img src="<?php echo htmlspecialchars($kat['resim']); ?>" 
                                                         alt="<?php echo htmlspecialchars($kat['ad']); ?>" 
                                                         class="w-16 h-16 object-cover rounded-lg border border-gray-200">
                                                <?php else: ?>
                                                    <div class="w-16 h-16 bg-gradient-to-br from-blue-50 to-purple-50 rounded-lg border border-gray-200 flex items-center justify-center">
                                                        <i class="fas fa-image text-gray-300"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <div class="flex-1">
                                                <div class="flex items-center gap-3 mb-2">
                                                    <h4 class="text-lg font-bold text-gray-900 group-hover:text-blue-600 transition-colors">
                                                        <?php echo htmlspecialchars($kat['ad']); ?>
                                                    </h4>
                                                <span class="inline-block px-2.5 py-1 bg-blue-100 text-blue-700 rounded-full text-xs font-semibold">
                                                    <i class="fas fa-box mr-1"></i><?php echo $urun_sayilari[$kat['id']]; ?>
                                                </span>
                                                </div>
                                                <?php if (!empty($kat['aciklama'])): ?>
                                                    <p class="text-gray-600 text-sm mb-2">
                                                        <?php echo htmlspecialchars($kat['aciklama']); ?>
                                                    </p>
                                                <?php endif; ?>
                                                <div class="text-xs text-gray-500">
                                                    <i class="fas fa-calendar-alt mr-1"></i>
                                                    <?php echo date('d.m.Y', strtotime($kat['olusturma_tarihi'])); ?>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-2 ml-4 opacity-0 group-hover:opacity-100 transition-opacity">
                                            <button 
                                                onclick="event.stopPropagation(); editKategori(<?php echo $kat['id']; ?>, '<?php echo htmlspecialchars($kat['ad'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($kat['aciklama'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($kat['resim'] ?? '', ENT_QUOTES); ?>')"
                                                class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors"
                                                title="Düzenle"
                                            >
                                                <i class="fas fa-edit w-4 h-4"></i>
                                            </button>
                                            <form method="POST" onsubmit="return confirm('Bu kategoriyi silmek istediğinize emin misiniz?');" style="display:inline;">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?php echo $kat['id']; ?>">
                                                <button 
                                                    type="submit" 
                                                    onclick="event.stopPropagation();"
                                                    class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors"
                                                    title="Sil"
                                                >
                                                    <i class="fas fa-trash-alt w-4 h-4"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Modal: Kategori Ekle/Düzenle -->
        <div id="kategoriModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-xl shadow-2xl max-w-md w-full">
                <!-- Ekleme Formu -->
                <div id="addForm">
                    <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                        <h3 class="text-xl font-bold text-gray-900 flex items-center gap-2">
                            <i class="fas fa-plus-circle text-blue-600"></i>
                            Yeni Kategori Ekle
                        </h3>
                        <button onclick="document.getElementById('kategoriModal').classList.add('hidden')" class="text-gray-500 hover:text-gray-700">
                            <i class="fas fa-times w-5 h-5"></i>
                        </button>
                    </div>
                    <form method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                        <input type="hidden" name="action" value="add">
                        
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                Kategori Adı *
                            </label>
                            <input 
                                type="text" 
                                name="ad" 
                                required
                                class="w-full px-4 py-2.5 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all"
                                placeholder="Örn: Fındık"
                            >
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                Açıklama
                            </label>
                            <textarea 
                                name="aciklama" 
                                rows="3"
                                class="w-full px-4 py-2.5 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all"
                                placeholder="Kategori açıklaması..."
                            ></textarea>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                Kategori Resmi
                            </label>
                            <div class="relative">
                                <input 
                                    type="file" 
                                    name="resim" 
                                    accept="image/*"
                                    class="w-full px-4 py-2.5 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100"
                                >
                                <p class="text-xs text-gray-500 mt-1">JPG, JPEG, PNG, GIF veya WEBP formatında resim yükleyebilirsiniz.</p>
                            </div>
                        </div>

                        <div class="flex gap-3 pt-4">
                            <button 
                                type="submit" 
                                class="flex-1 bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white py-2.5 rounded-lg font-semibold shadow-lg shadow-blue-500/30 hover:shadow-xl hover:shadow-blue-500/50 transition-all duration-200 flex items-center justify-center gap-2"
                            >
                                <i class="fas fa-plus w-4 h-4"></i>
                                Ekle
                            </button>
                            <button 
                                type="button"
                                onclick="document.getElementById('kategoriModal').classList.add('hidden')"
                                class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-900 py-2.5 rounded-lg font-semibold transition-all duration-200"
                            >
                                İptal
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Düzenleme Formu -->
                <div id="editForm" style="display:none;">
                    <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                        <h3 class="text-xl font-bold text-gray-900 flex items-center gap-2">
                            <i class="fas fa-edit text-blue-600"></i>
                            Kategoriyi Düzenle
                        </h3>
                        <button onclick="document.getElementById('kategoriModal').classList.add('hidden')" class="text-gray-500 hover:text-gray-700">
                            <i class="fas fa-times w-5 h-5"></i>
                        </button>
                    </div>
                    <form method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" id="editId">
                        
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                Kategori Adı *
                            </label>
                            <input 
                                type="text" 
                                name="ad" 
                                id="editAd"
                                required
                                class="w-full px-4 py-2.5 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all"
                                placeholder="Örn: Fındık"
                            >
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                Açıklama
                            </label>
                            <textarea 
                                name="aciklama" 
                                id="editAciklama"
                                rows="3"
                                class="w-full px-4 py-2.5 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all"
                                placeholder="Kategori açıklaması..."
                            ></textarea>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                Kategori Resmi
                            </label>
                            <div class="space-y-3">
                                <!-- Mevcut resim gösterimi -->
                                <div id="currentImagePreview" class="hidden">
                                    <p class="text-xs text-gray-600 mb-2">Mevcut resim:</p>
                                    <img id="currentImage" src="" alt="" class="w-20 h-20 object-cover rounded-lg border border-gray-200">
                                </div>

                                <div id="removeImageRow" class="hidden">
                                    <label class="inline-flex items-center gap-2 text-xs text-gray-700">
                                        <input type="checkbox" name="remove_resim" id="removeResim" value="1" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                        Resmi kaldır
                                    </label>
                                </div>
                                
                                <!-- Yeni resim yükleme -->
                                <div class="relative">
                                    <input 
                                        type="file" 
                                        name="resim" 
                                        accept="image/*"
                                        class="w-full px-4 py-2.5 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100"
                                    >
                                    <p class="text-xs text-gray-500 mt-1">Yeni resim seçerseniz mevcut resim değiştirilecek. JPG, JPEG, PNG, GIF veya WEBP formatında.</p>
                                </div>
                            </div>
                        </div>

                        <div class="flex gap-3 pt-4">
                            <button 
                                type="submit" 
                                class="flex-1 bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white py-2.5 rounded-lg font-semibold shadow-lg shadow-blue-500/30 hover:shadow-xl hover:shadow-blue-500/50 transition-all duration-200 flex items-center justify-center gap-2"
                            >
                                <i class="fas fa-save w-4 h-4"></i>
                                Kaydet
                            </button>
                            <button 
                                type="button"
                                onclick="document.getElementById('kategoriModal').classList.add('hidden')"
                                class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-900 py-2.5 rounded-lg font-semibold transition-all duration-200"
                            >
                                İptal
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <script>
            function editKategori(id, ad, aciklama, resim = '') {
                document.getElementById('editId').value = id;
                document.getElementById('editAd').value = ad;
                document.getElementById('editAciklama').value = aciklama;
                
                // Mevcut resim gösterimi
                const currentImagePreview = document.getElementById('currentImagePreview');
                const currentImage = document.getElementById('currentImage');
                const removeRow = document.getElementById('removeImageRow');
                const removeCb = document.getElementById('removeResim');
                if (removeCb) removeCb.checked = false;
                
                if (resim && resim.trim() !== '') {
                    currentImage.src = resim;
                    currentImage.alt = ad;
                    currentImagePreview.classList.remove('hidden');
                    if (removeRow) removeRow.classList.remove('hidden');
                } else {
                    currentImagePreview.classList.add('hidden');
                    if (removeRow) removeRow.classList.add('hidden');
                }
                
                document.getElementById('addForm').style.display = 'none';
                document.getElementById('editForm').style.display = 'block';
                document.getElementById('kategoriModal').classList.remove('hidden');
            }
        </script>
    </main>
</body>
</html>
