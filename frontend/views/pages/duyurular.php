<?php
/**
 * Duyurular Sayfası
 */

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

// Kullanıcı rolünü kontrol et
$user_role = $_SESSION['user_role'] ?? 'kullanici';
$is_admin = ($user_role === 'admin');
$readonly_mode = !$is_admin; // Kullanıcılar sadece görüntüleme yapabilir

$user = $_SESSION['user'] ?? [];

// Veritabanı bağlantısı
require_once __DIR__ . '/../../../config/database.php';

// Duyuruları getir
$duyurular = [];
try {
    $stmt = $pdo->query("SELECT d.*, k.ad, k.soyad FROM duyurular d JOIN kullanicilar k ON d.yayinlayan_id = k.id WHERE d.aktif = 1 ORDER BY d.olusturma_tarihi DESC");
    $duyurular = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Duyurular yüklenemedi: " . $e->getMessage();
}

// Yeni duyuru ekleme - Sadece admin kullanıcılar için
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $is_admin) {
    if ($_POST['action'] === 'add') {
        $baslik = trim($_POST['baslik'] ?? '');
        $icerik = trim($_POST['icerik'] ?? '');
        
        if (!empty($baslik) && !empty($icerik)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO duyurular (baslik, icerik, yayinlayan_id) VALUES (?, ?, ?)");
                $stmt->execute([$baslik, $icerik, $_SESSION['user_id']]);
                $success = "Duyuru başarıyla eklendi!";
                header("Refresh:2");
            } catch (PDOException $e) {
                $error = "Duyuru eklenirken hata: " . $e->getMessage();
            }
        } else {
            $error = "Lütfen tüm alanları doldurunuz!";
        }
    } elseif ($_POST['action'] === 'edit') {
        $id = intval($_POST['id'] ?? 0);
        $baslik = trim($_POST['baslik'] ?? '');
        $icerik = trim($_POST['icerik'] ?? '');
        
        if ($id > 0 && !empty($baslik) && !empty($icerik)) {
            try {
                $stmt = $pdo->prepare("UPDATE duyurular SET baslik = ?, icerik = ? WHERE id = ?");
                $stmt->execute([$baslik, $icerik, $id]);
                $success = "Duyuru başarıyla güncellendi!";
                header("Refresh:2");
            } catch (PDOException $e) {
                $error = "Duyuru güncellenirken hata: " . $e->getMessage();
            }
        } else {
            $error = "Lütfen tüm alanları doldurunuz!";
        }
    } elseif ($_POST['action'] === 'delete') {
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            try {
                $stmt = $pdo->prepare("UPDATE duyurular SET aktif = 0 WHERE id = ?");
                $stmt->execute([$id]);
                $success = "Duyuru başarıyla silindi!";
                header("Refresh:2");
            } catch (PDOException $e) {
                $error = "Duyuru silinirken hata: " . $e->getMessage();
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
    <title>Duyurular - Hicret Kuruyemiş</title>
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
        
        /* Mobil uyumluluk */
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
            header .py-6 {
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
    </style>
</head>
<body class="bg-gray-50">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <main class="min-h-screen">
        <header class="bg-gradient-to-r from-white to-orange-50 border-b border-gray-200 sticky top-0 z-40 shadow-sm">
            <div class="px-4 sm:px-6 lg:px-12 py-4 sm:py-6">
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-gradient-to-br from-orange-500 to-red-600 rounded-xl flex items-center justify-center shadow-lg shadow-orange-500/30">
                            <i class="fas fa-bullhorn text-white"></i>
                        </div>
                        <div>
                            <h1 class="text-xl sm:text-2xl font-bold text-gray-900">Duyurular</h1>
                            <p class="text-gray-500 text-xs">
                                <?php if ($readonly_mode): ?>
                                    Sadece görüntüleme modu
                                <?php else: ?>
                                    Duyuruları yönetin ve paylaşın
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                    <?php if (!$readonly_mode): ?>
                        <button
                            onclick="document.getElementById('duyuruModal').classList.remove('hidden')"
                            class="bg-gradient-to-r from-orange-600 to-red-600 hover:from-orange-700 hover:to-red-700 text-white px-5 py-2.5 rounded-xl font-semibold text-sm shadow-lg shadow-orange-500/30 hover:shadow-xl hover:shadow-orange-500/40 transition-all duration-200 flex items-center gap-2"
                        >
                            <i class="fas fa-plus"></i>
                            Yeni Duyuru Ekle
                        </button>
                    <?php else: ?>
                        <div class="bg-gradient-to-r from-green-50 to-emerald-50 border border-green-200 px-4 py-2 rounded-xl flex items-center gap-2 shadow-sm">
                            <i class="fas fa-eye text-green-600"></i>
                            <span class="text-sm font-medium text-green-800">Sadece Görüntüleme</span>
                        </div>
                    <?php endif; ?>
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

            <!-- Duyurular Listesi -->
            <div class="space-y-5">
                <?php if (empty($duyurular)): ?>
                    <div class="bg-gradient-to-br from-white to-orange-50 rounded-2xl shadow-lg p-16 text-center border border-gray-200">
                        <div class="w-24 h-24 bg-gradient-to-br from-orange-100 to-red-100 rounded-full flex items-center justify-center mx-auto mb-6">
                            <i class="fas fa-bullhorn text-orange-500 text-4xl"></i>
                        </div>
                        <h3 class="text-2xl font-bold text-gray-800 mb-2">Henüz duyuru yok</h3>
                        <p class="text-gray-500 mb-8 max-w-md mx-auto">İlk duyurunuzu ekleyerek kullanıcılarınızı bilgilendirin</p>
                        <?php if (!$readonly_mode): ?>
                        <button onclick="document.getElementById('duyuruModal').classList.remove('hidden')" class="bg-gradient-to-r from-orange-600 to-red-600 hover:from-orange-700 hover:to-red-700 text-white px-8 py-3 rounded-xl font-semibold transition-all shadow-lg shadow-orange-500/30 hover:shadow-xl hover:shadow-orange-500/40">
                            <i class="fas fa-plus mr-2"></i>İlk Duyuruyu Ekle
                        </button>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <?php foreach ($duyurular as $duyuru): ?>
                        <div class="bg-white rounded-2xl shadow-lg border border-gray-200 overflow-hidden hover:shadow-xl transition-all duration-300 group hover:border-orange-300">
                            <div class="p-6">
                                <div class="flex items-start justify-between mb-4">
                                    <div class="flex-1">
                                        <div class="flex items-center gap-2 mb-3">
                                            <div class="w-8 h-8 bg-gradient-to-br from-orange-500 to-red-600 rounded-lg flex items-center justify-center shadow-md">
                                                <i class="fas fa-bullhorn text-white text-sm"></i>
                                            </div>
                                            <h3 class="text-xl font-bold text-gray-900 group-hover:text-orange-600 transition-colors">
                                                <?php echo htmlspecialchars($duyuru['baslik']); ?>
                                            </h3>
                                        </div>
                                        <div class="flex items-center gap-4 text-sm">
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-gradient-to-r from-orange-100 to-red-100 text-orange-700 rounded-lg font-medium border border-orange-200">
                                                <i class="fas fa-user text-xs"></i>
                                                <?php echo htmlspecialchars($duyuru['ad'] . ' ' . $duyuru['soyad']); ?>
                                            </span>
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-gray-100 text-gray-600 rounded-lg font-medium">
                                                <i class="fas fa-calendar-alt text-xs"></i>
                                                <?php echo date('d.m.Y H:i', strtotime($duyuru['olusturma_tarihi'])); ?>
                                            </span>
                                        </div>
                                    </div>
                                    <?php if (!$readonly_mode): ?>
                                        <div class="ml-4 flex items-center gap-2 opacity-0 group-hover:opacity-100 transition-all">
                                            <button
                                                onclick="editDuyuru(<?php echo htmlspecialchars(json_encode($duyuru)); ?>)"
                                                class="p-2.5 text-blue-600 hover:bg-blue-100 rounded-xl transition-all hover:shadow-md"
                                                title="Düzenle"
                                            >
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <form method="POST" class="inline" onsubmit="return confirm('Bu duyuruyu silmek istediğinize emin misiniz?');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?php echo $duyuru['id']; ?>">
                                                <button
                                                    type="submit"
                                                    class="p-2.5 text-red-600 hover:bg-red-100 rounded-xl transition-all hover:shadow-md"
                                                    title="Sil"
                                                >
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="mt-5 p-4 bg-gradient-to-br from-gray-50 to-slate-50 rounded-xl border border-gray-200">
                                    <p class="text-gray-700 leading-relaxed">
                                        <?php echo nl2br(htmlspecialchars($duyuru['icerik'])); ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Modal: Yeni Duyuru -->
        <div id="duyuruModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-xl shadow-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between sticky top-0 bg-white">
                    <h3 class="text-xl font-bold text-gray-900 flex items-center gap-2">
                        <i class="fas fa-bullhorn text-orange-600"></i>
                        Yeni Duyuru Ekle
                    </h3>
                    <button onclick="document.getElementById('duyuruModal').classList.add('hidden')" class="text-gray-500 hover:text-gray-700">
                        <i class="fas fa-times w-5 h-5"></i>
                    </button>
                </div>
                <form method="POST" class="p-6 space-y-4">
                    <input type="hidden" name="action" value="add">
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            Başlık *
                        </label>
                        <input 
                            type="text" 
                            name="baslik" 
                            required
                            class="w-full px-4 py-2.5 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-orange-500 focus:ring-4 focus:ring-orange-500/10 transition-all"
                            placeholder="Duyuru başlığı..."
                        >
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            İçerik *
                        </label>
                        <textarea 
                            name="icerik" 
                            rows="6"
                            required
                            class="w-full px-4 py-2.5 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-orange-500 focus:ring-4 focus:ring-orange-500/10 transition-all"
                            placeholder="Duyuru içeriğini yazınız..."
                        ></textarea>
                    </div>

                    <div class="flex gap-3 pt-4">
                        <button 
                            type="submit" 
                            class="flex-1 bg-gradient-to-r from-orange-600 to-orange-700 hover:from-orange-700 hover:to-orange-800 text-white py-2.5 rounded-lg font-semibold shadow-lg shadow-orange-500/30 hover:shadow-xl hover:shadow-orange-500/50 transition-all duration-200 flex items-center justify-center gap-2"
                        >
                            <i class="fas fa-paper-plane w-4 h-4"></i>
                            Yayınla
                        </button>
                        <button 
                            type="button"
                            onclick="document.getElementById('duyuruModal').classList.add('hidden')"
                            class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-900 py-2.5 rounded-lg font-semibold transition-all duration-200"
                        >
                            İptal
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Duyuru Düzenle -->
        <div id="editDuyuruModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-xl shadow-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between sticky top-0 bg-white">
                    <h3 class="text-xl font-bold text-gray-900 flex items-center gap-2">
                        <i class="fas fa-edit text-blue-600"></i>
                        Duyuru Düzenle
                    </h3>
                    <button onclick="document.getElementById('editDuyuruModal').classList.add('hidden')" class="text-gray-500 hover:text-gray-700">
                        <i class="fas fa-times w-5 h-5"></i>
                    </button>
                </div>
                <form method="POST" class="p-6 space-y-4">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" id="editDuyuruId" value="">
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            Başlık *
                        </label>
                        <input 
                            type="text" 
                            name="baslik" 
                            id="editDuyuruBaslik"
                            required
                            class="w-full px-4 py-2.5 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all"
                            placeholder="Duyuru başlığı..."
                        >
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            İçerik *
                        </label>
                        <textarea 
                            name="icerik" 
                            id="editDuyuruIcerik"
                            rows="6"
                            required
                            class="w-full px-4 py-2.5 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all"
                            placeholder="Duyuru içeriğini yazınız..."
                        ></textarea>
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
                            onclick="document.getElementById('editDuyuruModal').classList.add('hidden')"
                            class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-900 py-2.5 rounded-lg font-semibold transition-all duration-200"
                        >
                            İptal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script>
        function editDuyuru(duyuru) {
            document.getElementById('editDuyuruId').value = duyuru.id;
            document.getElementById('editDuyuruBaslik').value = duyuru.baslik;
            document.getElementById('editDuyuruIcerik').value = duyuru.icerik;
            document.getElementById('editDuyuruModal').classList.remove('hidden');
        }
    </script>
</body>
</html>
