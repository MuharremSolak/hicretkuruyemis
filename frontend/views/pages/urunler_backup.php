<?php
/**
 * Ürünler Sayfası
 */

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

$user = $_SESSION['user'] ?? [];

// Veritabanı bağlantısı
require_once __DIR__ . '/../../../config/database.php';

// Kategorileri getir
$kategoriler = [];
try {
    $stmt = $pdo->query("SELECT * FROM kategoriler WHERE aktif = 1 ORDER BY ad ASC");
    $kategoriler = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Kategoriler yüklenemedi: " . $e->getMessage();
}

// Seçili kategori
$kategori_id = isset($_GET['kategori']) ? intval($_GET['kategori']) : 0;

// Ürünleri getir
$urunler = [];
try {
    if ($kategori_id > 0) {
        $stmt = $pdo->prepare("SELECT * FROM urunler WHERE aktif = 1 AND kategori_id = ? ORDER BY ad ASC");
        $stmt->execute([$kategori_id]);
    } else {
        $stmt = $pdo->query("SELECT * FROM urunler WHERE aktif = 1 ORDER BY ad ASC");
    }
    $urunler = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Ürünler yüklenemedi: " . $e->getMessage();
}

// Yeni ürün ekleme
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $ad = trim($_POST['ad'] ?? '');
        $aciklama = trim($_POST['aciklama'] ?? '');
        $kategori_id_form = intval($_POST['kategori_id'] ?? 0);
        $fiyat = floatval($_POST['fiyat'] ?? 0);
        $stok = intval($_POST['stok'] ?? 0);
        
        if (!empty($ad) && $kategori_id_form > 0 && $fiyat > 0) {
            try {
                $stmt = $pdo->prepare("INSERT INTO urunler (ad, aciklama, kategori_id, fiyat, stok) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$ad, $aciklama, $kategori_id_form, $fiyat, $stok]);
                $success = "Ürün başarıyla eklendi!";
                header("Refresh:2");
            } catch (PDOException $e) {
                $error = "Ürün eklenirken hata: " . $e->getMessage();
            }
        } else {
            $error = "Lütfen tüm zorunlu alanları doldurunuz!";
        }
    } elseif ($_POST['action'] === 'delete') {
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
        main { margin-left: 20rem; /* w-80 = 20rem */ }
    </style>
</head>
<body class="bg-gray-50">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <main class="min-h-screen">
        <header class="bg-white border-b border-gray-200 sticky top-0 z-40">
            <div class="px-8 py-5 flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Ürünler</h1>
                    <p class="text-gray-600 text-sm mt-1">Ürünleri yönetin</p>
                </div>
                <div class="flex items-center gap-3">
                    <!-- Yeni Ürün Butonu -->
                    <button 
                        onclick="document.getElementById('urunModal').classList.remove('hidden'); document.getElementById('editForm').style.display='none'; document.getElementById('addForm').style.display='block';"
                        class="bg-gradient-to-r from-green-600 to-green-700 hover:from-green-700 hover:to-green-800 text-white px-4 py-2 rounded-lg font-semibold text-sm shadow-lg shadow-green-500/30 hover:shadow-xl hover:shadow-green-500/50 transition-all duration-200 flex items-center gap-2"
                    >
                        <i class="fas fa-plus w-4 h-4"></i>
                        Yeni Ürün
                    </button>
                </div>
            </div>
        </header>
        <div class="p-8">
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

            <!-- Kategori Filtreleri -->
            <div class="mb-8 flex flex-wrap gap-3">
                <a href="urunler" class="px-4 py-2 rounded-lg font-semibold text-sm transition-all <?php echo $kategori_id === 0 ? 'bg-green-600 text-white shadow-lg shadow-green-500/30' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?>">
                    <i class="fas fa-th-large mr-2"></i>Tüm Ürünler
                </a>
                <?php foreach ($kategoriler as $kat): ?>
                    <a href="urunler?kategori=<?php echo $kat['id']; ?>" class="px-4 py-2 rounded-lg font-semibold text-sm transition-all <?php echo $kategori_id === $kat['id'] ? 'bg-green-600 text-white shadow-lg shadow-green-500/30' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?>">
                        <?php echo htmlspecialchars($kat['ad']); ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <!-- Ürünler Listesi -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <?php if (empty($urunler)): ?>
                    <div class="p-8 text-center">
                        <i class="fas fa-inbox text-gray-300 text-4xl mb-3 block"></i>
                        <p class="text-gray-500 font-medium">Henüz ürün eklenmemiş</p>
                    </div>
                <?php else: ?>
                    <div class="divide-y divide-gray-100">
                        <?php foreach ($urunler as $urun): 
                            $kategori_adi = '';
                            foreach ($kategoriler as $kat) {
                                if ($kat['id'] == $urun['kategori_id']) {
                                    $kategori_adi = $kat['ad'];
                                    break;
                                }
                            }
                        ?>
                            <div class="p-6 hover:bg-gray-50 transition-colors group">
                                <div class="flex items-start justify-between">
                                    <div class="flex-1">
                                        <h4 class="text-lg font-bold text-gray-900 group-hover:text-green-600 transition-colors">
                                            <?php echo htmlspecialchars($urun['ad']); ?>
                                        </h4>
                                        <div class="mt-2 flex items-center gap-3 flex-wrap">
                                            <span class="inline-block px-3 py-1 bg-blue-100 text-blue-700 rounded-full text-xs font-semibold">
                                                <?php echo htmlspecialchars($kategori_adi); ?>
                                            </span>
                                            <span class="inline-block px-3 py-1 bg-green-100 text-green-700 rounded-full text-xs font-semibold">
                                                ₺<?php echo number_format($urun['fiyat'], 2, ',', '.'); ?>
                                            </span>
                                        </div>
                                        <?php if (!empty($urun['aciklama'])): ?>
                                            <p class="text-gray-600 text-sm mt-2">
                                                <?php echo htmlspecialchars($urun['aciklama']); ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                    <form method="POST" class="ml-4" onsubmit="return confirm('Bu ürünü silmek istediğinize emin misiniz?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $urun['id']; ?>">
                                        <button 
                                            type="submit" 
                                            class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors opacity-0 group-hover:opacity-100"
                                            title="Sil"
                                        >
                                            <i class="fas fa-trash-alt w-4 h-4"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Modal: Yeni Ürün -->
        <div id="urunModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-xl shadow-2xl max-w-md w-full max-h-[90vh] overflow-y-auto">
                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between sticky top-0 bg-white">
                    <h3 class="text-xl font-bold text-gray-900 flex items-center gap-2">
                        <i class="fas fa-plus-circle text-green-600"></i>
                        Yeni Ürün Ekle
                    </h3>
                    <button onclick="document.getElementById('urunModal').classList.add('hidden')" class="text-gray-500 hover:text-gray-700">
                        <i class="fas fa-times w-5 h-5"></i>
                    </button>
                </div>
                <form method="POST" class="p-6 space-y-4">
                    <input type="hidden" name="action" value="add">
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            Ürün Adı *
                        </label>
                        <input 
                            type="text" 
                            name="ad" 
                            required
                            class="w-full px-4 py-2.5 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-green-500 focus:ring-4 focus:ring-green-500/10 transition-all"
                            placeholder="Örn: Kundura Fındık"
                        >
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            Kategori *
                        </label>
                        <select 
                            name="kategori_id" 
                            required
                            class="w-full px-4 py-2.5 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-green-500 focus:ring-4 focus:ring-green-500/10 transition-all"
                        >
                            <option value="">Kategori Seçiniz</option>
                            <?php foreach ($kategoriler as $kat): ?>
                                <option value="<?php echo $kat['id']; ?>">
                                    <?php echo htmlspecialchars($kat['ad']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            Fiyat (₺) *
                        </label>
                        <input 
                            type="number" 
                            name="fiyat" 
                            step="0.01"
                            required
                            class="w-full px-4 py-2.5 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-green-500 focus:ring-4 focus:ring-green-500/10 transition-all"
                            placeholder="0.00"
                        >
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            Stok (Adet)
                        </label>
                        <input 
                            type="number" 
                            name="stok" 
                            min="0"
                            class="w-full px-4 py-2.5 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-green-500 focus:ring-4 focus:ring-green-500/10 transition-all"
                            placeholder="0"
                        >
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            Açıklama
                        </label>
                        <textarea 
                            name="aciklama" 
                            rows="3"
                            class="w-full px-4 py-2.5 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-green-500 focus:ring-4 focus:ring-green-500/10 transition-all"
                            placeholder="Ürün açıklaması..."
                        ></textarea>
                    </div>

                    <div class="flex gap-3 pt-4">
                        <button 
                            type="submit" 
                            class="flex-1 bg-gradient-to-r from-green-600 to-green-700 hover:from-green-700 hover:to-green-800 text-white py-2.5 rounded-lg font-semibold shadow-lg shadow-green-500/30 hover:shadow-xl hover:shadow-green-500/50 transition-all duration-200 flex items-center justify-center gap-2"
                        >
                            <i class="fas fa-plus w-4 h-4"></i>
                            Ekle
                        </button>
                        <button 
                            type="button"
                            onclick="document.getElementById('urunModal').classList.add('hidden')"
                            class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-900 py-2.5 rounded-lg font-semibold transition-all duration-200"
                        >
                            İptal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</body>
</html>
