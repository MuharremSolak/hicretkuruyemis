<?php
/**
 * Bildirimler Sayfası - Fiyat Güncellemeleri
 */

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

require_once __DIR__ . '/../../../config/database.php';

$success = '';
$error = '';

// İşlemler
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'tumunu_oku':
            try {
                $stmt = $pdo->prepare("UPDATE bildirimler SET okundu = 1 WHERE okundu = 0");
                $stmt->execute();
                $success = "Tüm bildirimler okundu olarak işaretlendi!";
            } catch (PDOException $e) {
                $error = "Tümünü oku hatası: " . $e->getMessage();
            }
            break;

        case 'temizle':
            try {
                $stmt = $pdo->prepare("DELETE FROM bildirimler WHERE okundu = 1");
                $stmt->execute();
                $success = "Okunmuş bildirimler temizlendi!";
            } catch (PDOException $e) {
                $error = "Temizleme hatası: " . $e->getMessage();
            }
            break;

        case 'onayla':
            $bildirim_id = intval($_POST['bildirim_id'] ?? 0);
            if ($bildirim_id > 0) {
                try {
                    $stmt = $pdo->prepare("UPDATE bildirimler SET okundu = 1 WHERE id = ?");
                    $stmt->execute([$bildirim_id]);
                    $success = "Bildirim okundu olarak işaretlendi!";
                } catch (PDOException $e) {
                    $error = "Onaylama hatası: " . $e->getMessage();
                }
            }
            break;

        case 'reddet':
            $bildirim_id = intval($_POST['bildirim_id'] ?? 0);
            if ($bildirim_id > 0) {
                try {
                    // Bildirimi sil
                    $stmt = $pdo->prepare("DELETE FROM bildirimler WHERE id = ?");
                    $stmt->execute([$bildirim_id]);
                    $success = "Bildirim silindi!";
                } catch (PDOException $e) {
                    $error = "Silme hatası: " . $e->getMessage();
                }
            }
            break;

        case 'duzelt':
            $bildirim_id = intval($_POST['bildirim_id'] ?? 0);
            if ($bildirim_id > 0) {
                try {
                    // Bildirimi okundu olarak işaretle
                    $stmt = $pdo->prepare("UPDATE bildirimler SET okundu = 1 WHERE id = ?");
                    $stmt->execute([$bildirim_id]);
                    $success = "Bildirim okundu olarak işaretlendi!";
                } catch (PDOException $e) {
                    $error = "Düzeltme hatası: " . $e->getMessage();
                }
            }
            break;
    }
}

// Bildirimleri getir
try {
    $stmt = $pdo->query("
        SELECT
            b.*,
            u.ad as urun_ad,
            u.fiyat as guncel_fiyat,
            k.ad as olusturan_ad,
            k.soyad as olusturan_soyad
        FROM bildirimler b
        LEFT JOIN urunler u ON b.urun_id = u.id
        LEFT JOIN kullanicilar k ON b.degisen_kullanici_id = k.id
        ORDER BY b.okundu ASC, b.olusturma_tarihi DESC
    ");
    $bildirimler = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // İstatistikler
    $bekleyen = count(array_filter($bildirimler, fn($b) => $b['okundu'] === 0));
    $onaylanan = count(array_filter($bildirimler, fn($b) => $b['okundu'] === 1));
    $reddedilen = 0;

} catch (PDOException $e) {
    $error = "Bildirimler yüklenirken hata: " . $e->getMessage();
    $bildirimler = [];
    $bekleyen = 0;
    $onaylanan = 0;
    $reddedilen = 0;
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bildirimler - Hicret Kuruyemiş</title>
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
            header .flex.items-center.gap-3 {
                flex-wrap: wrap;
                gap: 0.5rem;
            }
        }
    </style>
</head>
<body class="bg-gray-50">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <main class="min-h-screen">
        <header class="bg-gradient-to-r from-white to-blue-50 border-b border-gray-200 sticky top-0 z-40 shadow-sm">
            <div class="px-4 sm:px-6 lg:px-12 py-4 sm:py-6">
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-gradient-to-br from-blue-500 to-cyan-600 rounded-xl flex items-center justify-center shadow-lg shadow-blue-500/30">
                            <i class="fas fa-bell text-white"></i>
                        </div>
                        <div>
                            <h1 class="text-xl sm:text-2xl font-bold text-gray-900">Bildirimler</h1>
                            <p class="text-gray-500 text-xs">Fiyat güncellemelerini kontrol edin</p>
                        </div>
                    </div>

                    <!-- İstatistikler ve Tümünü Oku Butonu -->
                    <div class="flex items-center gap-3">
                        <div class="px-4 py-2 bg-amber-100 rounded-xl border border-amber-200">
                            <span class="text-xs text-amber-600 font-medium">Bekleyen:</span>
                            <span class="text-sm font-bold text-amber-700 ml-1"><?php echo $bekleyen; ?></span>
                        </div>
                        <div class="px-4 py-2 bg-green-100 rounded-xl border border-green-200">
                            <span class="text-xs text-green-600 font-medium">Onaylanan:</span>
                            <span class="text-sm font-bold text-green-700 ml-1"><?php echo $onaylanan; ?></span>
                        </div>
                        <div class="px-4 py-2 bg-red-100 rounded-xl border border-red-200">
                            <span class="text-xs text-red-600 font-medium">Reddedilen:</span>
                            <span class="text-sm font-bold text-red-700 ml-1"><?php echo $reddedilen; ?></span>
                        </div>
                        <?php if ($bekleyen > 0): ?>
                            <form method="POST" class="ml-4">
                                <input type="hidden" name="action" value="tumunu_oku">
                                <button type="submit" class="px-4 py-2 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white rounded-xl font-semibold text-sm shadow-md hover:shadow-lg transition-all">
                                    <i class="fas fa-check-double mr-2"></i>Tümünü Oku
                                </button>
                            </form>
                        <?php endif; ?>
                        <?php if ($onaylanan > 0): ?>
                            <form method="POST" class="ml-2">
                                <input type="hidden" name="action" value="temizle">
                                <button type="submit" onclick="return confirm('Okunmuş tüm bildirimleri silmek istediğinize emin misiniz?')" class="px-4 py-2 bg-gradient-to-r from-red-600 to-rose-600 hover:from-red-700 hover:to-rose-700 text-white rounded-xl font-semibold text-sm shadow-md hover:shadow-lg transition-all">
                                    <i class="fas fa-trash mr-2"></i>Temizle
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </header>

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

            <!-- Bildirimler Listesi -->
            <div class="space-y-4">
                <?php if (empty($bildirimler)): ?>
                    <div class="bg-gradient-to-br from-white to-blue-50 rounded-2xl shadow-lg p-16 text-center border border-gray-200">
                        <div class="w-24 h-24 bg-gradient-to-br from-blue-100 to-cyan-100 rounded-full flex items-center justify-center mx-auto mb-6">
                            <i class="fas fa-bell-slash text-blue-500 text-4xl"></i>
                        </div>
                        <h3 class="text-2xl font-bold text-gray-800 mb-2">Henüz bildirim yok</h3>
                        <p class="text-gray-500 max-w-md mx-auto">Fiyat güncellemeleri yapıldığında burada görünecek</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($bildirimler as $bildirim): ?>
                        <?php
                        $durum_class = $bildirim['okundu'] === 0 
                            ? 'border-amber-300 bg-gradient-to-br from-white to-amber-50'
                            : 'border-green-300 bg-gradient-to-br from-white to-green-50';

                        $durum_badge = $bildirim['okundu'] === 0
                            ? '<span class="px-3 py-1 bg-amber-100 text-amber-700 rounded-lg text-xs font-semibold border border-amber-200"><i class="fas fa-clock mr-1"></i>Okunmadı</span>'
                            : '<span class="px-3 py-1 bg-green-100 text-green-700 rounded-lg text-xs font-semibold border border-green-200"><i class="fas fa-check mr-1"></i>Okundu</span>';
                        ?>

                        <div class="bg-white rounded-2xl shadow-lg border-2 <?php echo $durum_class; ?> overflow-hidden transition-all duration-300 hover:shadow-xl">
                            <div class="p-6">
                                <div class="flex items-start justify-between mb-4">
                                    <div class="flex-1">
                                        <div class="flex items-center gap-3 mb-2">
                                            <div class="w-8 h-8 bg-gradient-to-br from-blue-500 to-cyan-600 rounded-lg flex items-center justify-center shadow-md">
                                                <i class="fas fa-tag text-white text-sm"></i>
                                            </div>
                                            <h3 class="text-lg font-bold text-gray-900">
                                                <?php echo htmlspecialchars($bildirim['urun_ad'] ?? 'Bilinmeyen Ürün'); ?>
                                            </h3>
                                            <?php echo $durum_badge; ?>
                                        </div>

                                        <div class="ml-11 space-y-2">
                                            <div class="flex items-center gap-4 text-sm">
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-red-100 text-red-700 rounded-lg font-medium border border-red-200">
                                                    <i class="fas fa-arrow-down text-xs"></i>
                                                    Eski: <?php echo number_format($bildirim['eski_fiyat'], 2); ?>₺
                                                </span>
                                                <i class="fas fa-arrow-right text-gray-400"></i>
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-green-100 text-green-700 rounded-lg font-medium border border-green-200">
                                                    <i class="fas fa-arrow-up text-xs"></i>
                                                    Yeni: <?php echo number_format($bildirim['yeni_fiyat'], 2); ?>₺
                                                </span>
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-blue-100 text-blue-700 rounded-lg font-medium border border-blue-200">
                                                    <i class="fas fa-chart-line text-xs"></i>
                                                    Güncel: <?php echo number_format($bildirim['guncel_fiyat'], 2); ?>₺
                                                </span>
                                            </div>

                                            <div class="flex items-center gap-4 text-xs text-gray-500">
                                                <span>
                                                    <i class="fas fa-user mr-1"></i>
                                                    <?php echo htmlspecialchars($bildirim['olusturan_ad'] . ' ' . $bildirim['olusturan_soyad']); ?>
                                                </span>
                                                <span>
                                                    <i class="fas fa-clock mr-1"></i>
                                                    <?php echo date('d.m.Y H:i', strtotime($bildirim['olusturma_tarihi'])); ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- İşlem Butonları -->
                                <?php if ($bildirim['okundu'] === 0): ?>
                                    <div class="ml-11 mt-4 p-4 bg-gray-50 rounded-xl border border-gray-200">
                                        <div class="flex items-center gap-3">
                                            <!-- Okundu Olarak İşaretle -->
                                            <form method="POST" class="flex-1">
                                                <input type="hidden" name="action" value="onayla">
                                                <input type="hidden" name="bildirim_id" value="<?php echo $bildirim['id']; ?>">
                                                <button type="submit" class="w-full px-4 py-2.5 bg-gradient-to-r from-green-600 to-emerald-600 hover:from-green-700 hover:to-emerald-700 text-white rounded-xl font-semibold text-sm transition-all shadow-md hover:shadow-lg">
                                                    <i class="fas fa-check mr-2"></i>Okundu Olarak İşaretle
                                                </button>
                                            </form>

                                            <!-- Sil -->
                                            <form method="POST" class="flex-1" onsubmit="return confirm('Bu bildirimi silmek istediğinize emin misiniz?');">
                                                <input type="hidden" name="action" value="reddet">
                                                <input type="hidden" name="bildirim_id" value="<?php echo $bildirim['id']; ?>">
                                                <button type="submit" class="w-full px-4 py-2.5 bg-gradient-to-r from-red-600 to-pink-600 hover:from-red-700 hover:to-pink-700 text-white rounded-xl font-semibold text-sm transition-all shadow-md hover:shadow-lg">
                                                    <i class="fas fa-trash mr-2"></i>Sil
                                                </button>
                                            </form>
                                        </div>
                                    </div>

                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>
</body>
</html>
