<?php
/**
 * Dashboard Ana Sayfası
 * Sidebar ile birlikte ana dashboard sayfası
 */

// Session kontrolü
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

$user = $_SESSION['user'] ?? [];

// Veritabanı bağlantısı
require_once __DIR__ . '/../../config/database.php';

// Ana veriler
$stats = [
    'urunler' => 0,
    'kategoriler' => 0,
    'kullanicilar' => 0,
    'duyurular' => 0
];

try {
    // Ürün sayısı
    $stmt = $pdo->query("SELECT COUNT(*) as sayi FROM urunler WHERE aktif = 1");
    $stats['urunler'] = $stmt->fetch(PDO::FETCH_ASSOC)['sayi'] ?? 0;
    
    // Kategori sayısı
    $stmt = $pdo->query("SELECT COUNT(*) as sayi FROM kategoriler WHERE aktif = 1");
    $stats['kategoriler'] = $stmt->fetch(PDO::FETCH_ASSOC)['sayi'] ?? 0;
    
    // Kullanıcı sayısı
    $stmt = $pdo->query("SELECT COUNT(*) as sayi FROM kullanicilar WHERE aktif = 1");
    $stats['kullanicilar'] = $stmt->fetch(PDO::FETCH_ASSOC)['sayi'] ?? 0;
    
    // Duyuru sayısı
    $stmt = $pdo->query("SELECT COUNT(*) as sayi FROM duyurular WHERE aktif = 1");
    $stats['duyurular'] = $stmt->fetch(PDO::FETCH_ASSOC)['sayi'] ?? 0;
} catch (PDOException $e) {
    // Hata durumunda varsayılan değerler kullanılır
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Hicret Kuruyemiş</title>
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
                padding-top: 80px; /* Mobil menü butonu için yer */
            }
        }
        
        @media (max-width: 640px) {
            main {
                padding-top: 70px;
            }
            .px-6 {
                padding-left: 1rem;
                padding-right: 1rem;
            }
            .px-8 {
                padding-left: 1rem;
                padding-right: 1rem;
            }
            .py-10 {
                padding-top: 1.5rem;
                padding-bottom: 1.5rem;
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
<body class="bg-gradient-to-br from-slate-100 via-white to-slate-50 min-h-screen">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="min-h-screen py-6">
        <div class="w-full px-6 lg:px-12 space-y-10">
            <section class="bg-gradient-to-br from-slate-50 to-slate-100 border border-slate-200 rounded-3xl shadow-2xl px-4 sm:px-6 lg:px-8 py-6 sm:py-8 lg:py-10 text-gray-900 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6 lg:gap-10">
                <div class="space-y-5 max-w-2xl">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold text-indigo-600 bg-indigo-50">Yönetim Paneli</span>
                    <div>
                        <h1 class="text-2xl sm:text-3xl md:text-4xl font-extrabold mb-2 text-slate-900 tracking-tight">Hoş geldiniz, <span class="text-indigo-600"><?php
                        $ad = $_SESSION['user_ad'] ?? '';
                        $soyad = $_SESSION['user_soyad'] ?? '';
                        $isim = trim($ad . ' ' . $soyad);
                        if ($isim === '') {
                            $isim = $_SESSION['user_name'] ?? 'Kullanıcı';
                        }
                        echo htmlspecialchars($isim);
                        ?></span></h1>
                        <p class="text-gray-500 text-sm sm:text-base">Kurumsal veri yönetim panelinizde tüm operasyonların anlık durumunu görüntüleyebilir ve hızlı aksiyon alabilirsiniz.</p>
                    </div>
                </div>
                <div class="w-full max-w-sm lg:text-right">
                    <div class="bg-slate-900 text-white rounded-2xl px-4 sm:px-6 py-4 sm:py-5 shadow-xl border border-slate-800">
                        <p class="text-xs uppercase tracking-[0.2em] text-slate-300 mb-2">Anlık Durum</p>
                        <div class="text-2xl sm:text-3xl font-semibold mb-2" id="current-time">--:--:--</div>
                        <div class="text-xs sm:text-sm text-slate-300" id="current-date">Yükleniyor...</div>
                    </div>
                </div>
            </section>

            <!-- Content -->
            <section class="space-y-12">
                <!-- Stats Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    <?php
                        $statCards = [
                            ['label' => 'Ürünler', 'value' => $stats['urunler'], 'desc' => 'Toplam aktif ürün', 'icon' => 'fa-box', 'color' => 'from-indigo-500/20 via-indigo-500/10 to-transparent', 'accent' => 'text-indigo-600'],
                            ['label' => 'Kategoriler', 'value' => $stats['kategoriler'], 'desc' => 'Yönetilen kategori', 'icon' => 'fa-layer-group', 'color' => 'from-blue-500/20 via-blue-500/10 to-transparent', 'accent' => 'text-blue-600'],
                            ['label' => 'Duyurular', 'value' => $stats['duyurular'], 'desc' => 'Aktif duyuru', 'icon' => 'fa-bullhorn', 'color' => 'from-purple-500/20 via-purple-500/10 to-transparent', 'accent' => 'text-purple-600'],
                            ['label' => 'Kullanıcılar', 'value' => $stats['kullanicilar'], 'desc' => 'Sistemdeki kullanıcı', 'icon' => 'fa-users', 'color' => 'from-emerald-500/20 via-emerald-500/10 to-transparent', 'accent' => 'text-emerald-600'],
                        ];
                    ?>
                    <?php foreach ($statCards as $card): ?>
                        <div class="group relative overflow-hidden rounded-2xl bg-gradient-to-br from-slate-50 to-white shadow-xl border border-slate-200 p-6 transition duration-300 hover:-translate-y-1 hover:shadow-2xl">
                            <div class="absolute inset-0 bg-gradient-to-br <?php echo $card['color']; ?> opacity-0 group-hover:opacity-100 transition"></div>
                            <div class="relative flex items-center justify-between">
                                <div>
                                    <p class="text-xs uppercase tracking-[0.2em] text-slate-500 mb-2">Genel Durum</p>
                                    <h3 class="text-lg font-semibold text-slate-900"><?php echo $card['label']; ?></h3>
                                </div>
                                <div class="w-12 h-12 rounded-xl bg-slate-200 flex items-center justify-center text-slate-600">
                                    <i class="fas <?php echo $card['icon']; ?>"></i>
                                </div>
                            </div>
                            <p class="mt-6 text-4xl font-black tracking-tight <?php echo $card['accent']; ?>"><?php echo $card['value']; ?></p>
                            <p class="text-sm text-slate-600 mt-1"><?php echo $card['desc']; ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php
// Son güncellenen fiyatlar (en güncel 5 fiyat değişikliği)
$sonFiyatlar = [];
try {
    $stmt = $pdo->query("SELECT u.ad AS urun_adi, f.yeni_fiyat, f.degisim_tarihi FROM urun_fiyat_gecmisi f JOIN urunler u ON f.urun_id = u.id WHERE u.aktif = 1 ORDER BY f.degisim_tarihi DESC LIMIT 5");
    $sonFiyatlar = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $sonFiyatlar = [];
}
// Son eklenen ürünler (en yeni 5 ürün)
$sonUrunler = [];
try {
    $stmt = $pdo->query("SELECT ad, fiyat, olusturma_tarihi FROM urunler WHERE aktif = 1 ORDER BY olusturma_tarihi DESC LIMIT 5");
    $sonUrunler = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $sonUrunler = [];
}
?>
                <div class="grid grid-cols-1 xl:grid-cols-2 gap-8">
                    <div class="bg-gradient-to-br from-slate-50 to-white rounded-3xl border border-slate-200 shadow-xl p-4 sm:p-6 lg:p-7">
                        <div class="flex items-center gap-3 mb-6">
                            <div class="w-11 h-11 rounded-2xl bg-indigo-600/10 text-indigo-600 flex items-center justify-center">
                                <i class="fas fa-tags"></i>
                            </div>
                            <div>
                                <h3 class="text-lg sm:text-xl font-bold text-slate-900">Son Güncellenen Fiyatlar</h3>
                                <p class="text-xs sm:text-sm text-slate-400">En güncel 5 fiyat değişikliği</p>
                            </div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="text-left text-slate-400 text-xs uppercase tracking-wide">
                                        <th class="py-3">Ürün</th>
                                        <th class="py-3 text-center">Yeni Fiyat</th>
                                        <th class="py-3 text-right">Tarih</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <?php if (isset($e) && !empty($e)): ?>
                                        <tr><td colspan="3" class="py-4 text-red-500 font-semibold"><?php echo htmlspecialchars($e); ?></td></tr>
                                    <?php elseif (empty($sonFiyatlar)): ?>
                                        <tr><td colspan="3" class="py-4 text-slate-400">Kayıt yok.</td></tr>
                                    <?php else: foreach ($sonFiyatlar as $fiyat): ?>
                                        <tr class="hover:bg-indigo-50/50">
                                            <td class="py-3 font-medium text-slate-700">
                                                <span class="block truncate"><?php echo htmlspecialchars($fiyat['urun_adi']); ?></span>
                                            </td>
                                            <td class="py-3 text-center font-semibold text-indigo-600"><?php echo number_format($fiyat['yeni_fiyat'], 2); ?> ₺</td>
                                            <td class="py-3 text-right text-xs text-slate-400"><?php echo date('d.m.Y H:i', strtotime($fiyat['degisim_tarihi'])); ?></td>
                                        </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="bg-gradient-to-br from-slate-50 to-white rounded-3xl border border-slate-200 shadow-xl p-4 sm:p-6 lg:p-7">
                        <div class="flex items-center gap-3 mb-6">
                            <div class="w-11 h-11 rounded-2xl bg-emerald-600/10 text-emerald-600 flex items-center justify-center">
                                <i class="fas fa-plus"></i>
                            </div>
                            <div>
                                <h3 class="text-lg sm:text-xl font-bold text-slate-900">Son Eklenen Ürünler</h3>
                                <p class="text-xs sm:text-sm text-slate-400">En yeni 5 ürün kaydı</p>
                            </div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="text-left text-slate-400 text-xs uppercase tracking-wide">
                                        <th class="py-3">Ürün</th>
                                        <th class="py-3 text-center">Fiyat</th>
                                        <th class="py-3 text-right">Eklenme Tarihi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <?php if (empty($sonUrunler)): ?>
                                        <tr><td colspan="3" class="py-4 text-slate-400">Kayıt yok.</td></tr>
                                    <?php else: foreach ($sonUrunler as $urun): ?>
                                        <tr class="hover:bg-emerald-50/50">
                                            <td class="py-3 font-medium text-slate-700">
                                                <span class="block truncate"><?php echo htmlspecialchars($urun['ad']); ?></span>
                                            </td>
                                            <td class="py-3 text-center font-semibold text-emerald-600"><?php echo number_format($urun['fiyat'], 2); ?> ₺</td>
                                            <td class="py-3 text-right text-xs text-slate-400"><?php echo date('d.m.Y H:i', strtotime($urun['olusturma_tarihi'])); ?></td>
                                        </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <!-- Saat ve Tarih JavaScript -->
    <script>
        function updateDateTime() {
            const now = new Date();
            
            // Saat formatı
            const timeOptions = {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false
            };
            
            // Tarih formatı
            const dateOptions = {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            };
            
            const timeString = now.toLocaleTimeString('tr-TR', timeOptions);
            const dateString = now.toLocaleDateString('tr-TR', dateOptions);
            
            document.getElementById('current-time').textContent = timeString;
            document.getElementById('current-date').textContent = dateString;
        }
        
        // Sayfa yüklendiğinde ve her saniye güncelle
        updateDateTime();
        setInterval(updateDateTime, 1000);
    </script>
</body>
</html>
