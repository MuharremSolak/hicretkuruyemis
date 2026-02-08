<?php
/**
 * Mobil Profil Sayfası
 * - Kullanıcı bilgileri
 * - Çıkış yapma
 * - Basit ayarlar
 */

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

require_once __DIR__ . '/../../../config/database.php';

// Kullanıcı bilgilerini getir
$user_info = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM kullanicilar WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user_info = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Kullanıcı bilgileri yüklenemedi: " . $e->getMessage();
}

// Kullanıcı rolü
$user_role = $_SESSION['user_role'] ?? 'kullanici';
$is_admin = ($user_role === 'admin');
$can_manage_users = in_array($user_role, ['admin', 'fiyat_editoru']);

$user_ad = trim((string)($user_info['ad'] ?? ''));
$user_soyad = trim((string)($user_info['soyad'] ?? ''));
$initials = '';
if ($user_ad !== '') {
    $initials .= mb_strtoupper(mb_substr($user_ad, 0, 1, 'UTF-8'), 'UTF-8');
}
if ($user_soyad !== '') {
    $initials .= mb_strtoupper(mb_substr($user_soyad, 0, 1, 'UTF-8'), 'UTF-8');
}
$initials = $initials !== '' ? $initials : 'U';

$role_label = 'Kullanıcı';
if ($user_role === 'admin') {
    $role_label = 'Admin';
} elseif ($user_role === 'fiyat_editoru') {
    $role_label = 'Mobil Admin';
}

$pdf_categories = [];
try {
    $stmt = $pdo->query("SELECT id, ad FROM kategoriler WHERE aktif = 1 ORDER BY ad ASC");
    $pdf_categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $pdf_categories = [];
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil - Mobil | Hicret Kuruyemiş</title>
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
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(0, 0, 0, 0.06);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }
        
        .header-logo {
            height: 36px;
            width: auto;
            margin-right: 10px;
            flex-shrink: 0;
        }

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil - Mobil | Hicret Kuruyemiş</title>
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
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(0, 0, 0, 0.06);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }
        
        .header-logo {
            height: 36px;
            width: auto;
            margin-right: 10px;
            flex-shrink: 0;
        }
        
        .mobile-content {
            margin-top: 70px;
            padding-bottom: calc(68px + 24px + env(safe-area-inset-bottom));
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
        
        .profile-card {
            background: #ffffff;
            border-radius: 1.125rem;
            border: 1px solid rgba(0, 0, 0, 0.06);
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08), 0 2px 6px rgba(0, 0, 0, 0.04);
        }
        
        .profile-card:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12), 0 8px 16px rgba(0, 0, 0, 0.06);
        }
        
        .action-item {
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            border-radius: 0.875rem;
        }
        
        .action-item:active {
            transform: scale(0.98);
        }
        
        /* Profil Sayfası Özel Tasarımları */
        .profile-header-card {
            background: #f3f4f6;
            border-radius: 1.5rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(0, 0, 0, 0.06);
        }
        
        .profile-avatar {
            width: 5rem;
            height: 5rem;
            background: #17a34a;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 12px rgba(22, 163, 74, 0.2);
            border: 3px solid rgba(22, 163, 74, 0.1);
        }
        
        .profile-info-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.65rem 0.75rem;
            background: transparent;
            border-radius: 0.75rem;
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid rgba(0, 0, 0, 0.06);
        }
        
        .profile-info-item:hover {
            background: rgba(0, 0, 0, 0.02);
        }
        
        .profile-info-label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #6b7280;
            font-size: 0.8125rem;
            font-weight: 500;
        }
        
        .profile-info-value {
            color: #111827;
            font-size: 0.8125rem;
            font-weight: 600;
        }
        
        .section-title {
            font-size: 0.875rem;
            font-weight: 700;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .section-title i {
            color: #16a34a;
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Mobil Header -->
    <div class="mobile-header">
        <!-- Basit Üst Bar -->
        <div class="text-white px-4 py-4 flex items-center rounded-b-2xl" style="background-color:#17a34a;">
            <a href="index.php?page=urunler_mobil">
                <img src="frontend/images/logo.png" alt="Logo" class="header-logo">
            </a>
            <div class="flex items-center justify-between flex-1">
                <div class="flex items-center gap-3">
                    <i class="fas fa-user text-xl"></i>
                    <div>
                        <h1 class="font-bold text-lg">Profil</h1>
                    </div>
                </div>
                <?php if ($can_manage_users): ?>
                <div class="flex items-center gap-1">
                    <button type="button" onclick="openAnnouncementManagementModal()" class="p-2 text-white hover:bg-white/20 rounded-lg transition-colors" title="Duyurular">
                        <i class="fas fa-bullhorn text-lg"></i>
                    </button>
                    <button type="button" onclick="openUserGroupManagementModal()" class="p-2 text-white hover:bg-white/20 rounded-lg transition-colors" title="Müşteri Grupları">
                        <i class="fas fa-layer-group text-lg"></i>
                    </button>
                    <button type="button" onclick="openUserManagementModal()" class="p-2 text-white hover:bg-white/20 rounded-lg transition-colors" title="Kullanıcılar">
                        <i class="fas fa-users text-lg"></i>
                    </button>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Ana İçerik -->
    <div class="mobile-content">
        <div class="px-4 space-y-3">
            <!-- Profil Kartı - Minimal Yuvarlak -->
            <div class="profile-header-card p-5 mt-2">
                <div class="flex items-center gap-3">
                    <div class="profile-avatar flex-shrink-0 w-16 h-16">
                        <span class="text-white text-2xl font-extrabold tracking-tight">
                            <?php echo htmlspecialchars($initials, ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <h2 class="text-lg font-bold text-gray-900">
                            <?php echo htmlspecialchars($user_info['ad'] ?? 'Kullanıcı'); ?>
                            <?php echo htmlspecialchars($user_info['soyad'] ?? ''); ?>
                        </h2>
                        <p class="text-gray-600 text-sm truncate">
                            <?php echo htmlspecialchars($user_info['email'] ?? ''); ?>
                        </p>
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-green-100 mt-2 <?php echo $is_admin ? 'text-blue-700' : 'text-green-700'; ?>">
                            <i class="fas <?php echo $is_admin ? 'fa-crown' : 'fa-mobile-alt'; ?> mr-1.5"></i>
                            <?php echo $is_admin ? 'Admin' : 'Mobil Kullanıcı'; ?>
                        </span>
                    </div>
                </div>
            </div>
            
            <!-- Hesap Bilgileri -->
            <div class="profile-card p-3">
                <div class="section-title">
                    <i class="fas fa-info-circle"></i>
                    Hesap Bilgileri
                </div>
                <div class="space-y-2">
                    <div class="profile-info-item">
                        <span class="profile-info-label">
                            <i class="fas fa-phone text-green-600"></i>
                            Telefon
                        </span>
                        <span class="profile-info-value text-xs"><?php echo htmlspecialchars($user_info['telefon'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                    <div class="profile-info-item">
                        <span class="profile-info-label">
                            <i class="fas fa-envelope text-green-600"></i>
                            E-posta
                        </span>
                        <span class="profile-info-value text-xs"><?php echo htmlspecialchars($user_info['email'] ?? ''); ?></span>
                    </div>
                    <div class="profile-info-item">
                        <span class="profile-info-label">
                            <i class="fas fa-shield text-green-600"></i>
                            Rol
                        </span>
                        <span class="profile-info-value text-xs"><?php echo htmlspecialchars($role_label, ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                    <div class="profile-info-item">
                        <span class="profile-info-label">
                            <i class="fas fa-calendar text-green-600"></i>
                            Kayıt Tarihi
                        </span>
                        <span class="profile-info-value text-xs">
                            <?php echo isset($user_info['olusturma_tarihi']) ? date('d.m.Y', strtotime($user_info['olusturma_tarihi'])) : '-'; ?>
                        </span>
                    </div>
                    <div class="profile-info-item">
                        <span class="profile-info-label">
                            <i class="fas fa-clock text-green-600"></i>
                            Son Giriş
                        </span>
                        <span class="profile-info-value text-xs">
                            <?php echo !empty($user_info['son_giris']) ? date('d.m.Y H:i', strtotime($user_info['son_giris'])) : '-'; ?>
                        </span>
                    </div>
                </div>
            </div>
            
            <div class="profile-card p-3">
                <a id="downloadProductsPdfBtn" href="#" class="action-item w-full flex items-center justify-center gap-2 p-3 bg-red-50 hover:bg-red-100 text-red-700 text-sm font-semibold rounded-lg border border-red-200">
                    <i class="fas fa-file-pdf"></i>
                    <span>PDF İndir</span>
                </a>
            </div>

            <!-- PDF Kategori Seçim Modal -->
            <div id="pdfCategoryModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
                <div class="bg-white w-full max-w-md rounded-2xl p-4 modal-enter">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-lg font-bold text-gray-900">PDF İndir</h3>
                        <button type="button" onclick="closePdfCategoryModal()" class="p-2 text-gray-600 hover:bg-gray-100 rounded-lg">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>

                    <div class="text-xs text-gray-500 mb-3">Kategori seçerek PDF indirebilirsiniz.</div>

                    <div class="space-y-2 max-h-[60vh] overflow-y-auto">
                        <button type="button" onclick="startProductsPdfDownload('index.php?action=products_pdf')" class="w-full text-left px-3 py-2 rounded-lg border border-gray-200 hover:bg-gray-50 font-semibold text-sm">
                            Tüm Ürünler
                        </button>
                        <?php foreach ($pdf_categories as $cat): ?>
                            <button type="button" onclick="startProductsPdfDownload('index.php?action=products_pdf&kategori_id=<?php echo (int)$cat['id']; ?>')" class="w-full text-left px-3 py-2 rounded-lg border border-gray-200 hover:bg-gray-50 text-sm">
                                <?php echo htmlspecialchars($cat['ad'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                            </button>
                        <?php endforeach; ?>
                    </div>

                    <div class="pt-3">
                        <button type="button" onclick="closePdfCategoryModal()" class="w-full px-4 py-2 bg-gray-100 text-gray-700 rounded-lg font-semibold">Kapat</button>
                    </div>
                </div>
            </div>

            <!-- Çıkış Yap -->
            <div class="profile-card p-3">
                <button onclick="confirmLogout()" class="action-item w-full flex items-center justify-center gap-2 p-3 bg-gray-50 hover:bg-gray-100 text-gray-700 text-sm font-semibold rounded-lg border border-gray-100">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Çıkış Yap</span>
                </button>
            </div>
            
            <!-- Uygulama Bilgisi -->
            <div class="text-center py-4">
                <p class="text-xs text-gray-500 font-medium">Hicret Kuruyemiş - Mobil Veri Merkezi</p>
            </div>
        </div>
    </div>

    <!-- PDF İndirme Modal -->
    <div id="pdfDownloadModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 p-4">
        <div class="bg-white w-full max-w-md rounded-2xl p-4 modal-enter">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-lg font-bold text-gray-900">PDF İndir</h3>
                <button type="button" onclick="closePdfDownloadModal()" class="p-2 text-gray-600 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="space-y-3">
                <div class="flex items-center gap-3">
                    <div id="pdfDownloadSpinner" class="w-10 h-10 flex items-center justify-center rounded-full bg-red-50 text-red-700">
                        <i class="fas fa-file-pdf"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div id="pdfDownloadStatus" class="text-sm font-semibold text-gray-900">İndiriliyor...</div>
                        <div id="pdfDownloadSubStatus" class="text-xs text-gray-500">Lütfen bekleyin</div>
                    </div>
                    <div id="pdfDownloadPercent" class="text-sm font-bold text-gray-900 w-14 text-right">0%</div>
                </div>

                <div class="w-full h-2 bg-gray-100 rounded-full overflow-hidden">
                    <div id="pdfDownloadBar" class="h-2 bg-red-600 rounded-full" style="width: 0%"></div>
                </div>

                <div id="pdfDownloadActions" class="flex items-center gap-2 pt-1">
                    <button id="pdfDownloadOpenBtn" type="button" onclick="openDownloadedPdf()" class="flex-1 px-4 py-2 bg-red-600 text-white rounded-lg font-semibold hidden">Aç</button>
                    <button id="pdfDownloadShareBtn" type="button" onclick="shareDownloadedPdf()" class="flex-1 px-4 py-2 bg-green-600 text-white rounded-lg font-semibold hidden">Paylaş</button>
                    <button id="pdfDownloadCloseBtn" type="button" onclick="closePdfDownloadModal()" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg font-semibold">Kapat</button>
                </div>

                <div id="pdfDownloadHint" class="text-xs text-gray-500">İndirme bitince dosya otomatik olarak hazır olacak.</div>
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
            
            <!-- Profil (Aktif) -->
            <a href="profil" class="nav-item active">
                <i class="fas fa-user"></i>
                <span class="nav-label">Profil</span>
                <div class="nav-indicator"></div>
            </a>
        </div>
    </div>

    <?php if ($can_manage_users): ?>
    <!-- Duyuru Yönetimi Modal -->
    <div id="announcementManagementModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-end justify-center z-50">
        <div class="bg-white w-full max-w-md rounded-t-2xl p-4 modal-enter max-h-[85vh] overflow-y-auto">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-lg font-bold text-gray-900">Duyurular</h3>
                <button type="button" onclick="closeAnnouncementManagementModal()" class="p-2 text-gray-600 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="flex items-center gap-2 mb-3">
                <button type="button" onclick="openAnnouncementFormModal('create', null)" class="w-full px-3 py-2 bg-red-600 text-white rounded-lg text-sm font-semibold">
                    <i class="fas fa-plus mr-1"></i> Duyuru Ekle
                </button>
            </div>

            <div id="announcementList" class="space-y-2"></div>
        </div>
    </div>

    <!-- Duyuru Form Modal -->
    <div id="announcementFormModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-end justify-center z-[60]">
        <div class="bg-white w-full max-w-md rounded-t-2xl p-4 modal-enter max-h-[85vh] overflow-y-auto">
            <div class="flex items-center justify-between mb-3">
                <h3 id="announcementFormTitle" class="text-lg font-bold text-gray-900">Duyuru</h3>
                <button type="button" onclick="closeAnnouncementFormModal()" class="p-2 text-gray-600 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form id="announcementForm" onsubmit="submitAnnouncementForm(event)" class="space-y-3">
                <input type="hidden" id="announcementFormMode" value="create">
                <input type="hidden" id="announcementId" value="">

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Başlık *</label>
                    <input id="announcementTitle" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm" required>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">İçerik *</label>
                    <textarea id="announcementBody" rows="5" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm" required></textarea>
                </div>

                <div class="flex items-center gap-2 pt-2">
                    <button type="submit" class="flex-1 px-4 py-2 bg-blue-600 text-white rounded-lg font-semibold">Kaydet</button>
                    <button type="button" onclick="closeAnnouncementFormModal()" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg font-semibold">İptal</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Müşteri Grubu Yönetimi Modal -->
    <div id="userGroupManagementModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-end justify-center z-50">
        <div class="bg-white w-full max-w-md rounded-t-2xl p-4 modal-enter max-h-[85vh] overflow-y-auto">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-lg font-bold text-gray-900">Müşteri Grupları</h3>
                <button type="button" onclick="closeUserGroupManagementModal()" class="p-2 text-gray-600 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="flex items-center gap-2 mb-3">
                <button type="button" onclick="openUserGroupFormModal('create', null)" class="w-full px-3 py-2 bg-green-600 text-white rounded-lg text-sm font-semibold">
                    <i class="fas fa-plus mr-1"></i> Grup Ekle
                </button>
            </div>

            <div id="userGroupList" class="space-y-2"></div>
        </div>
    </div>

    <!-- Müşteri Grubu Form Modal -->
    <div id="userGroupFormModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-end justify-center z-[60]">
        <div class="bg-white w-full max-w-md rounded-t-2xl p-4 modal-enter max-h-[85vh] overflow-y-auto">
            <div class="flex items-center justify-between mb-3">
                <h3 id="userGroupFormTitle" class="text-lg font-bold text-gray-900">Müşteri Grubu</h3>
                <button type="button" onclick="closeUserGroupFormModal()" class="p-2 text-gray-600 hover:bg-gray-100 rounded-lg">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form id="userGroupForm" onsubmit="submitUserGroupForm(event)" class="space-y-3">
                <input type="hidden" id="userGroupFormMode" value="create">
                <input type="hidden" id="userGroupId" value="">

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Grup Adı *</label>
                    <input id="userGroupName" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm" required>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Fiyat Artışı</label>
                    <div class="grid grid-cols-2 gap-2">
                        <input id="userGroupMarkup" type="number" step="0.01" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm" placeholder="Örn: 10">
                        <div class="text-xs text-gray-500 flex items-center">(Ürün fiyatına eklenecek tutar)</div>
                    </div>
                </div>

                <div class="flex items-center gap-2 pt-2">
                    <button type="submit" class="flex-1 px-4 py-2 bg-blue-600 text-white rounded-lg font-semibold">Kaydet</button>
                    <button type="button" onclick="closeUserGroupFormModal()" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg font-semibold">İptal</button>
                </div>
            </form>
        </div>
    </div>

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
    <div id="userFormModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-end justify-center z-[60]">
        <div class="bg-white w-full max-w-md rounded-t-2xl p-4 modal-enter max-h-[85vh] overflow-y-auto">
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
                        <label class="block text-sm font-medium text-gray-700 mb-1">Ad</label>
                        <input id="userAd" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Soyad</label>
                        <input id="userSoyad" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm" required>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">E-posta</label>
                    <input id="userEmail" type="email" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    <p class="text-xs text-gray-500 mt-1">Boş bırakabilirsiniz (otomatik oluşturulur).</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Telefon</label>
                    <input id="userTelefon" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Müşteri Grubu</label>
                    <select id="userGroup" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm"></select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Rol</label>
                    <select id="userRole" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                        <option value="kullanici">Kullanıcı</option>
                        <option value="fiyat_editoru">Fiyat Editörü</option>
                        <option value="admin">Admin</option>
                    </select>
                    <p id="userRoleHint" class="text-xs text-gray-500 mt-1 hidden">Fiyat editörü admin kullanıcıları yönetemez ve admin rolü veremez.</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Şifre</label>
                    <input id="userPassword" type="password" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>

                <div class="flex items-center gap-2 pt-2">
                    <button type="submit" class="flex-1 px-4 py-2 bg-blue-600 text-white rounded-lg font-semibold">Kaydet</button>
                    <button type="button" onclick="closeUserFormModal()" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg font-semibold">İptal</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <script>
        const canManageUsers = <?php echo $can_manage_users ? 'true' : 'false'; ?>;
        const currentUserRole = <?php echo json_encode($user_role); ?>;
        let userGroupsCache = [];
        let usersCache = [];
        let announcementsCache = [];

        let pdfDownloadXhr = null;
        let downloadedPdfBlobUrl = null;

        function openPdfDownloadModal() {
            const modal = document.getElementById('pdfDownloadModal');
            if (!modal) return;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function openPdfCategoryModal() {
            const modal = document.getElementById('pdfCategoryModal');
            if (!modal) return;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closePdfCategoryModal() {
            const modal = document.getElementById('pdfCategoryModal');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function closePdfDownloadModal() {
            if (pdfDownloadXhr && pdfDownloadXhr.readyState !== 4) {
                try { pdfDownloadXhr.abort(); } catch (e) {}
            }
            pdfDownloadXhr = null;

            const modal = document.getElementById('pdfDownloadModal');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function setPdfDownloadProgress(percent, loaded, total) {
            const bar = document.getElementById('pdfDownloadBar');
            const pct = document.getElementById('pdfDownloadPercent');
            if (bar) bar.style.width = String(percent) + '%';
            if (pct) pct.textContent = String(percent) + '%';

            const sub = document.getElementById('pdfDownloadSubStatus');
            if (sub) {
                if (total && total > 0) {
                    const mbLoaded = (loaded / (1024 * 1024)).toFixed(2);
                    const mbTotal = (total / (1024 * 1024)).toFixed(2);
                    sub.textContent = mbLoaded + ' / ' + mbTotal + ' MB';
                } else {
                    sub.textContent = 'Boyut bilgisi hesaplanıyor';
                }
            }
        }

        function setPdfDownloadState(state) {
            const status = document.getElementById('pdfDownloadStatus');
            const hint = document.getElementById('pdfDownloadHint');
            const openBtn = document.getElementById('pdfDownloadOpenBtn');
            const shareBtn = document.getElementById('pdfDownloadShareBtn');
            const spinner = document.getElementById('pdfDownloadSpinner');

            if (state === 'downloading') {
                if (status) status.textContent = 'İndiriliyor...';
                if (hint) hint.textContent = 'Lütfen bekleyin';
                if (openBtn) openBtn.classList.add('hidden');
                if (shareBtn) shareBtn.classList.add('hidden');
                if (spinner) spinner.innerHTML = '<i class="fas fa-file-pdf"></i>';
            } else if (state === 'done') {
                if (status) status.textContent = 'Tamamlandı';
                if (hint) hint.textContent = 'Dosya hazır.';
                if (openBtn) openBtn.classList.remove('hidden');
                if (shareBtn) shareBtn.classList.remove('hidden');
                if (spinner) spinner.innerHTML = '<i class="fas fa-check"></i>';
            } else if (state === 'error') {
                if (status) status.textContent = 'Hata';
                if (hint) hint.textContent = 'İndirme başarısız oldu.';
                if (openBtn) openBtn.classList.add('hidden');
                if (shareBtn) shareBtn.classList.add('hidden');
                if (spinner) spinner.innerHTML = '<i class="fas fa-triangle-exclamation"></i>';
            }
        }

        function openDownloadedPdf() {
            if (!downloadedPdfBlobUrl) return;
            window.open(downloadedPdfBlobUrl, '_blank');
        }

        async function shareDownloadedPdf() {
            if (!downloadedPdfBlobUrl) return;
            try {
                if (!navigator.share) {
                    openDownloadedPdf();
                    alert('Bu cihazda paylaşım desteklenmiyor. PDF açıldı; tarayıcıdan paylaşabilirsiniz.');
                    return;
                }

                const resp = await fetch(downloadedPdfBlobUrl);
                const blob = await resp.blob();
                const file = new File([blob], 'urunler.pdf', { type: 'application/pdf' });

                const data = { title: 'Ürünler PDF', text: 'Ürünler PDF', files: [file] };
                if (navigator.canShare && !navigator.canShare(data)) {
                    openDownloadedPdf();
                    alert('Bu cihaz dosya paylaşımını desteklemiyor. PDF açıldı; tarayıcıdan paylaşabilirsiniz.');
                    return;
                }

                await navigator.share(data);
            } catch (err) {
                console.error(err);
                openDownloadedPdf();
                alert('Paylaşım sırasında hata oluştu. PDF açıldı; tarayıcıdan paylaşabilirsiniz.');
            }
        }

        function startProductsPdfDownload(url) {
            if (downloadedPdfBlobUrl) {
                try { URL.revokeObjectURL(downloadedPdfBlobUrl); } catch (e) {}
                downloadedPdfBlobUrl = null;
            }

            closePdfCategoryModal();

            openPdfDownloadModal();
            setPdfDownloadState('downloading');
            setPdfDownloadProgress(0, 0, 0);

            const xhr = new XMLHttpRequest();
            pdfDownloadXhr = xhr;
            xhr.open('GET', url, true);
            xhr.responseType = 'blob';

            xhr.onprogress = function (e) {
                if (e && e.lengthComputable) {
                    const percent = Math.min(99, Math.floor((e.loaded / e.total) * 100));
                    setPdfDownloadProgress(percent, e.loaded, e.total);
                } else {
                    setPdfDownloadProgress(0, 0, 0);
                }
            };

            xhr.onload = function () {
                if (xhr.status >= 200 && xhr.status < 300) {
                    const blob = xhr.response;
                    downloadedPdfBlobUrl = URL.createObjectURL(blob);
                    setPdfDownloadProgress(100, blob ? blob.size : 0, blob ? blob.size : 0);
                    setPdfDownloadState('done');
                    return;
                }
                setPdfDownloadState('error');
                alert('PDF indirilemedi (' + xhr.status + ')');
            };

            xhr.onerror = function () {
                setPdfDownloadState('error');
                alert('PDF indirme sırasında hata oluştu');
            };

            xhr.onabort = function () {
                setPdfDownloadState('error');
            };

            xhr.send();
        }

        document.addEventListener('DOMContentLoaded', function () {
            const btn = document.getElementById('downloadProductsPdfBtn');
            if (!btn) return;
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                openPdfCategoryModal();
            });
        });

        function openAnnouncementManagementModal() {
            if (!canManageUsers) return;
            const modal = document.getElementById('announcementManagementModal');
            if (!modal) return;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            reloadAnnouncements();
        }

        function closeAnnouncementManagementModal() {
            const modal = document.getElementById('announcementManagementModal');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function openAnnouncementFormModal(mode, ann) {
            const modal = document.getElementById('announcementFormModal');
            if (!modal) return;
            document.getElementById('announcementForm').reset();
            document.getElementById('announcementFormMode').value = mode;
            document.getElementById('announcementId').value = ann && ann.id ? ann.id : '';
            document.getElementById('announcementFormTitle').textContent = mode === 'edit' ? 'Duyuru Düzenle' : 'Duyuru Ekle';
            document.getElementById('announcementTitle').value = ann && ann.baslik ? ann.baslik : '';
            document.getElementById('announcementBody').value = ann && ann.icerik ? ann.icerik : '';
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeAnnouncementFormModal() {
            const modal = document.getElementById('announcementFormModal');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function renderAnnouncementList(items) {
            const list = document.getElementById('announcementList');
            if (!list) return;
            list.innerHTML = '';
            if (!Array.isArray(items) || items.length === 0) {
                list.innerHTML = '<div class="text-sm text-gray-500">Duyuru yok</div>';
                return;
            }
            items.forEach(a => {
                const row = document.createElement('div');
                row.className = 'border border-gray-200 rounded-lg p-3 space-y-2';
                const author = ((a.ad || '') + ' ' + (a.soyad || '')).trim();
                row.innerHTML = `
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-sm font-semibold text-gray-900 truncate">${escapeHtml(a.baslik || '')}</div>
                            <div class="text-xs text-gray-500 truncate">${escapeHtml(author || '')} • ${escapeHtml((a.olusturma_tarihi || '').replace('T', ' '))}</div>
                        </div>
                        <div class="flex items-center gap-2 flex-shrink-0">
                            <button type="button" class="px-3 py-1.5 text-sm bg-blue-600 text-white rounded-lg">Düzenle</button>
                            <button type="button" class="px-3 py-1.5 text-sm bg-red-600 text-white rounded-lg">Sil</button>
                        </div>
                    </div>
                    <div class="text-sm text-gray-700 whitespace-pre-line">${escapeHtml(a.icerik || '')}</div>
                `;
                const btns = row.querySelectorAll('button');
                btns[0].addEventListener('click', () => openAnnouncementFormModal('edit', a));
                btns[1].addEventListener('click', () => deleteAnnouncement(a.id));
                list.appendChild(row);
            });
        }

        function reloadAnnouncements() {
            fetch('index.php?action=list_announcements')
                .then(r => r.json())
                .then(data => {
                    if (!data.success) {
                        alert(data.message || 'Duyurular alınamadı');
                        return;
                    }
                    announcementsCache = data.data || [];
                    renderAnnouncementList(announcementsCache);
                })
                .catch(err => {
                    console.error(err);
                    alert('Duyurular yüklenirken hata oluştu');
                });
        }

        function submitAnnouncementForm(event) {
            event.preventDefault();
            const mode = document.getElementById('announcementFormMode').value;
            const id = document.getElementById('announcementId').value;
            const baslik = document.getElementById('announcementTitle').value.trim();
            const icerik = document.getElementById('announcementBody').value.trim();
            if (!baslik || !icerik) {
                alert('Başlık ve içerik zorunlu');
                return;
            }
            const payload = new FormData();
            if (mode === 'edit') payload.append('id', id);
            payload.append('baslik', baslik);
            payload.append('icerik', icerik);
            const action = mode === 'edit' ? 'update_announcement' : 'add_announcement';
            fetch('index.php?action=' + action, { method: 'POST', body: payload })
                .then(r => r.json())
                .then(data => {
                    if (!data.success) {
                        alert(data.message || 'İşlem başarısız');
                        return;
                    }
                    closeAnnouncementFormModal();
                    reloadAnnouncements();
                })
                .catch(err => {
                    console.error(err);
                    alert('Kaydetme sırasında hata oluştu');
                });
        }

        function deleteAnnouncement(id) {
            if (!confirm('Duyuru silinsin mi?')) return;
            const payload = new FormData();
            payload.append('id', id);
            fetch('index.php?action=delete_announcement', { method: 'POST', body: payload })
                .then(r => r.json())
                .then(data => {
                    if (!data.success) {
                        alert(data.message || 'Silme başarısız');
                        return;
                    }
                    reloadAnnouncements();
                })
                .catch(err => {
                    console.error(err);
                    alert('Silme sırasında hata oluştu');
                });
        }

        function openUserGroupManagementModal() {
            if (!canManageUsers) return;
            const modal = document.getElementById('userGroupManagementModal');
            if (!modal) return;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            reloadUserGroups();
        }

        function closeUserGroupManagementModal() {
            const modal = document.getElementById('userGroupManagementModal');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function openUserGroupFormModal(mode, group) {
            const modal = document.getElementById('userGroupFormModal');
            if (!modal) return;
            document.getElementById('userGroupForm').reset();
            document.getElementById('userGroupFormMode').value = mode;
            document.getElementById('userGroupId').value = group && group.id ? group.id : '';
            document.getElementById('userGroupFormTitle').textContent = mode === 'edit' ? 'Grup Düzenle' : 'Grup Ekle';
            document.getElementById('userGroupName').value = group && group.ad ? group.ad : '';
            document.getElementById('userGroupMarkup').value = group && group.fiyat_artisi != null ? group.fiyat_artisi : '';
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeUserGroupFormModal() {
            const modal = document.getElementById('userGroupFormModal');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function renderUserGroupList(groups) {
            const list = document.getElementById('userGroupList');
            if (!list) return;
            list.innerHTML = '';
            if (!Array.isArray(groups) || groups.length === 0) {
                list.innerHTML = '<div class="text-sm text-gray-500">Grup bulunamadı</div>';
                return;
            }
            groups.forEach(g => {
                const markup = g.fiyat_artisi != null ? Number(g.fiyat_artisi) : 0;
                const row = document.createElement('div');
                row.className = 'border border-gray-200 rounded-lg p-3 flex items-center justify-between gap-2';
                row.innerHTML = `
                    <div class="min-w-0">
                        <div class="text-sm font-semibold text-gray-900 truncate">${escapeHtml(g.ad || '')}</div>
                        <div class="text-xs text-gray-500">Fiyat artışı: ₺${markup.toLocaleString('tr-TR', { minimumFractionDigits: 2 })}</div>
                    </div>
                    <div class="flex items-center gap-2 flex-shrink-0">
                        <button type="button" class="px-3 py-1.5 text-sm bg-blue-600 text-white rounded-lg">Düzenle</button>
                        <button type="button" class="px-3 py-1.5 text-sm bg-red-600 text-white rounded-lg">Sil</button>
                    </div>
                `;
                const btns = row.querySelectorAll('button');
                btns[0].addEventListener('click', () => openUserGroupFormModal('edit', g));
                btns[1].addEventListener('click', () => deleteUserGroup(g.id));
                list.appendChild(row);
            });
        }

        function reloadUserGroups() {
            fetch('index.php?action=list_user_groups')
                .then(r => r.json())
                .then(data => {
                    if (!data.success) {
                        alert(data.message || 'Gruplar alınamadı');
                        return;
                    }
                    userGroupsCache = data.data || [];
                    renderUserGroupList(userGroupsCache);
                    fillUserGroupsSelect();
                })
                .catch(err => {
                    console.error(err);
                    alert('Gruplar yüklenirken hata oluştu');
                });
        }

        function submitUserGroupForm(event) {
            event.preventDefault();
            const mode = document.getElementById('userGroupFormMode').value;
            const id = document.getElementById('userGroupId').value;
            const ad = document.getElementById('userGroupName').value.trim();
            const fiyat_artisi = document.getElementById('userGroupMarkup').value;
            if (!ad) {
                alert('Grup adı zorunlu');
                return;
            }
            const payload = new FormData();
            if (mode === 'edit') payload.append('id', id);
            payload.append('ad', ad);
            payload.append('fiyat_artisi', fiyat_artisi);

            const action = mode === 'edit' ? 'update_user_group' : 'add_user_group';
            fetch('index.php?action=' + action, { method: 'POST', body: payload })
                .then(r => r.json())
                .then(data => {
                    if (!data.success) {
                        alert(data.message || 'İşlem başarısız');
                        return;
                    }
                    closeUserGroupFormModal();
                    reloadUserGroups();
                })
                .catch(err => {
                    console.error(err);
                    alert('Kaydetme sırasında hata oluştu');
                });
        }

        function deleteUserGroup(groupId) {
            if (!confirm('Grup silinsin mi?')) return;
            const payload = new FormData();
            payload.append('id', groupId);
            fetch('index.php?action=delete_user_group', { method: 'POST', body: payload })
                .then(r => r.json())
                .then(data => {
                    if (!data.success) {
                        alert(data.message || 'Silme başarısız');
                        return;
                    }
                    reloadUserGroups();
                })
                .catch(err => {
                    console.error(err);
                    alert('Silme sırasında hata oluştu');
                });
        }

        function confirmLogout() {
            if (confirm('Çıkış yapmak istediğinize emin misiniz?')) {
                window.location.href = 'logout';
            }
        }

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

        function openUserFormModal(mode, user) {
            const modal = document.getElementById('userFormModal');
            if (!modal) return;
            document.getElementById('userForm').reset();
            document.getElementById('userFormMode').value = mode;
            document.getElementById('userId').value = user && user.id ? user.id : '';
            document.getElementById('userFormTitle').textContent = mode === 'edit' ? 'Kullanıcı Düzenle' : 'Kullanıcı Ekle';

            document.getElementById('userAd').value = user && user.ad ? user.ad : '';
            document.getElementById('userSoyad').value = user && user.soyad ? user.soyad : '';
            document.getElementById('userEmail').value = user && user.email ? user.email : '';
            document.getElementById('userTelefon').value = user && user.telefon ? user.telefon : '';

            const roleSel = document.getElementById('userRole');
            const roleHint = document.getElementById('userRoleHint');
            if (roleHint) roleHint.classList.toggle('hidden', currentUserRole !== 'fiyat_editoru');

            const incomingRole = user && user.rol ? user.rol : 'kullanici';
            const isEditingAdmin = incomingRole === 'admin';
            if (currentUserRole === 'fiyat_editoru') {
                Array.from(roleSel.options).forEach(opt => {
                    opt.disabled = (opt.value === 'admin');
                });
                if (isEditingAdmin) {
                    alert('Admin kullanıcı düzenleme yetkiniz yok');
                    closeUserFormModal();
                    return;
                }
            } else {
                Array.from(roleSel.options).forEach(opt => { opt.disabled = false; });
            }
            roleSel.value = incomingRole;

            const groupSel = document.getElementById('userGroup');
            if (groupSel) {
                groupSel.value = user && user.musteri_grubu_id ? String(user.musteri_grubu_id) : '';
            }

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
            const sel = document.getElementById('userGroup');
            if (!sel) return;
            const current = sel.value;
            sel.innerHTML = '';
            const optEmpty = document.createElement('option');
            optEmpty.value = '';
            optEmpty.textContent = 'Seçiniz';
            sel.appendChild(optEmpty);
            userGroupsCache.forEach(g => {
                const opt = document.createElement('option');
                opt.value = String(g.id);
                opt.textContent = g.ad;
                sel.appendChild(opt);
            });
            if (current) sel.value = current;
        }

        function renderUserList(users) {
            const list = document.getElementById('userList');
            if (!list) return;
            list.innerHTML = '';
            if (!Array.isArray(users) || users.length === 0) {
                list.innerHTML = '<div class="text-sm text-gray-500">Kullanıcı bulunamadı</div>';
                return;
            }
            users.forEach(u => {
                const roleRaw = (u.rol || 'kullanici');
                const roleLabel = roleRaw === 'admin' ? 'Admin' : (roleRaw === 'fiyat_editoru' ? 'Mobil Admin' : 'Kullanıcı');
                const groupLabel = (u.grup_ad && String(u.grup_ad).trim() !== '') ? String(u.grup_ad) : '-';
                const roleBadgeClass = roleRaw === 'admin'
                    ? 'bg-blue-50 text-blue-700 border-blue-200'
                    : (roleRaw === 'fiyat_editoru' ? 'bg-purple-50 text-purple-700 border-purple-200' : 'bg-gray-50 text-gray-700 border-gray-200');
                const groupBadgeClass = groupLabel === '-'
                    ? 'bg-gray-50 text-gray-700 border-gray-200'
                    : 'bg-green-50 text-green-700 border-green-200';
                const row = document.createElement('div');
                row.className = 'border border-gray-200 rounded-lg p-3 flex items-center justify-between gap-2';
                row.innerHTML = `
                    <div class="min-w-0">
                        <div class="text-sm font-semibold text-gray-900 truncate">${escapeHtml((u.ad || '') + ' ' + (u.soyad || ''))}</div>
                        <div class="text-xs text-gray-500 truncate">${escapeHtml(u.email || '')}</div>
                        <div class="mt-1 flex flex-wrap items-center gap-1.5">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold border ${roleBadgeClass}">Rol: ${escapeHtml(roleLabel)}</span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold border ${groupBadgeClass}">Grup: ${escapeHtml(groupLabel)}</span>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 flex-shrink-0">
                        <button type="button" class="px-3 py-1.5 text-sm bg-blue-600 text-white rounded-lg">Düzenle</button>
                        <button type="button" class="px-3 py-1.5 text-sm bg-red-600 text-white rounded-lg">Sil</button>
                    </div>
                `;
                const btns = row.querySelectorAll('button');
                btns[0].addEventListener('click', () => openUserEditForm(u.id));
                btns[1].addEventListener('click', () => deleteUser(u.id));
                list.appendChild(row);
            });
        }

        function escapeHtml(str) {
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function filterUserList(q) {
            const query = (q || '').toLowerCase().trim();
            if (!query) {
                renderUserList(usersCache);
                return;
            }
            const filtered = usersCache.filter(u => {
                const full = ((u.ad || '') + ' ' + (u.soyad || '')).toLowerCase();
                return full.includes(query) || (u.email || '').toLowerCase().includes(query) || (u.telefon || '').toLowerCase().includes(query);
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
            const musteri_grubu_id = document.getElementById('userGroup').value;
            const rol = document.getElementById('userRole').value;
            const sifre = document.getElementById('userPassword').value;

            const payload = new FormData();
            if (mode === 'edit') payload.append('id', id);
            payload.append('ad', ad);
            payload.append('soyad', soyad);
            payload.append('email', email);
            payload.append('telefon', telefon);
            payload.append('grup_id', musteri_grubu_id);
            payload.append('rol', rol);
            if (mode === 'edit') {
                if (sifre) payload.append('password', sifre);
            } else {
                payload.append('password', sifre);
            }

            const action = mode === 'edit' ? 'update_user' : 'add_user';
            fetch('index.php?action=' + action, { method: 'POST', body: payload })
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
                    alert('Kaydetme sırasında hata oluştu');
                });
        }

        function deleteUser(userId) {
            if (!confirm('Kullanıcı silinsin mi?')) return;
            const payload = new FormData();
            payload.append('id', userId);
            fetch('index.php?action=delete_user', { method: 'POST', body: payload })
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
    </script>
</body>
</html>
