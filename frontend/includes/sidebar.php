<?php
/**
 * Sidebar Component
 * Modern Dark Sidebar - Aktif menü göstergeli
 * Rol bazlı menü kontrolü
 */

// Kullanıcı rolünü al
$user_role = $_SESSION['user_role'] ?? 'kullanici';
$is_admin = ($user_role === 'admin');

// Aktif sayfayı belirle
$current_page = $_GET['page'] ?? 'anasayfa';
if (strpos($_SERVER['REQUEST_URI'], 'anasayfa') !== false || strpos($_SERVER['REQUEST_URI'], 'dashboard') !== false) {
    $current_page = 'anasayfa';
} elseif (strpos($_SERVER['REQUEST_URI'], 'kategoriler') !== false) {
    $current_page = 'kategoriler';
} elseif (strpos($_SERVER['REQUEST_URI'], 'urunler') !== false) {
    $current_page = 'urunler';
} elseif (strpos($_SERVER['REQUEST_URI'], 'duyurular') !== false) {
    $current_page = 'duyurular';
} elseif (strpos($_SERVER['REQUEST_URI'], 'kullanici_gruplari') !== false) {
    $current_page = 'kullanici_gruplari';
} elseif (strpos($_SERVER['REQUEST_URI'], 'kullanicilar') !== false) {
    $current_page = 'kullanicilar';
} elseif (strpos($_SERVER['REQUEST_URI'], 'ayarlar') !== false) {
    $current_page = 'ayarlar';
}

function getMenuClass($page, $current_page) {
    $baseClass = 'group relative flex items-center gap-3 rounded-2xl px-4 py-3 transition-all duration-300 overflow-hidden';
    if ($page === $current_page) {
        return $baseClass . ' bg-white/10 text-white shadow-lg shadow-black/10';
    }
    return $baseClass . ' text-slate-300 hover:text-white hover:bg-white/5 border border-white/5';
}

function getIconClass($page, $current_page) {
    $base = "fas w-5 text-center transition-colors duration-200";
    if ($page === $current_page) {
        return $base . " text-white drop-shadow";
    }
    return $base . " text-slate-400 group-hover:text-indigo-300";
}

function formatTurkishDate(): string {
    $date = new DateTime('now', new DateTimeZone('Europe/Istanbul'));
    if (class_exists('IntlDateFormatter')) {
        $formatter = new IntlDateFormatter(
            'tr_TR',
            IntlDateFormatter::NONE,
            IntlDateFormatter::NONE,
            'Europe/Istanbul',
            IntlDateFormatter::GREGORIAN,
            'd MMMM'
        );
        $formatted = $formatter->format($date);
        if ($formatted !== false) {
            return mb_convert_case($formatted, MB_CASE_TITLE, 'UTF-8');
        }
    }
    $aylar = ['Ocak','Şubat','Mart','Nisan','Mayıs','Haziran','Temmuz','Ağustos','Eylül','Ekim','Kasım','Aralık'];
    return $date->format('d') . ' ' . $aylar[(int)$date->format('n') - 1];
}

function renderMenuItem($href, $pageKey, $current_page, $icon, $label, $badge = '') {
    $isActive = $pageKey === $current_page;
    ?>
    <a href="<?php echo $href; ?>"
       class="<?php echo getMenuClass($pageKey, $current_page); ?>"
       <?php echo $isActive ? 'aria-current="page"' : ''; ?>>
        <span class="absolute inset-y-0 left-0 w-1 <?php echo $isActive ? 'bg-white/60' : 'bg-transparent group-hover:bg-white/20'; ?> rounded-tr-full rounded-br-full"></span>
        <div class="flex items-center justify-center rounded-xl w-8 h-8 <?php echo $isActive ? 'bg-white/15' : 'bg-white/5 group-hover:bg-white/10'; ?>">
            <i class="<?php echo getIconClass($pageKey, $current_page) . ' ' . $icon; ?>"></i>
        </div>
        <span class="text-[14px] font-medium tracking-tight"><?php echo $label; ?></span>
        <?php if ($badge): ?>
            <span class="ml-auto text-[10px] font-semibold px-2 py-0.5 rounded-full border border-white/20 bg-white/10">
                <?php echo $badge; ?>
            </span>
        <?php endif; ?>
    </a>
    <?php
}
?>

<aside id="sidebar" class="w-72 lg:w-80 fixed left-0 top-0 h-screen overflow-y-auto bg-[#040411] bg-gradient-to-b from-slate-900/95 via-slate-950/95 to-black/95 border-r border-white/5 shadow-2xl shadow-black/40 z-50 transform transition-transform duration-300 lg:translate-x-0 -translate-x-full backdrop-blur-xl rounded-tr-3xl rounded-br-3xl" style="font-family: 'Inter', 'Segoe UI', -apple-system, BlinkMacSystemFont, sans-serif; font-weight: 400; letter-spacing: -0.3px;">
    <!-- Header Bölümü -->
    <div class="p-6 border-b border-white/10 bg-gradient-to-b from-indigo-600/10 via-purple-600/5 to-transparent">
        <div class="mb-4">
            <h1 class="text-2xl font-bold text-white tracking-tight">Hicret Kuruyemiş</h1>
            <p class="text-sm text-slate-400 font-medium mt-1">Kuruyemiş Fiyat Yönetim Sistemi</p>
        </div>
        <div class="flex items-center gap-2 px-3 py-2.5 rounded-lg bg-white/5 border border-white/10">
            <i class="fas fa-calendar-alt text-indigo-400 text-sm"></i>
            <p class="text-sm text-slate-300 font-medium"><?php echo formatTurkishDate(); ?></p>
        </div>
    </div>


    <!-- Menü -->
    <nav role="navigation" aria-label="Ana menü" class="p-4 space-y-4">
        <div class="px-2">
            <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-[0.4em] mb-1.5">Genel</p>
        </div>
        <?php if ($is_admin): ?>
            <?php
                renderMenuItem('anasayfa', 'anasayfa', $current_page, 'fa-home', 'Anasayfa');
                renderMenuItem('kategoriler', 'kategoriler', $current_page, 'fa-th-large', 'Kategoriler');
            ?>
        <?php endif; ?>

        <?php
            $urunBadge = !$is_admin ? 'Göster' : '';
            renderMenuItem($is_admin ? 'urunler' : 'urunler_mobil', 'urunler', $current_page, 'fa-box', 'Ürünler', $urunBadge);
            renderMenuItem($is_admin ? 'duyurular' : 'duyurular_mobil', 'duyurular', $current_page, 'fa-bullhorn', 'Duyurular', !$is_admin ? 'Göster' : '');
        ?>

        <?php if ($is_admin): ?>
            <div class="px-2 pt-2">
                <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-[0.4em] mb-1.5">Yönetim</p>
            </div>
            <?php
                renderMenuItem('kullanici_gruplari', 'kullanici_gruplari', $current_page, 'fa-layer-group', 'Müşteri Grupları');
                renderMenuItem('kullanicilar', 'kullanicilar', $current_page, 'fa-users', 'Kullanıcılar');
                renderMenuItem('ayarlar', 'ayarlar', $current_page, 'fa-cog', 'Ayarlar');
            ?>
        <?php endif; ?>

        <?php if (!$is_admin): ?>
            <!-- Kullanıcı Bilgi Kartı -->
            <div class="mt-3 p-3 bg-blue-500/10 rounded-xl border border-blue-500/20">
                <div class="flex items-center gap-2 mb-1.5">
                    <i class="fas fa-info-circle text-blue-400 text-xs"></i>
                    <span class="text-[12px] font-semibold text-blue-300">Bilgilendirme</span>
                </div>
                <p class="text-[12px] text-gray-400 leading-relaxed">
                    Sadece ürün ve duyuruları görüntüleyebilirsiniz.
                </p>
            </div>
        <?php endif; ?>
    </nav>

    <!-- Kullanıcı Bilgisi & Çıkış - Sidebar Sonu -->
    <div class="absolute bottom-0 left-0 right-0 p-4 border-t border-white/5 bg-gradient-to-t from-black/60 via-black/40 to-transparent backdrop-blur-lg">
        <div class="flex items-center justify-between bg-white/5 rounded-xl px-3 py-2 border border-white/10 shadow-inner shadow-black/40">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 bg-gradient-to-br from-indigo-500 to-fuchsia-500 rounded-lg flex items-center justify-center text-white text-sm shadow-md shadow-indigo-900/40">
                    <i class="fas fa-user"></i>
                </div>
                <div>
                    <p class="text-white text-[14px] font-semibold leading-tight"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Kullanıcı'); ?></p>
                    <p class="text-slate-400 text-[12px]"><?php echo $is_admin ? 'Administrator' : 'Standart Kullanıcı'; ?></p>
                </div>
            </div>
            <a href="cikis" class="flex items-center gap-1.5 text-[12px] font-semibold text-rose-200 hover:text-white bg-rose-500/15 hover:bg-rose-500/30 rounded-lg px-3 py-2 transition-colors" title="Çıkış Yap">
                <i class="fas fa-sign-out-alt"></i>
                <span>Çıkış</span>
            </a>
        </div>
    </div>
</aside>

<!-- Mobil Overlay -->
<div id="sidebarOverlay" class="fixed inset-0 bg-black bg-opacity-50 z-40 lg:hidden hidden" onclick="toggleSidebar()"></div>

<!-- Mobil Menü Butonu -->
<button id="mobileMenuBtn" aria-label="Menüyü aç/kapat" aria-expanded="false" aria-controls="sidebar" class="lg:hidden fixed top-4 left-4 z-50 bg-indigo-600 hover:bg-indigo-700 text-white p-3 rounded-xl shadow-lg transition-colors" onclick="toggleSidebar()">
    <i class="fas fa-bars text-lg"></i>
</button>

<script>
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const btn = document.getElementById('mobileMenuBtn');
    const isOpen = !sidebar.classList.contains('-translate-x-full');
    
    if (isOpen) {
        sidebar.classList.add('-translate-x-full');
        overlay.classList.add('hidden');
        if (btn) btn.setAttribute('aria-expanded', 'false');
    } else {
        sidebar.classList.remove('-translate-x-full');
        overlay.classList.remove('hidden');
        if (btn) btn.setAttribute('aria-expanded', 'true');
    }
}

// Pencere boyutu değiştiğinde sidebar'ı otomatik kapat (mobilde)
window.addEventListener('resize', function() {
    if (window.innerWidth >= 1024) { // lg breakpoint
        document.getElementById('sidebar').classList.remove('-translate-x-full');
        document.getElementById('sidebarOverlay').classList.add('hidden');
    } else {
        document.getElementById('sidebar').classList.add('-translate-x-full');
        document.getElementById('sidebarOverlay').classList.add('hidden');
    }
});

window.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const sidebar = document.getElementById('sidebar');
        if (sidebar && !sidebar.classList.contains('-translate-x-full')) {
            toggleSidebar();
        }
    }
});
</script>

<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

    aside {
        scrollbar-width: thin;
        scrollbar-color: #374151 #111827;
        font-family: 'Inter', 'Segoe UI', -apple-system, BlinkMacSystemFont, sans-serif;
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
    }

    aside::-webkit-scrollbar {
        width: 6px;
    }

    aside::-webkit-scrollbar-track {
        background: #111827;
    }

    aside::-webkit-scrollbar-thumb {
        background: #374151;
        border-radius: 3px;
    }

    aside::-webkit-scrollbar-thumb:hover {
        background: #4b5563;
    }

    /* Yazı ağırlıkları optimizasyonu */
    aside h2 {
        font-weight: 600;
        letter-spacing: -0.4px;
    }

    aside p {
        font-weight: 400;
        letter-spacing: -0.2px;
    }

    aside .text-xs {
        font-weight: 500;
        letter-spacing: -0.1px;
    }

    aside .text-[14px] {
        font-weight: 500;
        letter-spacing: -0.3px;
    }

    aside .text-[12px] {
        font-weight: 400;
        letter-spacing: -0.1px;
    }

    aside .text-[11px] {
        font-weight: 500;
        letter-spacing: 0.1px;
    }

    aside .text-[10px] {
        font-weight: 500;
        letter-spacing: 0.2px;
    }

    @media (max-width: 1024px) {
        #sidebar {
            width: 15rem;
        }
        #sidebar nav .text-[13px] {
            font-size: 12px;
        }
        #sidebar nav .w-8.h-8 {
            width: 2.75rem;
            height: 2.75rem;
        }
    }
    
    @media (max-width: 640px) {
        #sidebar {
            width: 14rem;
        }
        #sidebar .p-5 {
            padding: 1rem;
        }
        #sidebar nav {
            padding: 0.75rem;
        }
        #sidebar nav .text-[13px] {
            font-size: 11px;
        }
        #sidebar .absolute.bottom-0 {
            padding: 0.75rem;
        }
        #mobileMenuBtn {
            top: 0.75rem;
            left: 0.75rem;
            padding: 0.625rem;
        }
    }
</style>
