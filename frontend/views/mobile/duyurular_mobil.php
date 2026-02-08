<?php
/**
 * Mobil Duyurular Sayfası
 * - Mobil cihazlar için optimize edilmiş
 * - Basit liste görünümü
 * - Duyuru detay modalları
 */

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

require_once __DIR__ . '/../../../config/database.php';

// Kullanıcı rolünü kontrol et
$user_role = $_SESSION['user_role'] ?? 'kullanici';
$is_admin = ($user_role === 'admin');

// Duyuruları getir
$duyurular = [];
try {
    $stmt = $pdo->query("SELECT d.*, k.ad, k.soyad FROM duyurular d JOIN kullanicilar k ON d.yayinlayan_id = k.id WHERE d.aktif = 1 ORDER BY d.olusturma_tarihi DESC");
    $duyurular = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Duyurular yüklenemedi: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Duyurular - Mobil | Hicret Kuruyemiş</title>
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
            padding-bottom: 80px;
            padding-top: 1rem;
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
        
        .announcement-card {
            background: #ffffff;
            border-radius: 1.125rem;
            border: 1px solid rgba(0, 0, 0, 0.06);
            padding: 1rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08), 0 2px 6px rgba(0, 0, 0, 0.04);
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
        }
        
        .announcement-card:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12), 0 8px 16px rgba(0, 0, 0, 0.06);
            transform: translateY(-1px);
        }
        
        .announcement-card:active {
            transform: scale(0.98);
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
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
        
        /* Masaüstü için modal tam ekran */
        @media (min-width: 768px) {
            #announcementDetailModal {
                align-items: center !important;
                justify-content: center !important;
            }
            
            #announcementDetailModal > div {
                width: 90% !important;
                max-width: 900px !important;
                max-height: 90vh !important;
                border-radius: 1.5rem !important;
            }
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
                    <i class="fas fa-bullhorn text-xl"></i>
                    <div>
                        <h1 class="font-bold text-lg">Duyurular</h1>
                        <p class="text-green-100 text-xs"><?php echo count($duyurular); ?> duyuru</p>
                    </div>
                </div>
                
                <!-- Yenile Butonu -->
                <div>
                    <button onclick="window.location.reload()" class="p-2 hover:bg-white/20 rounded-lg transition-colors" title="Yenile">
                        <i class="fas fa-sync-alt text-lg"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Ana İçerik -->
    <div class="mobile-content">
        <div class="px-4 pt-4">
            <!-- Duyurular Listesi -->
            <?php if (empty($duyurular)): ?>
                <div class="text-center py-16">
                    <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-red-100 mb-4">
                        <i class="fas fa-bullhorn text-red-700 text-2xl"></i>
                    </div>
                    <h3 class="text-base font-semibold text-gray-900 mb-1">Henüz duyuru yok</h3>
                    <p class="text-sm text-gray-600">Yeni duyurular burada görünücek</p>
                </div>
            <?php else: ?>
                <div class="space-y-2.5">
                    <?php foreach ($duyurular as $duyuru): ?>
                        <div class="announcement-card" onclick="showAnnouncementDetail(<?php echo $duyuru['id']; ?>)">
                            <div class="flex items-start gap-3">
                                <!-- Duyuru İkonu -->
                                <div class="w-12 h-12 rounded-lg bg-gradient-to-br from-red-600 to-red-700 flex items-center justify-center flex-shrink-0 shadow-sm">
                                    <i class="fas fa-bullhorn text-white text-lg"></i>
                                </div>
                                
                                <!-- Duyuru Bilgileri -->
                                <div class="flex-1 min-w-0">
                                    <h3 class="font-semibold text-gray-900 text-base mb-1 line-clamp-2">
                                        <?php echo htmlspecialchars($duyuru['baslik']); ?>
                                    </h3>
                                    
                                    <p class="text-sm text-gray-600 mb-3 line-clamp-2">
                                        <?php echo htmlspecialchars(substr($duyuru['icerik'], 0, 100)); ?>
                                        <?php if (strlen($duyuru['icerik']) > 100): ?>...<?php endif; ?>
                                    </p>
                                    
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-2">
                                            <div class="w-6 h-6 rounded-full bg-gradient-to-br from-blue-500 to-purple-500 flex items-center justify-center">
                                                <i class="fas fa-user text-white text-xs"></i>
                                            </div>
                                            <span class="text-xs text-gray-600">
                                                <?php echo htmlspecialchars($duyuru['ad'] . ' ' . $duyuru['soyad']); ?>
                                            </span>
                                        </div>
                                        
                                        <div class="text-xs text-gray-500">
                                            <i class="fas fa-clock mr-1"></i>
                                            <?php echo date('d.m.y H:i', strtotime($duyuru['olusturma_tarihi'])); ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Ok İkonu -->
                                <div class="text-gray-400">
                                    <i class="fas fa-chevron-right"></i>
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
            
            <!-- Duyurular (Aktif) -->
            <a href="duyurular_mobil" class="nav-item active">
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

    <!-- Duyuru Detay Modalı -->
    <div id="announcementDetailModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-end justify-center z-50">
        <div class="bg-white rounded-t-2xl w-full max-w-md max-h-[90vh] overflow-hidden modal-enter">
            <!-- Modal Header -->
            <div class="text-white px-6 py-4" style="background-color:#17a34a;">
                <div class="flex items-center justify-between">
                    <h3 id="modalAnnouncementTitle" class="text-lg font-bold">Duyuru Detayı</h3>
                    <button onclick="closeAnnouncementDetail()" class="p-2 hover:bg-red-500 rounded-lg transition-colors">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            
            <!-- Modal İçerik -->
            <div class="overflow-y-auto max-h-[calc(90vh-80px)]">
                <!-- Duyuru Bilgileri -->
                <div class="p-6">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-red-600 to-red-700 flex items-center justify-center">
                            <i class="fas fa-bullhorn text-white text-lg"></i>
                        </div>
                        <div>
                            <h4 id="modalDetailTitle" class="text-xl font-bold text-gray-900 mb-1">Duyuru Başlığı</h4>
                            <div class="flex items-center gap-2">
                                <div class="w-6 h-6 rounded-full bg-gradient-to-br from-blue-500 to-purple-500 flex items-center justify-center">
                                    <i class="fas fa-user text-white text-xs"></i>
                                </div>
                                <span id="modalAuthor" class="text-sm text-gray-600">Yayınlayan</span>
                                <span class="text-gray-400">•</span>
                                <span id="modalDate" class="text-sm text-gray-500">Tarih</span>
                            </div>
                        </div>
                    </div>
                    
                    <div id="modalContent" class="text-sm text-gray-700 leading-relaxed whitespace-pre-wrap">
                        Duyuru içeriği...
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        let currentAnnouncementId = null;
        
        // Duyuru detayını göster
        function showAnnouncementDetail(announcementId) {
            currentAnnouncementId = announcementId;
            
            // AJAX ile duyuru detaylarını getir
            fetch(`index.php?action=get_announcement&id=${announcementId}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        const announcement = data.announcement;
                        
                        // Modal bilgilerini doldur
                        document.getElementById('modalAnnouncementTitle').textContent = announcement.baslik;
                        document.getElementById('modalDetailTitle').textContent = announcement.baslik;
                        document.getElementById('modalAuthor').textContent = announcement.ad + ' ' + announcement.soyad;
                        document.getElementById('modalDate').textContent = new Date(announcement.olusturma_tarihi).toLocaleDateString('tr-TR', {
                            year: 'numeric',
                            month: 'long',
                            day: 'numeric',
                            hour: '2-digit',
                            minute: '2-digit'
                        });
                        document.getElementById('modalContent').textContent = announcement.icerik;
                        
                        // Modalı göster
                        document.getElementById('announcementDetailModal').classList.remove('hidden');
                    } else {
                        console.error('API Error:', data.message);
                        
                        // Session sorunu varsa login'e yönlendir
                        if (data.redirect === 'login') {
                            alert('Oturumunuz sonlanmış. Tekrar giriş yapmanız gerekiyor.');
                            window.location.href = 'login';
                            return;
                        }
                        
                        alert('Duyuru detayları yüklenirken hata oluştu: ' + (data.message || 'Bilinmeyen hata'));
                    }
                })
                .catch(error => {
                    console.error('Fetch Error:', error);
                    console.error('Announcement ID:', announcementId);
                    alert('Duyuru detayları yüklenirken hata oluştu: ' + error.message);
                });
        }
        
        // Modalı kapat
        function closeAnnouncementDetail() {
            document.getElementById('announcementDetailModal').classList.add('hidden');
            currentAnnouncementId = null;
        }
        
        // Modal dışına tıklanınca kapat
        document.getElementById('announcementDetailModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeAnnouncementDetail();
            }
        });
        
        // Sayfa yüklendiğinde sessionStorage'dan duyuru ID'si kontrol et
        document.addEventListener('DOMContentLoaded', function() {
            const openAnnouncementId = sessionStorage.getItem('openAnnouncementId');
            if (openAnnouncementId) {
                sessionStorage.removeItem('openAnnouncementId');
                setTimeout(() => {
                    showAnnouncementDetail(parseInt(openAnnouncementId));
                }, 500);
            }
        });
    </script>
</body>
</html>
