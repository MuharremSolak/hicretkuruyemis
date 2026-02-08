<?php
/**
 * Kullanıcılar Sayfası
 */

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

$user = $_SESSION['user'] ?? [];

// Veritabanı bağlantısı
require_once __DIR__ . '/../../../config/database.php';

// Grupları getir
$gruplari = [];
try {
    $stmt = $pdo->query("SELECT id, ad FROM kullanici_gruplari WHERE aktif = 1 ORDER BY ad ASC");
    $gruplari = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Gruplar yüklenemezse devam et
}

// Kullanıcıları getir
$kullanicilar = [];
$roleMeta = [
    'admin' => [
        'label' => 'Admin',
        'description' => 'Tam Yetki',
        'badge_class' => 'bg-gradient-to-r from-red-100 to-pink-100 text-red-700 border border-red-200',
        'icon' => 'fa-crown'
    ],
    'fiyat_editoru' => [
        'label' => 'Fiyat Düzenleyici',
        'description' => 'Ürün fiyatı düzenleme',
        'badge_class' => 'bg-gradient-to-r from-amber-100 to-yellow-100 text-amber-700 border border-amber-200',
        'icon' => 'fa-tags'
    ],
    'kullanici' => [
        'label' => 'Kullanıcı',
        'description' => 'Sadece görüntüleme',
        'badge_class' => 'bg-gradient-to-r from-green-100 to-emerald-100 text-green-700 border border-green-200',
        'icon' => 'fa-eye'
    ]
];
try {
    $stmt = $pdo->query("SELECT k.id, k.ad, k.soyad, k.email, k.telefon, k.olusturma_tarihi, k.rol, k.aktif, k.grup_id, kg.ad as grup_ad FROM kullanicilar k LEFT JOIN kullanici_gruplari kg ON k.grup_id = kg.id WHERE k.aktif = 1 ORDER BY k.ad ASC");
    $kullanicilar = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Kullanıcılar yüklenemedi: " . $e->getMessage();
}

// İşlemler
$success = '';
$isAdmin = (($_SESSION['user_role'] ?? '') === 'admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!$isAdmin) {
        $error = "Bu işlem için yetkiniz yok!";
    } elseif ($_POST['action'] === 'add') {
        $ad = trim($_POST['ad'] ?? '');
        $soyad = trim($_POST['soyad'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $telefon = trim($_POST['telefon'] ?? '');
        $sifre = trim($_POST['sifre'] ?? '');
        $rol = trim($_POST['rol'] ?? 'kullanici');
        $grup_id = intval($_POST['grup_id'] ?? 0) ?: null;
        
        if (!empty($ad) && !empty($soyad) && !empty($email) && !empty($sifre)) {
            try {
                $check = $pdo->prepare("SELECT id FROM kullanicilar WHERE email = ?");
                $check->execute([$email]);
                if ($check->rowCount() > 0) {
                    $error = "Bu email adresi zaten kullanılıyor!";
                } else {
                    $sifre_hash = password_hash($sifre, PASSWORD_BCRYPT);
                    $stmt = $pdo->prepare("INSERT INTO kullanicilar (ad, soyad, email, telefon, sifre, rol, grup_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$ad, $soyad, $email, $telefon, $sifre_hash, $rol, $grup_id]);
                    $success = "Kullanıcı başarıyla eklendi!";
                    header("Refresh:2");
                }
            } catch (PDOException $e) {
                $error = "Kullanıcı eklenirken hata: " . $e->getMessage();
            }
        } else {
            $error = "Lütfen tüm zorunlu alanları doldurunuz!";
        }
    } elseif ($_POST['action'] === 'delete') {
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0 && $id !== $_SESSION['user_id']) {
            try {
                $stmt = $pdo->prepare("UPDATE kullanicilar SET aktif = 0 WHERE id = ?");
                $stmt->execute([$id]);
                $success = "Kullanıcı başarıyla silindi!";
                header("Refresh:2");
            } catch (PDOException $e) {
                $error = "Kullanıcı silinirken hata: " . $e->getMessage();
            }
        } elseif ($id === $_SESSION['user_id']) {
            $error = "Kendi hesabınızı silemezsiniz!";
        }
    } elseif ($_POST['action'] === 'update') {
        $id = intval($_POST['id'] ?? 0);
        $ad = trim($_POST['ad'] ?? '');
        $soyad = trim($_POST['soyad'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $telefon = trim($_POST['telefon'] ?? '');
        $rol = trim($_POST['rol'] ?? 'kullanici');
        $grup_id = intval($_POST['grup_id'] ?? 0) ?: null;
        $yeni_sifre = trim($_POST['yeni_sifre'] ?? '');
        
        if ($id > 0 && !empty($ad) && !empty($soyad) && !empty($email)) {
            try {
                $check = $pdo->prepare("SELECT id FROM kullanicilar WHERE email = ? AND id <> ?");
                $check->execute([$email, $id]);
                if ($check->rowCount() > 0) {
                    $error = "Bu email adresi başka bir kullanıcı tarafından kullanılıyor!";
                } else {
                    if (!empty($yeni_sifre)) {
                        $sifre_hash = password_hash($yeni_sifre, PASSWORD_BCRYPT);
                        $stmt = $pdo->prepare("UPDATE kullanicilar SET ad = ?, soyad = ?, email = ?, telefon = ?, rol = ?, grup_id = ?, sifre = ? WHERE id = ?");
                        $stmt->execute([$ad, $soyad, $email, $telefon, $rol, $grup_id, $sifre_hash, $id]);
                    } else {
                        $stmt = $pdo->prepare("UPDATE kullanicilar SET ad = ?, soyad = ?, email = ?, telefon = ?, rol = ?, grup_id = ? WHERE id = ?");
                        $stmt->execute([$ad, $soyad, $email, $telefon, $rol, $grup_id, $id]);
                    }
                    $success = "Kullanıcı bilgileri güncellendi!";
                    header("Refresh:2");
                }
            } catch (PDOException $e) {
                $error = "Kullanıcı güncellenirken hata: " . $e->getMessage();
            }
        } else {
            $error = "Lütfen zorunlu alanları doldurunuz!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kullanıcılar - Hicret Kuruyemiş</title>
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
            table {
                font-size: 0.875rem;
            }
            table th, table td {
                padding: 0.5rem 0.25rem;
            }
        }
    </style>
</head>
<body class="bg-gray-50">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <main class="min-h-screen">
        <header class="bg-gradient-to-r from-white to-indigo-50 border-b border-gray-200 sticky top-0 z-40 shadow-sm">
            <div class="px-4 sm:px-6 lg:px-12 py-4 sm:py-6">
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-gradient-to-br from-indigo-500 to-purple-600 rounded-xl flex items-center justify-center shadow-lg shadow-indigo-500/30">
                            <i class="fas fa-users text-white"></i>
                        </div>
                        <div>
                            <h1 class="text-xl sm:text-2xl font-bold text-gray-900">Kullanıcılar</h1>
                            <p class="text-gray-500 text-xs">Kullanıcı hesaplarını yönetin</p>
                        </div>
                    </div>
                    <?php if (($_SESSION['user_role'] ?? '') === 'admin'): ?>
                    <button
                        onclick="document.getElementById('kullaniciModal').classList.remove('hidden')"
                        class="bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white px-5 py-2.5 rounded-xl font-semibold text-sm shadow-lg shadow-indigo-500/30 hover:shadow-xl hover:shadow-indigo-500/40 transition-all duration-200 flex items-center gap-2"
                    >
                        <i class="fas fa-plus"></i>
                        Yeni Kullanıcı Ekle
                    </button>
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

            <!-- Kullanıcılar Listesi - Tablo Görünümü -->
            <div class="bg-white rounded-2xl shadow-lg border border-gray-200 overflow-hidden">
                <?php if (empty($kullanicilar)): ?>
                    <div class="bg-gradient-to-br from-white to-indigo-50 rounded-2xl shadow-lg p-16 text-center border border-gray-200">
                        <div class="w-24 h-24 bg-gradient-to-br from-indigo-100 to-purple-100 rounded-full flex items-center justify-center mx-auto mb-6">
                            <i class="fas fa-users text-indigo-500 text-4xl"></i>
                        </div>
                        <h3 class="text-2xl font-bold text-gray-800 mb-2">Henüz kullanıcı yok</h3>
                        <p class="text-gray-500 mb-8 max-w-md mx-auto">İlk kullanıcıyı ekleyerek başlayın</p>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="bg-gradient-to-r from-indigo-50 to-purple-50 border-b border-gray-200">
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Ad Soyad</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Email</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Telefon</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Rol</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Grup</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">Tarih</th>
                                    <th class="px-6 py-4 text-center text-xs font-bold text-gray-700 uppercase tracking-wider">İşlemler</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <?php foreach ($kullanicilar as $kul): ?>
                                    <tr class="hover:bg-gradient-to-r hover:from-indigo-50 hover:to-purple-50 transition-all duration-200 group">
                                        <!-- Ad Soyad -->
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex items-center gap-3">
                                                <div class="w-10 h-10 bg-gradient-to-br from-indigo-500 to-purple-600 rounded-lg flex items-center justify-center text-white font-bold text-sm shadow-md">
                                                    <?php echo strtoupper(substr($kul['ad'], 0, 1) . substr($kul['soyad'], 0, 1)); ?>
                                                </div>
                                                <div>
                                                    <p class="font-semibold text-gray-900"><?php echo htmlspecialchars($kul['ad'] . ' ' . $kul['soyad']); ?></p>
                                                    <?php if ($kul['id'] === $_SESSION['user_id']): ?>
                                                        <span class="text-xs text-blue-600 font-medium">👤 Siz</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        
                                        <!-- Email -->
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <p class="text-sm text-gray-600 flex items-center gap-1.5">
                                                <i class="fas fa-envelope text-xs text-gray-400"></i>
                                                <?php echo htmlspecialchars($kul['email']); ?>
                                            </p>
                                        </td>
                                        
                                        <!-- Telefon -->
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <?php if (!empty($kul['telefon'])): ?>
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-blue-100 text-blue-700 rounded-lg text-xs font-medium border border-blue-200">
                                                    <i class="fas fa-phone text-xs"></i>
                                                    <?php echo htmlspecialchars($kul['telefon']); ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-xs text-gray-400">-</span>
                                            <?php endif; ?>
                                        </td>
                                        
                                        <!-- Rol -->
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <?php 
                                                $rolKey = $kul['rol'] ?? 'kullanici';
                                                $roleInfo = $roleMeta[$rolKey] ?? $roleMeta['kullanici'];
                                            ?>
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold <?php echo $roleInfo['badge_class']; ?>">
                                                <i class="fas <?php echo $roleInfo['icon']; ?> text-xs"></i>
                                                <?php echo htmlspecialchars($roleInfo['label']); ?>
                                            </span>
                                        </td>
                                        
                                        <!-- Grup -->
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <?php if (!empty($kul['grup_ad'])): ?>
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-indigo-100 text-indigo-700 rounded-lg text-xs font-semibold border border-indigo-200">
                                                    <i class="fas fa-layer-group text-xs"></i>
                                                    <?php echo htmlspecialchars($kul['grup_ad']); ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-xs text-gray-400">-</span>
                                            <?php endif; ?>
                                        </td>
                                        
                                        <!-- Tarih -->
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-gray-100 text-gray-600 rounded-lg text-xs font-medium">
                                                <i class="fas fa-calendar-alt text-xs"></i>
                                                <?php echo date('d.m.Y', strtotime($kul['olusturma_tarihi'])); ?>
                                            </span>
                                        </td>
                                        
                                        <!-- İşlemler -->
                                        <td class="px-6 py-4 whitespace-nowrap text-center">
                                            <?php if ($kul['id'] !== $_SESSION['user_id'] && (($_SESSION['user_role'] ?? '') === 'admin')): ?>
                                                <div class="flex items-center justify-center gap-2">
                                                    <button type="button"
                                                        class="p-2 text-indigo-600 hover:bg-indigo-100 rounded-lg transition-all hover:shadow-md editUserBtn"
                                                        data-id="<?php echo $kul['id']; ?>"
                                                        data-ad="<?php echo htmlspecialchars($kul['ad']); ?>"
                                                        data-soyad="<?php echo htmlspecialchars($kul['soyad']); ?>"
                                                        data-email="<?php echo htmlspecialchars($kul['email']); ?>"
                                                        data-telefon="<?php echo htmlspecialchars($kul['telefon'] ?? ''); ?>"
                                                        data-rol="<?php echo htmlspecialchars($kul['rol']); ?>"
                                                        data-grup-id="<?php echo intval($kul['grup_id'] ?? 0); ?>"
                                                        title="Düzenle">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <form method="POST" onsubmit="return confirm('Bu kullanıcıyı silmek istediğinize emin misiniz?');" style="display:inline;">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="id" value="<?php echo $kul['id']; ?>">
                                                        <button
                                                            type="submit"
                                                            class="p-2 text-red-600 hover:bg-red-100 rounded-lg transition-all hover:shadow-md"
                                                            title="Sil"
                                                        >
                                                            <i class="fas fa-trash-alt"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-xs text-gray-400">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Modal: Yeni Kullanıcı -->
        <div id="kullaniciModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4 backdrop-blur-sm">
            <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full max-h-[90vh] overflow-y-auto border border-gray-100">
                <div class="px-6 py-5 border-b border-gray-100 flex items-center justify-between sticky top-0 bg-gradient-to-r from-indigo-50 to-purple-50">
                    <h3 class="text-lg font-bold text-gray-900 flex items-center gap-3">
                        <div class="w-10 h-10 bg-gradient-to-br from-indigo-500 to-purple-600 rounded-lg flex items-center justify-center">
                            <i class="fas fa-user-plus text-white text-sm"></i>
                        </div>
                        Yeni Kullanıcı Ekle
                    </h3>
                    <button onclick="document.getElementById('kullaniciModal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 hover:bg-gray-100 w-8 h-8 rounded-lg flex items-center justify-center transition-all">
                        <i class="fas fa-times w-4 h-4"></i>
                    </button>
                </div>
                <form method="POST" class="p-6 space-y-5">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center gap-1">
                                <i class="fas fa-user text-indigo-500 text-xs"></i>
                                Ad *
                            </label>
                            <input 
                                type="text" 
                                name="ad" 
                                required
                                class="w-full px-3.5 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 transition-all"
                                placeholder="Ahmet"
                            >
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center gap-1">
                                <i class="fas fa-user text-indigo-500 text-xs"></i>
                                Soyad *
                            </label>
                            <input 
                                type="text" 
                                name="soyad" 
                                required
                                class="w-full px-3.5 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 transition-all"
                                placeholder="Yılmaz"
                            >
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center gap-1">
                            <i class="fas fa-envelope text-indigo-500 text-xs"></i>
                            Email *
                        </label>
                        <input 
                            type="email" 
                            name="email" 
                            required
                            class="w-full px-3.5 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 transition-all"
                            placeholder="kullanici@example.com"
                        >
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center gap-1">
                            <i class="fas fa-phone text-indigo-500 text-xs"></i>
                            Telefon
                        </label>
                        <input 
                            type="tel" 
                            name="telefon" 
                            class="w-full px-3.5 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 transition-all"
                            placeholder="+90 5XX XXX XXXX"
                        >
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center gap-1">
                            <i class="fas fa-lock text-indigo-500 text-xs"></i>
                            Şifre *
                        </label>
                        <input 
                            type="password" 
                            name="sifre" 
                            required
                            class="w-full px-3.5 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 transition-all"
                            placeholder="••••••••"
                        >
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center gap-1">
                            <i class="fas fa-shield-alt text-indigo-500 text-xs"></i>
                            Rol *
                        </label>
                        <select 
                            name="rol" 
                            required
                            class="w-full px-3.5 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 transition-all"
                        >
                            <option value="kullanici">👤 Kullanıcı (Görüntüleme)</option>
                            <option value="fiyat_editoru">💼 Fiyat Düzenleyici</option>
                            <option value="admin">👑 Admin (Tam Yetki)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center gap-1">
                            <i class="fas fa-layer-group text-indigo-500 text-xs"></i>
                            Müşteri Grubu
                        </label>
                        <select 
                            name="grup_id" 
                            class="w-full px-3.5 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 transition-all"
                        >
                            <option value="">Grup Seçiniz...</option>
                            <?php foreach ($gruplari as $grup): ?>
                                <option value="<?php echo $grup['id']; ?>"><?php echo htmlspecialchars($grup['ad']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="flex gap-3 pt-2">
                        <button 
                            type="submit" 
                            class="flex-1 bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white py-2.5 rounded-lg font-semibold shadow-lg shadow-indigo-500/30 hover:shadow-xl hover:shadow-indigo-500/50 transition-all duration-200 flex items-center justify-center gap-2"
                        >
                            <i class="fas fa-check w-4 h-4"></i>
                            Ekle
                        </button>
                        <button 
                            type="button"
                            onclick="document.getElementById('kullaniciModal').classList.add('hidden')"
                            class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 py-2.5 rounded-lg font-semibold transition-all duration-200"
                        >
                            İptal
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Kullanıcıyı Düzenle -->
        <div id="kullaniciDuzenleModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4 backdrop-blur-sm">
            <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full max-h-[90vh] overflow-y-auto border border-gray-100">
                <div class="px-6 py-5 border-b border-gray-100 flex items-center justify-between sticky top-0 bg-gradient-to-r from-indigo-50 to-purple-50">
                    <h3 class="text-lg font-bold text-gray-900 flex items-center gap-3">
                        <div class="w-10 h-10 bg-gradient-to-br from-indigo-500 to-purple-600 rounded-lg flex items-center justify-center">
                            <i class="fas fa-user-edit text-white text-sm"></i>
                        </div>
                        Kullanıcıyı Düzenle
                    </h3>
                    <button onclick="document.getElementById('kullaniciDuzenleModal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 hover:bg-gray-100 w-8 h-8 rounded-lg flex items-center justify-center transition-all">
                        <i class="fas fa-times w-4 h-4"></i>
                    </button>
                </div>
                <form method="POST" class="p-6 space-y-5">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="id" id="edit_id">
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center gap-1">
                                <i class="fas fa-user text-indigo-500 text-xs"></i>
                                Ad *
                            </label>
                            <input type="text" name="ad" id="edit_ad" required class="w-full px-3.5 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 transition-all">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center gap-1">
                                <i class="fas fa-user text-indigo-500 text-xs"></i>
                                Soyad *
                            </label>
                            <input type="text" name="soyad" id="edit_soyad" required class="w-full px-3.5 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 transition-all">
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center gap-1">
                            <i class="fas fa-envelope text-indigo-500 text-xs"></i>
                            Email *
                        </label>
                        <input type="email" name="email" id="edit_email" required class="w-full px-3.5 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 transition-all">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center gap-1">
                            <i class="fas fa-phone text-indigo-500 text-xs"></i>
                            Telefon
                        </label>
                        <input type="tel" name="telefon" id="edit_telefon" class="w-full px-3.5 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 transition-all">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center gap-1">
                            <i class="fas fa-shield-alt text-indigo-500 text-xs"></i>
                            Rol *
                        </label>
                        <select name="rol" id="edit_rol" required class="w-full px-3.5 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 transition-all">
                            <option value="kullanici">👤 Kullanıcı (Görüntüleme)</option>
                            <option value="fiyat_editoru">💼 Fiyat Düzenleyici</option>
                            <option value="admin">👑 Admin (Tam Yetki)</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center gap-1">
                            <i class="fas fa-layer-group text-indigo-500 text-xs"></i>
                            Müşteri Grubu
                        </label>
                        <select name="grup_id" id="edit_grup_id" class="w-full px-3.5 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 transition-all">
                            <option value="">Grup Seçiniz...</option>
                            <?php foreach ($gruplari as $grup): ?>
                                <option value="<?php echo $grup['id']; ?>"><?php echo htmlspecialchars($grup['ad']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center gap-1">
                            <i class="fas fa-lock text-indigo-500 text-xs"></i>
                            Yeni Şifre (opsiyonel)
                        </label>
                        <input type="password" name="yeni_sifre" id="edit_sifre" class="w-full px-3.5 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 transition-all" placeholder="Boş bırakılırsa değişmez">
                    </div>
                    
                    <div class="flex gap-3 pt-2">
                        <button type="submit" class="flex-1 bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white py-2.5 rounded-lg font-semibold shadow-lg shadow-indigo-500/30 hover:shadow-xl hover:shadow-indigo-500/50 transition-all duration-200 flex items-center justify-center gap-2">
                            <i class="fas fa-save w-4 h-4"></i>
                            Güncelle
                        </button>
                        <button type="button" onclick="document.getElementById('kullaniciDuzenleModal').classList.add('hidden')" class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 py-2.5 rounded-lg font-semibold transition-all duration-200">
                            İptal
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            var buttons = document.querySelectorAll('.editUserBtn');
            buttons.forEach(function(btn){
                btn.addEventListener('click', function(){
                    var m = document.getElementById('kullaniciDuzenleModal');
                    m.classList.remove('hidden');
                    document.getElementById('edit_id').value = this.dataset.id;
                    document.getElementById('edit_ad').value = this.dataset.ad;
                    document.getElementById('edit_soyad').value = this.dataset.soyad;
                    document.getElementById('edit_email').value = this.dataset.email;
                    document.getElementById('edit_telefon').value = this.dataset.telefon || '';
                    document.getElementById('edit_rol').value = this.dataset.rol;
                    document.getElementById('edit_grup_id').value = this.dataset.grupId || '';
                });
            });
        });
        </script>
    </main>
</body>
</html>
