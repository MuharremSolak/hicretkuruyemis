<?php
/**
 * Kullanıcı Grupları Yönetim Sayfası
 */

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

// Sadece admin erişebilir
$user_role = $_SESSION['user_role'] ?? 'kullanici';
if ($user_role !== 'admin') {
    header('Location: index.php?page=dashboard');
    exit;
}

require_once __DIR__ . '/../../../config/database.php';

$success = '';
$error = '';

// Yeni grup ekleme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_group') {
        $ad = trim($_POST['ad'] ?? '');
        $aciklama = trim($_POST['aciklama'] ?? '');
        $fiyat_artisi = floatval($_POST['fiyat_artisi'] ?? 0);
        
        if (empty($ad)) {
            $error = 'Grup adı boş olamaz!';
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO kullanici_gruplari (ad, aciklama, fiyat_artisi)
                    VALUES (?, ?, ?)
                ");
                $stmt->execute([$ad, $aciklama, $fiyat_artisi]);
                $success = 'Grup başarıyla eklendi!';
            } catch (PDOException $e) {
                $error = 'Grup eklenirken hata oluştu: ' . $e->getMessage();
            }
        }
    }
    
    // Grup güncelleme
    elseif ($_POST['action'] === 'update_group') {
        $id = intval($_POST['id'] ?? 0);
        $ad = trim($_POST['ad'] ?? '');
        $aciklama = trim($_POST['aciklama'] ?? '');
        $fiyat_artisi = floatval($_POST['fiyat_artisi'] ?? 0);
        
        if ($id <= 0) {
            $error = 'Geçersiz grup ID!';
        } elseif (empty($ad)) {
            $error = 'Grup adı boş olamaz!';
        } else {
            try {
                $stmt = $pdo->prepare("
                    UPDATE kullanici_gruplari 
                    SET ad = ?, aciklama = ?, fiyat_artisi = ?
                    WHERE id = ?
                ");
                $stmt->execute([$ad, $aciklama, $fiyat_artisi, $id]);
                $success = 'Grup başarıyla güncellendi!';
            } catch (PDOException $e) {
                $error = 'Grup güncellenirken hata oluştu: ' . $e->getMessage();
            }
        }
    }
    
    // Grup silme
    elseif ($_POST['action'] === 'delete_group') {
        $id = intval($_POST['id'] ?? 0);
        
        if ($id <= 0) {
            $error = 'Geçersiz grup ID!';
        } else {
            try {
                // Önce bu gruba ait kullanıcıları kontrol et
                $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM kullanicilar WHERE grup_id = ?");
                $stmt->execute([$id]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($result['count'] > 0) {
                    $error = 'Bu gruba ait kullanıcılar var. Önce kullanıcıları başka gruba atayın!';
                } else {
                    $stmt = $pdo->prepare("DELETE FROM kullanici_gruplari WHERE id = ?");
                    $stmt->execute([$id]);
                    $success = 'Grup başarıyla silindi!';
                }
            } catch (PDOException $e) {
                $error = 'Grup silinirken hata oluştu: ' . $e->getMessage();
            }
        }
    }
}

// Grupları getir
$gruplari = [];
try {
    $stmt = $pdo->query("SELECT * FROM kullanici_gruplari ORDER BY ad ASC");
    $gruplari = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = 'Gruplar yüklenirken hata oluştu: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kullanıcı Grupları - Hicret Kuruyemiş</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        body { font-family: 'Inter', sans-serif; }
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
            .p-8 {
                padding: 1rem;
            }
            h1 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Sidebar -->
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    
    <!-- Ana İçerik -->
    <main class="min-h-screen">
            <div class="p-4 sm:p-6 lg:p-8">
                <!-- Header -->
                <div class="mb-8">
                    <h1 class="text-3xl font-bold text-gray-900 flex items-center gap-3">
                        <i class="fas fa-users text-indigo-600"></i>
                        Kullanıcı Grupları
                    </h1>
                    <p class="text-gray-600 mt-2">Müşteri gruplarını ve fiyat artışlarını yönetin</p>
                </div>
                
                <!-- Başarı/Hata Mesajları -->
                <?php if ($success): ?>
                    <div class="mb-6 p-4 bg-green-50 border border-green-200 rounded-lg flex items-center gap-3">
                        <i class="fas fa-check-circle text-green-600"></i>
                        <p class="text-green-700"><?php echo htmlspecialchars($success); ?></p>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg flex items-center gap-3">
                        <i class="fas fa-exclamation-circle text-red-600"></i>
                        <p class="text-red-700"><?php echo htmlspecialchars($error); ?></p>
                    </div>
                <?php endif; ?>
                
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    <!-- Yeni Grup Formu -->
                    <div class="lg:col-span-1">
                        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 lg:sticky lg:top-8">
                            <h2 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                                <i class="fas fa-plus text-indigo-600"></i>
                                Yeni Grup
                            </h2>
                            
                            <form method="POST" class="space-y-4">
                                <input type="hidden" name="action" value="add_group">
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Grup Adı *</label>
                                    <input 
                                        type="text" 
                                        name="ad" 
                                        required
                                        placeholder="örn: Perakende, Toptan"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none"
                                    >
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Açıklama</label>
                                    <textarea 
                                        name="aciklama" 
                                        rows="3"
                                        placeholder="Grup hakkında açıklama..."
                                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none"
                                    ></textarea>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Fiyat Artışı (₺)</label>
                                    <input 
                                        type="number" 
                                        name="fiyat_artisi" 
                                        step="0.01"
                                        value="0"
                                        placeholder="0.00"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none"
                                    >
                                    <p class="text-xs text-gray-500 mt-1">Pozitif: fiyat artışı, Negatif: indirim</p>
                                </div>
                                
                                <button 
                                    type="submit"
                                    class="w-full px-4 py-2 bg-indigo-600 text-white rounded-lg font-medium hover:bg-indigo-700 transition-colors flex items-center justify-center gap-2"
                                >
                                    <i class="fas fa-plus"></i>
                                    Grup Ekle
                                </button>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Gruplar Listesi -->
                    <div class="lg:col-span-2">
                        <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
                            <div class="p-6 border-b border-gray-200">
                                <h2 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                                    <i class="fas fa-list text-indigo-600"></i>
                                    Mevcut Gruplar (<?php echo count($gruplari); ?>)
                                </h2>
                            </div>
                            
                            <?php if (empty($gruplari)): ?>
                                <div class="p-12 text-center">
                                    <i class="fas fa-inbox text-gray-300 text-4xl mb-3"></i>
                                    <p class="text-gray-500">Henüz grup oluşturulmamış</p>
                                </div>
                            <?php else: ?>
                                <div class="divide-y divide-gray-200">
                                    <?php foreach ($gruplari as $grup): ?>
                                        <div class="p-6 hover:bg-gray-50 transition-colors">
                                            <div class="flex items-start justify-between mb-3">
                                                <div class="flex-1">
                                                    <h3 class="font-bold text-gray-900 text-lg"><?php echo htmlspecialchars($grup['ad']); ?></h3>
                                                    <?php if ($grup['aciklama']): ?>
                                                        <p class="text-sm text-gray-600 mt-1"><?php echo htmlspecialchars($grup['aciklama']); ?></p>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="text-right">
                                                    <div class="text-2xl font-bold text-indigo-600">
                                                        <?php 
                                                            if ($grup['fiyat_artisi'] > 0) {
                                                                echo '+' . number_format($grup['fiyat_artisi'], 2, ',', '.') . ' ₺';
                                                            } elseif ($grup['fiyat_artisi'] < 0) {
                                                                echo number_format($grup['fiyat_artisi'], 2, ',', '.') . ' ₺';
                                                            } else {
                                                                echo 'Yok';
                                                            }
                                                        ?>
                                                    </div>
                                                    <p class="text-xs text-gray-500 mt-1">Fiyat Artışı</p>
                                                </div>
                                            </div>
                                            
                                            <!-- Kullanıcı Sayısı -->
                                            <?php
                                                try {
                                                    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM kullanicilar WHERE grup_id = ?");
                                                    $stmt->execute([$grup['id']]);
                                                    $user_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
                                                } catch (PDOException $e) {
                                                    $user_count = 0;
                                                }
                                            ?>
                                            <div class="flex items-center gap-2 text-sm text-gray-600 mb-4">
                                                <i class="fas fa-users"></i>
                                                <span><?php echo $user_count; ?> kullanıcı</span>
                                            </div>
                                            
                                            <!-- İşlemler -->
                                            <div class="flex gap-2">
                                                <button 
                                                    onclick="editGroup(<?php echo $grup['id']; ?>, '<?php echo htmlspecialchars(json_encode($grup), ENT_QUOTES); ?>')"
                                                    class="flex-1 px-3 py-2 bg-blue-50 text-blue-600 rounded-lg font-medium hover:bg-blue-100 transition-colors flex items-center justify-center gap-2 text-sm"
                                                >
                                                    <i class="fas fa-edit"></i>
                                                    Düzenle
                                                </button>
                                                <form method="POST" class="flex-1" onsubmit="return confirm('Bu grubu silmek istediğinize emin misiniz?');">
                                                    <input type="hidden" name="action" value="delete_group">
                                                    <input type="hidden" name="id" value="<?php echo $grup['id']; ?>">
                                                    <button 
                                                        type="submit"
                                                        class="w-full px-3 py-2 bg-red-50 text-red-600 rounded-lg font-medium hover:bg-red-100 transition-colors flex items-center justify-center gap-2 text-sm"
                                                    >
                                                        <i class="fas fa-trash"></i>
                                                        Sil
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
    </main>
    
    <!-- Düzenleme Modalı -->
    <div id="editModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white rounded-lg p-6 w-11/12 max-w-md">
            <h2 class="text-lg font-bold text-gray-900 mb-4">Grubu Düzenle</h2>
            
            <form method="POST" id="editForm">
                <input type="hidden" name="action" value="update_group">
                <input type="hidden" name="id" id="editGroupId">
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Grup Adı</label>
                    <input 
                        type="text" 
                        name="ad" 
                        id="editGroupName"
                        required
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none"
                    >
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Açıklama</label>
                    <textarea 
                        name="aciklama" 
                        id="editGroupDescription"
                        rows="3"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none"
                    ></textarea>
                </div>
                
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Fiyat Artışı (₺)</label>
                    <input 
                        type="number" 
                        name="fiyat_artisi" 
                        id="editGroupMarkup"
                        step="0.01"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none"
                    >
                </div>
                
                <div class="flex gap-3">
                    <button 
                        type="button"
                        onclick="closeEditModal()"
                        class="flex-1 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg font-medium hover:bg-gray-200 transition-colors"
                    >
                        İptal
                    </button>
                    <button 
                        type="submit"
                        class="flex-1 px-4 py-2 bg-indigo-600 text-white rounded-lg font-medium hover:bg-indigo-700 transition-colors"
                    >
                        Kaydet
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function editGroup(id, groupJson) {
            const group = JSON.parse(groupJson);
            document.getElementById('editGroupId').value = group.id;
            document.getElementById('editGroupName').value = group.ad;
            document.getElementById('editGroupDescription').value = group.aciklama || '';
            document.getElementById('editGroupMarkup').value = group.fiyat_artisi;
            document.getElementById('editModal').classList.remove('hidden');
        }
        
        function closeEditModal() {
            document.getElementById('editModal').classList.add('hidden');
        }
    </script>
</body>
</html>
