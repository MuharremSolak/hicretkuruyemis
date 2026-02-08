<?php
// Hata raporlamayı aç (geliştirme aşamasında)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Composer autoload (3rd party libs)
$composerAutoload = __DIR__ . '/vendor/autoload.php';
if (file_exists($composerAutoload)) {
    require_once $composerAutoload;
}

// Session başlat
session_start();

// "Beni hatırla" ile otomatik giriş (session yoksa cookie'den geri yükle)
if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_user_id'])) {
    $rememberUserId = (int)$_COOKIE['remember_user_id'];
    if ($rememberUserId > 0) {
        try {
            require_once 'config/database.php';
            $db = new Database();
            $conn = $db->getConnection();

            $stmt = $conn->prepare("SELECT id, ad, email, rol FROM kullanicilar WHERE id = ? AND aktif = 1 LIMIT 1");
            $stmt->bind_param('i', $rememberUserId);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result ? $result->fetch_assoc() : null;

            if ($user) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['ad'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['rol'] ?? 'kullanici';
            }
            $stmt->close();
        } catch (Exception $e) {
            // Otomatik giriş başarısız olursa sessizce devam et
        }
    }
}

// Autoloader (basit bir sürüm)
function autoload($className) {
    $paths = [
        'controllers/' . $className . '.php',
        'models/' . $className . '.php',
        'config/' . $className . '.php'
    ];
    
    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
}

spl_autoload_register('autoload');

if (!class_exists('TelegramService') && file_exists(__DIR__ . '/services/TelegramService.php')) {
    require_once __DIR__ . '/services/TelegramService.php';
}

if (!isset($pdo)) {
    require_once __DIR__ . '/config/database.php';
}

// Router - URL gizlemeli routing sistemi
$page = $_GET['page'] ?? 'login';
$action = $_GET['action'] ?? null;

if ($action === 'products_pdf') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    try {
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            echo 'Session yok';
            exit;
        }
        require_once __DIR__ . '/config/database.php';

        $kategori_id = isset($_GET['kategori_id']) ? (int)$_GET['kategori_id'] : 0;

        // Kullanıcının grubuna göre fiyat hesapla (mobil ürünler sayfası ile aynı mantık)
        $user_group_markup = 0.0;
        $user_id = $_SESSION['user_id'] ?? null;
        if ($user_id) {
            try {
                $gstmt = $pdo->prepare("SELECT kg.fiyat_artisi FROM kullanicilar k LEFT JOIN kullanici_gruplari kg ON k.grup_id = kg.id WHERE k.id = ?");
                $gstmt->execute([$user_id]);
                $g = $gstmt->fetch(PDO::FETCH_ASSOC);
                if ($g) {
                    $user_group_markup = floatval($g['fiyat_artisi'] ?? 0);
                }
            } catch (Exception $e) {
                $user_group_markup = 0.0;
            }
        }

        if (!class_exists('Dompdf\\Dompdf')) {
            http_response_code(500);
            echo 'PDF kütüphanesi bulunamadı';
            exit;
        }

        if ($kategori_id > 0) {
            $stmt = $pdo->prepare("SELECT u.sira_no, u.id, COALESCE(k.ad, '') AS kategori, u.ad AS urun, u.fiyat AS fiyat FROM urunler u LEFT JOIN kategoriler k ON u.kategori_id = k.id WHERE u.aktif = 1 AND u.kategori_id = ? ORDER BY u.sira_no ASC, u.ad ASC");
            $stmt->execute([$kategori_id]);
        } else {
            $stmt = $pdo->query("SELECT u.sira_no, u.id, COALESCE(k.ad, '') AS kategori, u.ad AS urun, u.fiyat AS fiyat FROM urunler u LEFT JOIN kategoriler k ON u.kategori_id = k.id WHERE u.aktif = 1 ORDER BY u.sira_no ASC, u.ad ASC");
        }
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $html = '<!doctype html><html><head><meta charset="utf-8">'
            . '<style>'
            . 'body{font-family:DejaVu Sans, sans-serif;font-size:10px;}'
            . 'table{width:100%;border-collapse:collapse;}'
            . 'th,td{border:1px solid #000;padding:4px 6px;}'
            . 'th{background:#f2f2f2;text-align:left;}'
            . '</style></head><body>'
            . '<table>'
            . '<thead><tr>'
            . '<th>Sıra No</th><th>Kategori</th><th>Ürünler</th><th>Fiyat</th><th>Sütun 1</th>'
            . '</tr></thead><tbody>';

        foreach ($rows as $r) {
            $id = (int)($r['sira_no'] ?? 0);
            $kategori = htmlspecialchars((string)($r['kategori'] ?? ''), ENT_QUOTES, 'UTF-8');
            $urun = htmlspecialchars((string)($r['urun'] ?? ''), ENT_QUOTES, 'UTF-8');
            $base_fiyat = (float)($r['fiyat'] ?? 0);
            $grouped_fiyat = $base_fiyat + $user_group_markup;
            $fiyat = number_format($grouped_fiyat, 2, '.', '');
            $html .= '<tr>'
                . '<td>' . $id . '</td>'
                . '<td>' . $kategori . '</td>'
                . '<td>' . $urun . '</td>'
                . '<td>' . $fiyat . '</td>'
                . '<td></td>'
                . '</tr>';
        }
        $html .= '</tbody></table></body></html>';

        $dompdf = new \Dompdf\Dompdf([
            'isRemoteEnabled' => false,
            'isHtml5ParserEnabled' => true,
        ]);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->render();

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="urunler.pdf"');
        echo $dompdf->output();
    } catch (Exception $e) {
        http_response_code(500);
        echo 'Hata: ' . $e->getMessage();
    }
    exit;
}

if ($action === 'update_product') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    header('Content-Type: application/json');

    try {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Session yok']);
            exit;
        }

        $user_role = $_SESSION['user_role'] ?? 'kullanici';
        $allowed_roles = ['admin', 'fiyat_editoru'];
        if (!in_array($user_role, $allowed_roles, true)) {
            echo json_encode(['success' => false, 'message' => 'Ürün güncelleme yetkiniz yok']);
            exit;
        }

        require_once __DIR__ . '/config/database.php';

        $product_id = intval($_POST['id'] ?? 0);
        $ad = trim($_POST['ad'] ?? '');
        $kategori_id = intval($_POST['kategori_id'] ?? 0);
        $fiyat = floatval($_POST['fiyat'] ?? 0);
        $satin_alma_fiyati = floatval($_POST['satin_alma_fiyati'] ?? 0);
        $stok = intval($_POST['stok'] ?? 0);
        $barkod = trim($_POST['barkod'] ?? '');
        $aciklama = trim($_POST['aciklama'] ?? '');

        if ($product_id <= 0 || $ad === '' || $kategori_id <= 0 || $fiyat < 0) {
            echo json_encode(['success' => false, 'message' => 'Gerekli alanlar eksik']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT id, ad, fiyat, resim FROM urunler WHERE id = ? AND aktif = 1");
        $stmt->execute([$product_id]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$existing) {
            echo json_encode(['success' => false, 'message' => 'Ürün bulunamadı']);
            exit;
        }

        $old_price = (float) ($existing['fiyat'] ?? 0);
        $old_image_path = $existing['resim'] ?? null;
        $new_image_path = $old_image_path;

        // Resim yükleme (opsiyonel)
        if (isset($_FILES['resim']) && $_FILES['resim']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = __DIR__ . '/images/urunler/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }

            $file_extension = strtolower(pathinfo($_FILES['resim']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

            if (in_array($file_extension, $allowed_extensions, true)) {
                $file_name = uniqid('', true) . '.' . $file_extension;
                $file_path = $upload_dir . $file_name;

                if (move_uploaded_file($_FILES['resim']['tmp_name'], $file_path)) {
                    if (!empty($old_image_path) && file_exists(__DIR__ . '/' . $old_image_path)) {
                        @unlink(__DIR__ . '/' . $old_image_path);
                    }
                    $new_image_path = 'images/urunler/' . $file_name;
                }
            }
        }

        $price_unchanged = abs($old_price - $fiyat) < 0.0001;

        $pdo->beginTransaction();

        $updateStmt = $pdo->prepare("UPDATE urunler SET ad = ?, kategori_id = ?, fiyat = ?, satin_alma_fiyati = ?, stok = ?, barkod = ?, aciklama = ?, resim = ?, guncelleme_tarihi = NOW() WHERE id = ?");
        $updateStmt->execute([$ad, $kategori_id, $fiyat, $satin_alma_fiyati, $stok, $barkod, $aciklama, $new_image_path, $product_id]);

        if (!$price_unchanged) {
            $historyStmt = $pdo->prepare("
                INSERT INTO urun_fiyat_gecmisi (urun_id, eski_fiyat, yeni_fiyat, degistiren_kullanici_id, aciklama)
                VALUES (?, ?, ?, ?, ?)
            ");
            $historyStmt->execute([$product_id, $old_price, $fiyat, $_SESSION['user_id'], 'Mobil ürün düzenleme']);
        }

        $pdo->commit();

        $stmt = $pdo->prepare("SELECT u.*, k.ad as kategori_ad FROM urunler u LEFT JOIN kategoriler k ON u.kategori_id = k.id WHERE u.id = ?");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!empty($product['resim']) && !file_exists(__DIR__ . '/' . $product['resim'])) {
            $product['resim'] = null;
        }

        echo json_encode([
            'success' => true,
            'message' => 'Ürün güncellendi',
            'product' => $product
        ]);
    } catch (Exception $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(['success' => false, 'message' => 'Hata: ' . $e->getMessage()]);
    }
    exit;
}

if ($action === 'get_announcement') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    header('Content-Type: application/json');
    
    try {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Session yok']);
            exit;
        }
        
        require_once __DIR__ . '/config/database.php';
        
        $announcement_id = intval($_GET['id'] ?? 0);
        if ($announcement_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Geçersiz ID']);
            exit;
        }
        
        $stmt = $pdo->prepare("SELECT * FROM duyurular WHERE id = ? AND aktif = 1");
        $stmt->execute([$announcement_id]);
        $announcement = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$announcement) {
            echo json_encode(['success' => false, 'message' => 'Duyuru bulunamadı']);
            exit;
        }
        
        // Kullanıcı bilgisi
        $stmt = $pdo->prepare("SELECT ad, soyad FROM kullanicilar WHERE id = ?");
        $stmt->execute([$announcement['yayinlayan_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $announcement['ad'] = $user['ad'] ?? 'Bilinmeyen';
        $announcement['soyad'] = $user['soyad'] ?? 'Kullanıcı';
        
        echo json_encode(['success' => true, 'announcement' => $announcement]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Hata: ' . $e->getMessage()]);
    }
    exit;
}

if ($action === 'list_announcements') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    header('Content-Type: application/json');

    try {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Session yok']);
            exit;
        }
        $user_role = $_SESSION['user_role'] ?? 'kullanici';
        $allowed_roles = ['admin', 'fiyat_editoru'];
        if (!in_array($user_role, $allowed_roles, true)) {
            echo json_encode(['success' => false, 'message' => 'Yetkiniz yok']);
            exit;
        }

        require_once __DIR__ . '/config/database.php';

        $stmt = $pdo->query("SELECT d.id, d.baslik, d.icerik, d.yayinlayan_id, d.olusturma_tarihi, d.aktif, k.ad, k.soyad FROM duyurular d JOIN kullanicilar k ON d.yayinlayan_id = k.id WHERE d.aktif = 1 ORDER BY d.olusturma_tarihi DESC");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $rows]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Hata: ' . $e->getMessage()]);
    }
    exit;
}

if ($action === 'add_announcement') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    header('Content-Type: application/json');

    try {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Session yok']);
            exit;
        }
        $user_role = $_SESSION['user_role'] ?? 'kullanici';
        $allowed_roles = ['admin', 'fiyat_editoru'];
        if (!in_array($user_role, $allowed_roles, true)) {
            echo json_encode(['success' => false, 'message' => 'Yetkiniz yok']);
            exit;
        }

        require_once __DIR__ . '/config/database.php';

        $baslik = trim($_POST['baslik'] ?? '');
        $icerik = trim($_POST['icerik'] ?? '');
        if ($baslik === '' || $icerik === '') {
            echo json_encode(['success' => false, 'message' => 'Başlık ve içerik zorunlu']);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO duyurular (baslik, icerik, yayinlayan_id, olusturma_tarihi, aktif) VALUES (?, ?, ?, NOW(), 1)");
        $stmt->execute([$baslik, $icerik, $_SESSION['user_id']]);
        echo json_encode(['success' => true, 'message' => 'Duyuru eklendi']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Hata: ' . $e->getMessage()]);
    }
    exit;
}

if ($action === 'update_announcement') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    header('Content-Type: application/json');

    try {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Session yok']);
            exit;
        }
        $user_role = $_SESSION['user_role'] ?? 'kullanici';
        $allowed_roles = ['admin', 'fiyat_editoru'];
        if (!in_array($user_role, $allowed_roles, true)) {
            echo json_encode(['success' => false, 'message' => 'Yetkiniz yok']);
            exit;
        }

        require_once __DIR__ . '/config/database.php';

        $id = intval($_POST['id'] ?? 0);
        $baslik = trim($_POST['baslik'] ?? '');
        $icerik = trim($_POST['icerik'] ?? '');
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Geçersiz ID']);
            exit;
        }
        if ($baslik === '' || $icerik === '') {
            echo json_encode(['success' => false, 'message' => 'Başlık ve içerik zorunlu']);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE duyurular SET baslik = ?, icerik = ? WHERE id = ? AND aktif = 1");
        $stmt->execute([$baslik, $icerik, $id]);
        echo json_encode(['success' => true, 'message' => 'Duyuru güncellendi']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Hata: ' . $e->getMessage()]);
    }
    exit;
}

if ($action === 'delete_announcement') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    header('Content-Type: application/json');

    try {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Session yok']);
            exit;
        }
        $user_role = $_SESSION['user_role'] ?? 'kullanici';
        $allowed_roles = ['admin', 'fiyat_editoru'];
        if (!in_array($user_role, $allowed_roles, true)) {
            echo json_encode(['success' => false, 'message' => 'Yetkiniz yok']);
            exit;
        }

        require_once __DIR__ . '/config/database.php';

        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Geçersiz ID']);
            exit;
        }
        $stmt = $pdo->prepare("UPDATE duyurular SET aktif = 0 WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Duyuru silindi']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Hata: ' . $e->getMessage()]);
    }
    exit;
}

if ($action === 'get_product') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    header('Content-Type: application/json');
    
    try {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Session yok']);
            exit;
        }
        
        require_once __DIR__ . '/config/database.php';
        
        $product_id = intval($_GET['id'] ?? 0);
        if ($product_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Geçersiz ID']);
            exit;
        }
        
        $stmt = $pdo->prepare("SELECT u.*, k.ad as kategori_ad FROM urunler u LEFT JOIN kategoriler k ON u.kategori_id = k.id WHERE u.id = ? AND u.aktif = 1");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$product) {
            echo json_encode(['success' => false, 'message' => 'Ürün bulunamadı']);
            exit;
        }
        
        // Resim kontrolü
        if (!empty($product['resim']) && file_exists(__DIR__ . '/' . $product['resim'])) {
            $product['resim'] = $product['resim'];
        } else {
            $product['resim'] = null;
        }
        
        // Satın alma fiyatı kontrolü
        if (!isset($product['satin_alma_fiyati'])) {
            $product['satin_alma_fiyati'] = 0;
        }
        
        echo json_encode(['success' => true, 'product' => $product]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Hata: ' . $e->getMessage()]);
    }
    exit;
}

if ($action === 'get_price_history') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    header('Content-Type: application/json');
    
    try {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Session yok']);
            exit;
        }
        
        require_once __DIR__ . '/config/database.php';
        
        $product_id = intval($_GET['id'] ?? 0);
        if ($product_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Geçersiz ID']);
            exit;
        }
        
        $stmt = $pdo->prepare("SELECT fg.*, CONCAT(k.ad, ' ', k.soyad) as kullanici_ad FROM urun_fiyat_gecmisi fg LEFT JOIN kullanicilar k ON fg.degistiren_kullanici_id = k.id WHERE fg.urun_id = ? ORDER BY fg.degisim_tarihi DESC LIMIT 10");
        $stmt->execute([$product_id]);
        $history = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'history' => $history]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Hata: ' . $e->getMessage()]);
    }
    exit;
}

if ($action === 'update_price' || $action === 'update_product_price') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Hataları JSON olarak döndür
    set_error_handler(function($errno, $errstr, $errfile, $errline) {
        header('Content-Type: application/json', true);
        echo json_encode(['success' => false, 'message' => 'PHP Hatası: ' . $errstr . ' (' . $errfile . ':' . $errline . ')']);
        exit;
    });
    
    header('Content-Type: application/json');
    
    try {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Geçersiz istek yöntemi']);
            exit;
        }
        
        if (!isset($_SESSION['user_id'])) {
            error_log('update_price: Session yok');
            echo json_encode(['success' => false, 'message' => 'Session yok']);
            exit;
        }
        
        $user_role = $_SESSION['user_role'] ?? 'kullanici';
        $allowed_roles = ['admin', 'fiyat_editoru'];
        if (!in_array($user_role, $allowed_roles, true)) {
            error_log('update_price: Yetkisiz erişim - Rol: ' . $user_role);
            echo json_encode(['success' => false, 'message' => 'Fiyat güncelleme yetkiniz yok']);
            exit;
        }
        
        require_once __DIR__ . '/config/database.php';

        $jsonData = null;
        if (empty($_POST)) {
            $rawInput = file_get_contents('php://input');
            error_log('update_price: Raw input: ' . $rawInput);
            $jsonData = json_decode($rawInput, true);
            error_log('update_price: JSON data: ' . json_encode($jsonData));
        }

        $product_id = intval($_POST['id'] ?? ($jsonData['id'] ?? 0));
        $new_price = isset($_POST['fiyat']) ? floatval($_POST['fiyat']) : (isset($jsonData['fiyat']) ? floatval($jsonData['fiyat']) : null);
        $new_name_raw = $_POST['ad'] ?? ($jsonData['ad'] ?? null);
        $new_name = is_string($new_name_raw) ? trim($new_name_raw) : '';
        $description = trim($_POST['aciklama'] ?? ($jsonData['aciklama'] ?? 'Mobil fiyat güncelleme'));
        error_log('update_price: Product ID: ' . $product_id . ', New Price: ' . $new_price);
        
        if ($product_id <= 0 || $new_price === null) {
            echo json_encode(['success' => false, 'message' => 'Geçersiz ürün veya fiyat']);
            exit;
        }
        
        if ($new_price < 0) {
            echo json_encode(['success' => false, 'message' => 'Fiyat negatif olamaz']);
            exit;
        }
        
        $stmt = $pdo->prepare("SELECT fiyat, resim, ad FROM urunler WHERE id = ? AND aktif = 1");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$product) {
            echo json_encode(['success' => false, 'message' => 'Ürün bulunamadı']);
            exit;
        }
        
        $old_price = (float) $product['fiyat'];
        $old_name = $product['ad'] ?? '';
        $name_unchanged = ($new_name === '' || $new_name === $old_name);
        $old_image_path = $product['resim'] ?? null;
        $new_image_path = $old_image_path;
        // Resim yükleme (opsiyonel)
        if (isset($_FILES['resim']) && $_FILES['resim']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = __DIR__ . '/images/urunler/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }

            $file_extension = strtolower(pathinfo($_FILES['resim']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

            if (in_array($file_extension, $allowed_extensions, true)) {
                $file_name = uniqid('', true) . '.' . $file_extension;
                $file_path = $upload_dir . $file_name;

                if (move_uploaded_file($_FILES['resim']['tmp_name'], $file_path)) {
                    if (!empty($old_image_path) && file_exists(__DIR__ . '/' . $old_image_path)) {
                        @unlink(__DIR__ . '/' . $old_image_path);
                    }
                    $new_image_path = 'images/urunler/' . $file_name;
                }
            }
        }

        $price_unchanged = abs($old_price - $new_price) < 0.0001;
        $image_unchanged = ($new_image_path === $old_image_path);
        if ($price_unchanged && $image_unchanged && $name_unchanged) {
            echo json_encode([
                'success' => true,
                'message' => 'Fiyat zaten güncel',
                'product' => ['id' => $product_id, 'fiyat' => $new_price, 'resim' => $new_image_path, 'ad' => $old_name]
            ]);
            exit;
        }
        
        $pdo->beginTransaction();

        if ($new_name !== '' && !$name_unchanged) {
            $updateStmt = $pdo->prepare("UPDATE urunler SET ad = ?, fiyat = ?, resim = ?, guncelleme_tarihi = NOW() WHERE id = ?");
            $updateStmt->execute([$new_name, $new_price, $new_image_path, $product_id]);
        } else {
            $updateStmt = $pdo->prepare("UPDATE urunler SET fiyat = ?, resim = ?, guncelleme_tarihi = NOW() WHERE id = ?");
            $updateStmt->execute([$new_price, $new_image_path, $product_id]);
        }

        if (!$price_unchanged) {
            $historyStmt = $pdo->prepare("
                INSERT INTO urun_fiyat_gecmisi (urun_id, eski_fiyat, yeni_fiyat, degistiren_kullanici_id, aciklama)
                VALUES (?, ?, ?, ?, ?)
            ");
            $historyStmt->execute([$product_id, $old_price, $new_price, $_SESSION['user_id'], $description ?: 'Mobil fiyat güncelleme']);
        }
        
        // Ürün adını getir (telegram bildirimi için)
        $productStmt = $pdo->prepare("SELECT ad FROM urunler WHERE id = ?");
        $productStmt->execute([$product_id]);
        $productData = $productStmt->fetch(PDO::FETCH_ASSOC);
        $productName = $productData['ad'] ?? 'Ürün';
        
        $pdo->commit();
        
        // Telegram bildirimi gönder
        try {
            if (class_exists('TelegramService')) {
                $telegramService = new TelegramService($pdo);
                $kullanici_ad = $_SESSION['user_name'] ?? 'Sistem';
                $telegramService->sendPriceChangeNotification($productName, $old_price, $new_price, $kullanici_ad);
            } else {
                error_log('TelegramService sınıfı bulunamadı (services/TelegramService.php yüklenmemiş olabilir)');
            }
        } catch (Exception $e) {
            error_log('Telegram bildirimi gönderilemedi: ' . $e->getMessage());
        } catch (Error $e) {
            error_log('Telegram bildirimi hatası: ' . $e->getMessage());
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Fiyat güncellendi',
            'product' => [
                'id' => $product_id,
                'fiyat' => $new_price,
                'resim' => $new_image_path,
                'ad' => ($new_name !== '' ? $new_name : $old_name)
            ]
        ]);
    } catch (Exception $e) {
        error_log('update_price Exception: ' . $e->getMessage());
        error_log('update_price Stack trace: ' . $e->getTraceAsString());
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(['success' => false, 'message' => 'Hata: ' . $e->getMessage()]);
    }
    exit;
}


if ($action === 'add_product') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    header('Content-Type: application/json');
    
    try {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Session yok']);
            exit;
        }
        
        $user_role = $_SESSION['user_role'] ?? 'kullanici';
        $allowed_roles = ['admin', 'fiyat_editoru'];
        if (!in_array($user_role, $allowed_roles, true)) {
            echo json_encode(['success' => false, 'message' => 'Ürün ekleme yetkiniz yok']);
            exit;
        }
        
        require_once __DIR__ . '/config/database.php';
        
        $ad = trim($_POST['ad'] ?? '');
        $kategori_id = intval($_POST['kategori_id'] ?? 0);
        $fiyat = floatval($_POST['fiyat'] ?? 0);
        $satin_alma_fiyati = floatval($_POST['satin_alma_fiyati'] ?? 0);
        $aciklama = trim($_POST['aciklama'] ?? '');
        $barkod = trim($_POST['barkod'] ?? '');
        $resim_path = null;
        
        if (empty($ad) || $kategori_id <= 0 || $fiyat < 0) {
            echo json_encode(['success' => false, 'message' => 'Gerekli alanlar eksik']);
            exit;
        }

        // Resim yükleme
        if (isset($_FILES['resim']) && $_FILES['resim']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = __DIR__ . '/images/urunler/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }

            $file_extension = strtolower(pathinfo($_FILES['resim']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

            if (in_array($file_extension, $allowed_extensions, true)) {
                $file_name = uniqid('', true) . '.' . $file_extension;
                $file_path = $upload_dir . $file_name;

                if (move_uploaded_file($_FILES['resim']['tmp_name'], $file_path)) {
                    $resim_path = 'images/urunler/' . $file_name;
                }
            }
        }

        $pdo->beginTransaction();

        $nextSiraNo = 1;
        $maxStmt = $pdo->query("SELECT COALESCE(MAX(sira_no), 0) AS max_sira_no FROM urunler");
        $maxRow = $maxStmt->fetch(PDO::FETCH_ASSOC);
        if ($maxRow) {
            $nextSiraNo = (int)($maxRow['max_sira_no'] ?? 0) + 1;
            if ($nextSiraNo < 1) {
                $nextSiraNo = 1;
            }
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO urunler (sira_no, ad, kategori_id, fiyat, satin_alma_fiyati, aciklama, barkod, stok, aktif, resim, olusturma_tarihi, guncelleme_tarihi)
            VALUES (?, ?, ?, ?, ?, ?, ?, 0, 1, ?, NOW(), NOW())
        ");
        
        $stmt->execute([$nextSiraNo, $ad, $kategori_id, $fiyat, $satin_alma_fiyati, $aciklama, $barkod, $resim_path]);
        $product_id = $pdo->lastInsertId();

        $pdo->commit();
        
        // Ürünü getir
        $stmt = $pdo->prepare("SELECT u.*, k.ad as kategori_ad FROM urunler u LEFT JOIN kategoriler k ON u.kategori_id = k.id WHERE u.id = ?");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!empty($product['resim']) && !file_exists(__DIR__ . '/' . $product['resim'])) {
            $product['resim'] = null;
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Ürün başarıyla eklendi',
            'product' => $product
        ]);
        
    } catch (Exception $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(['success' => false, 'message' => 'Hata: ' . $e->getMessage()]);
    }
    exit;
}

if ($action === 'bulk_price_adjust') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    header('Content-Type: application/json');
    
    try {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Session yok']);
            exit;
        }
        
        $user_role = $_SESSION['user_role'] ?? 'kullanici';
        $allowed_roles = ['admin', 'fiyat_editoru'];
        if (!in_array($user_role, $allowed_roles, true)) {
            echo json_encode(['success' => false, 'message' => 'Fiyat güncelleme yetkiniz yok']);
            exit;
        }
        
        require_once __DIR__ . '/config/database.php';
        
        // FormData ile gönderilen verileri oku
        $urun_ids_json = $_POST['urun_ids'] ?? '';
        $operation = $_POST['operation'] ?? '';
        $amount = floatval($_POST['amount'] ?? 0);
        $amount_type = $_POST['amount_type'] ?? 'value';
        $aciklama = trim($_POST['aciklama'] ?? 'Toplu fiyat güncelleme');
        
        // JSON string'i array'e çevir
        $urun_ids = json_decode($urun_ids_json, true);
        
        if (empty($urun_ids) || !is_array($urun_ids) || !in_array($operation, ['increase', 'decrease'])) {
            echo json_encode(['success' => false, 'message' => 'Geçersiz parametreler']);
            exit;
        }
        
        $updated_products = [];
        
        foreach ($urun_ids as $product_id) {
            $product_id = intval($product_id);
            
            // Ürünün mevcut fiyatını getir
            $stmt = $pdo->prepare("SELECT fiyat FROM urunler WHERE id = ? AND aktif = 1");
            $stmt->execute([$product_id]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$product) continue;
            
            $old_price = floatval($product['fiyat']);
            $new_price = $old_price;
            
            // Fiyat hesapla
            if ($amount_type === 'percent') {
                $change = ($old_price * $amount) / 100;
            } else {
                $change = $amount;
            }
            
            if ($operation === 'increase') {
                $new_price = $old_price + $change;
            } else {
                $new_price = max(0, $old_price - $change);
            }
            
            // Fiyatı güncelle
            $updateStmt = $pdo->prepare("UPDATE urunler SET fiyat = ?, guncelleme_tarihi = NOW() WHERE id = ?");
            $updateStmt->execute([$new_price, $product_id]);
            
            // Fiyat geçmişine kaydet
            $historyStmt = $pdo->prepare("
                INSERT INTO urun_fiyat_gecmisi (urun_id, eski_fiyat, yeni_fiyat, degistiren_kullanici_id, aciklama)
                VALUES (?, ?, ?, ?, ?)
            ");
            $historyStmt->execute([$product_id, $old_price, $new_price, $_SESSION['user_id'], $aciklama]);
            
            $updated_products[] = [
                'id' => $product_id,
                'fiyat' => $new_price
            ];
        }
        
        echo json_encode([
            'success' => true,
            'message' => count($updated_products) . ' ürün fiyatı güncellendi',
            'updated_count' => count($updated_products),
            'updated_products' => $updated_products
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Hata: ' . $e->getMessage()]);
    }
    exit;
}

if ($action === 'bulk_set_prices') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    header('Content-Type: application/json');

    try {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Session yok']);
            exit;
        }

        $user_role = $_SESSION['user_role'] ?? 'kullanici';
        $allowed_roles = ['admin', 'fiyat_editoru'];
        if (!in_array($user_role, $allowed_roles, true)) {
            echo json_encode(['success' => false, 'message' => 'Fiyat güncelleme yetkiniz yok']);
            exit;
        }

        require_once __DIR__ . '/config/database.php';

        $itemsJson = $_POST['items'] ?? '';
        $items = json_decode($itemsJson, true);
        if (!is_array($items) || count($items) === 0) {
            echo json_encode(['success' => false, 'message' => 'Geçersiz ürün listesi']);
            exit;
        }

        $pdo->beginTransaction();

        $updated = [];
        $skipped = [];

        $selectStmt = $pdo->prepare("SELECT id, fiyat FROM urunler WHERE id = ? AND aktif = 1");
        $updateStmt = $pdo->prepare("UPDATE urunler SET fiyat = ?, guncelleme_tarihi = NOW() WHERE id = ?");
        $historyStmt = $pdo->prepare("INSERT INTO urun_fiyat_gecmisi (urun_id, eski_fiyat, yeni_fiyat, degistiren_kullanici_id, aciklama) VALUES (?, ?, ?, ?, ?)");

        foreach ($items as $row) {
            $product_id = intval($row['id'] ?? 0);
            $new_price = isset($row['fiyat']) ? floatval($row['fiyat']) : null;
            $desc = trim((string)($row['aciklama'] ?? 'Toplu tekil fiyat güncelleme'));

            if ($product_id <= 0 || $new_price === null || $new_price < 0) {
                $skipped[] = ['id' => $product_id, 'reason' => 'Geçersiz id/fiyat'];
                continue;
            }

            $selectStmt->execute([$product_id]);
            $existing = $selectStmt->fetch(PDO::FETCH_ASSOC);
            if (!$existing) {
                $skipped[] = ['id' => $product_id, 'reason' => 'Ürün bulunamadı'];
                continue;
            }

            $old_price = floatval($existing['fiyat']);
            if (abs($old_price - $new_price) < 0.0001) {
                $skipped[] = ['id' => $product_id, 'reason' => 'Fiyat aynı'];
                continue;
            }

            $updateStmt->execute([$new_price, $product_id]);
            $historyStmt->execute([$product_id, $old_price, $new_price, $_SESSION['user_id'], $desc]);
            $updated[] = ['id' => $product_id, 'fiyat' => $new_price];
        }

        $pdo->commit();

        echo json_encode([
            'success' => true,
            'message' => count($updated) . ' ürün güncellendi',
            'updated' => $updated,
            'skipped' => $skipped
        ]);
    } catch (Exception $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(['success' => false, 'message' => 'Hata: ' . $e->getMessage()]);
    }
    exit;
}

if ($action === 'bulk_delete') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    header('Content-Type: application/json');
    
    try {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Session yok']);
            exit;
        }
        
        $user_role = $_SESSION['user_role'] ?? 'kullanici';
        $allowed_roles = ['admin', 'fiyat_editoru'];
        if (!in_array($user_role, $allowed_roles, true)) {
            echo json_encode(['success' => false, 'message' => 'Silme yetkiniz yok']);
            exit;
        }
        
        require_once __DIR__ . '/config/database.php';
        
        // FormData ile gönderilen verileri oku
        $urun_ids_json = $_POST['urun_ids'] ?? '';
        $aciklama = trim($_POST['aciklama'] ?? 'Mobil silme işlemi');
        
        // JSON string'i array'e çevir
        $urun_ids = json_decode($urun_ids_json, true);
        
        if (empty($urun_ids) || !is_array($urun_ids)) {
            error_log('bulk_delete: Geçersiz ürün listesi - ' . $urun_ids_json);
            echo json_encode(['success' => false, 'message' => 'Geçersiz ürün listesi']);
            exit;
        }
        
        // Tüm ürünleri soft delete yap
        $placeholders = implode(',', array_fill(0, count($urun_ids), '?'));
        $stmt = $pdo->prepare("UPDATE urunler SET aktif = 0, guncelleme_tarihi = NOW() WHERE id IN ($placeholders)");
        $stmt->execute($urun_ids);
        
        $deleted_count = $stmt->rowCount();
        
        echo json_encode([
            'success' => true,
            'message' => $deleted_count . ' ürün silindi',
            'deleted_count' => $deleted_count
        ]);
        
    } catch (Exception $e) {
        error_log('bulk_delete Exception: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Hata: ' . $e->getMessage()]);
    }
    exit;
}

if ($action === 'list_user_groups') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    header('Content-Type: application/json');
    try {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Session yok']);
            exit;
        }
        $user_role = $_SESSION['user_role'] ?? 'kullanici';
        $allowed_roles = ['admin', 'fiyat_editoru'];
        if (!in_array($user_role, $allowed_roles, true)) {
            echo json_encode(['success' => false, 'message' => 'Yetkiniz yok']);
            exit;
        }
        require_once __DIR__ . '/config/database.php';
        $stmt = $pdo->query("SELECT id, ad, fiyat_artisi FROM kullanici_gruplari ORDER BY ad ASC");
        $groups = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $groups]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Hata: ' . $e->getMessage()]);
    }
    exit;
}

if ($action === 'add_user_group') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    header('Content-Type: application/json');
    try {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Session yok']);
            exit;
        }
        $user_role = $_SESSION['user_role'] ?? 'kullanici';
        $allowed_roles = ['admin', 'fiyat_editoru'];
        if (!in_array($user_role, $allowed_roles, true)) {
            echo json_encode(['success' => false, 'message' => 'Yetkiniz yok']);
            exit;
        }
        require_once __DIR__ . '/config/database.php';

        $ad = trim($_POST['ad'] ?? '');
        $fiyat_artisi = isset($_POST['fiyat_artisi']) ? floatval($_POST['fiyat_artisi']) : 0.0;
        if ($ad === '') {
            echo json_encode(['success' => false, 'message' => 'Grup adı zorunlu']);
            exit;
        }

        $check = $pdo->prepare("SELECT id FROM kullanici_gruplari WHERE ad = ? LIMIT 1");
        $check->execute([$ad]);
        if ($check->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Bu grup adı zaten var']);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO kullanici_gruplari (ad, fiyat_artisi) VALUES (?, ?)");
        $stmt->execute([$ad, $fiyat_artisi]);

        echo json_encode(['success' => true, 'message' => 'Grup eklendi']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Hata: ' . $e->getMessage()]);
    }
    exit;
}

if ($action === 'update_user_group') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    header('Content-Type: application/json');
    try {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Session yok']);
            exit;
        }
        $user_role = $_SESSION['user_role'] ?? 'kullanici';
        $allowed_roles = ['admin', 'fiyat_editoru'];
        if (!in_array($user_role, $allowed_roles, true)) {
            echo json_encode(['success' => false, 'message' => 'Yetkiniz yok']);
            exit;
        }
        require_once __DIR__ . '/config/database.php';

        $id = intval($_POST['id'] ?? 0);
        $ad = trim($_POST['ad'] ?? '');
        $fiyat_artisi = isset($_POST['fiyat_artisi']) ? floatval($_POST['fiyat_artisi']) : 0.0;
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Geçersiz grup']);
            exit;
        }
        if ($ad === '') {
            echo json_encode(['success' => false, 'message' => 'Grup adı zorunlu']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT id FROM kullanici_gruplari WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        if (!$stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Grup bulunamadı']);
            exit;
        }

        $check = $pdo->prepare("SELECT id FROM kullanici_gruplari WHERE ad = ? AND id <> ? LIMIT 1");
        $check->execute([$ad, $id]);
        if ($check->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Bu grup adı başka grupta var']);
            exit;
        }

        $upd = $pdo->prepare("UPDATE kullanici_gruplari SET ad = ?, fiyat_artisi = ? WHERE id = ?");
        $upd->execute([$ad, $fiyat_artisi, $id]);
        echo json_encode(['success' => true, 'message' => 'Grup güncellendi']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Hata: ' . $e->getMessage()]);
    }
    exit;
}

if ($action === 'delete_user_group') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    header('Content-Type: application/json');
    try {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Session yok']);
            exit;
        }
        $user_role = $_SESSION['user_role'] ?? 'kullanici';
        $allowed_roles = ['admin', 'fiyat_editoru'];
        if (!in_array($user_role, $allowed_roles, true)) {
            echo json_encode(['success' => false, 'message' => 'Yetkiniz yok']);
            exit;
        }
        require_once __DIR__ . '/config/database.php';

        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Geçersiz grup']);
            exit;
        }

        $cnt = $pdo->prepare("SELECT COUNT(*) FROM kullanicilar WHERE grup_id = ?");
        $cnt->execute([$id]);
        $used = intval($cnt->fetchColumn());
        if ($used > 0) {
            echo json_encode(['success' => false, 'message' => 'Bu grupta kullanıcı var. Önce kullanıcıları başka gruba taşıyın']);
            exit;
        }

        $del = $pdo->prepare("DELETE FROM kullanici_gruplari WHERE id = ?");
        $del->execute([$id]);

        echo json_encode(['success' => true, 'message' => 'Grup silindi']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Hata: ' . $e->getMessage()]);
    }
    exit;
}

if ($action === 'list_users') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    header('Content-Type: application/json');
    try {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Session yok']);
            exit;
        }
        $user_role = $_SESSION['user_role'] ?? 'kullanici';
        $allowed_roles = ['admin', 'fiyat_editoru'];
        if (!in_array($user_role, $allowed_roles, true)) {
            echo json_encode(['success' => false, 'message' => 'Yetkiniz yok']);
            exit;
        }
        require_once __DIR__ . '/config/database.php';
        if ($user_role === 'fiyat_editoru') {
            $stmt = $pdo->prepare("SELECT k.id, k.ad, k.soyad, k.email, k.telefon, k.rol, k.grup_id, kg.ad AS grup_ad FROM kullanicilar k LEFT JOIN kullanici_gruplari kg ON k.grup_id = kg.id WHERE (k.rol IS NULL OR k.rol <> 'admin') ORDER BY k.ad ASC, k.soyad ASC");
            $stmt->execute();
        } else {
            $stmt = $pdo->prepare("SELECT k.id, k.ad, k.soyad, k.email, k.telefon, k.rol, k.grup_id, kg.ad AS grup_ad FROM kullanicilar k LEFT JOIN kullanici_gruplari kg ON k.grup_id = kg.id ORDER BY k.ad ASC, k.soyad ASC");
            $stmt->execute();
        }
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $users]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Hata: ' . $e->getMessage()]);
    }
    exit;
}

if ($action === 'get_user') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    header('Content-Type: application/json');
    try {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Session yok']);
            exit;
        }
        $user_role = $_SESSION['user_role'] ?? 'kullanici';
        $allowed_roles = ['admin', 'fiyat_editoru'];
        if (!in_array($user_role, $allowed_roles, true)) {
            echo json_encode(['success' => false, 'message' => 'Yetkiniz yok']);
            exit;
        }
        $id = intval($_GET['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Geçersiz kullanıcı']);
            exit;
        }
        require_once __DIR__ . '/config/database.php';
        $stmt = $pdo->prepare("SELECT id, ad, soyad, email, telefon, rol, grup_id FROM kullanicilar WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            echo json_encode(['success' => false, 'message' => 'Kullanıcı bulunamadı']);
            exit;
        }
        if ($user_role === 'fiyat_editoru' && ($user['rol'] ?? '') === 'admin') {
            echo json_encode(['success' => false, 'message' => 'Bu kullanıcı üzerinde yetkiniz yok']);
            exit;
        }
        echo json_encode(['success' => true, 'data' => $user]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Hata: ' . $e->getMessage()]);
    }
    exit;
}

if ($action === 'add_user') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    header('Content-Type: application/json');
    try {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Session yok']);
            exit;
        }
        $user_role = $_SESSION['user_role'] ?? 'kullanici';
        $allowed_roles = ['admin', 'fiyat_editoru'];
        if (!in_array($user_role, $allowed_roles, true)) {
            echo json_encode(['success' => false, 'message' => 'Yetkiniz yok']);
            exit;
        }
        require_once __DIR__ . '/config/database.php';
        $ad = trim($_POST['ad'] ?? '');
        $soyad = trim($_POST['soyad'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $telefon = trim($_POST['telefon'] ?? '');
        $rol = trim($_POST['rol'] ?? 'kullanici');
        $grup_id = isset($_POST['grup_id']) && $_POST['grup_id'] !== '' ? intval($_POST['grup_id']) : null;
        $password = (string)($_POST['password'] ?? '');

        if ($email === '') {
            $domain = 'hicretkuruyemis.com.tr';
            if ($telefon !== '') {
                $local = preg_replace('/\D+/', '', $telefon);
                if ($local === '') {
                    $local = 'user' . date('YmdHis') . random_int(100, 999);
                }
            } else {
                $local = 'user' . date('YmdHis') . random_int(100, 999);
            }
            $email = $local . '@' . $domain;
        }

        if ($ad === '' || $password === '') {
            echo json_encode(['success' => false, 'message' => 'Ad ve şifre zorunlu']);
            exit;
        }
        if ($user_role === 'fiyat_editoru') {
            if ($rol === 'admin') {
                echo json_encode(['success' => false, 'message' => 'Admin rolü veremezsiniz']);
                exit;
            }
            if (!in_array($rol, ['kullanici', 'fiyat_editoru'], true)) {
                $rol = 'kullanici';
            }
        }
        $check = $pdo->prepare("SELECT id FROM kullanicilar WHERE email = ? LIMIT 1");
        $check->execute([$email]);
        if ($check->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Bu e-posta zaten kayıtlı']);
            exit;
        }
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO kullanicilar (ad, soyad, email, telefon, sifre, rol, grup_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$ad, $soyad, $email, $telefon, $passwordHash, $rol, $grup_id]);
        echo json_encode(['success' => true, 'message' => 'Kullanıcı oluşturuldu']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Hata: ' . $e->getMessage()]);
    }
    exit;
}

if ($action === 'update_user') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    header('Content-Type: application/json');
    try {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Session yok']);
            exit;
        }
        $user_role = $_SESSION['user_role'] ?? 'kullanici';
        $allowed_roles = ['admin', 'fiyat_editoru'];
        if (!in_array($user_role, $allowed_roles, true)) {
            echo json_encode(['success' => false, 'message' => 'Yetkiniz yok']);
            exit;
        }
        require_once __DIR__ . '/config/database.php';
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Geçersiz kullanıcı']);
            exit;
        }
        $stmt = $pdo->prepare("SELECT id, rol FROM kullanicilar WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$existing) {
            echo json_encode(['success' => false, 'message' => 'Kullanıcı bulunamadı']);
            exit;
        }
        if ($user_role === 'fiyat_editoru' && ($existing['rol'] ?? '') === 'admin') {
            echo json_encode(['success' => false, 'message' => 'Admin kullanıcıyı düzenleyemezsiniz']);
            exit;
        }
        $ad = trim($_POST['ad'] ?? '');
        $soyad = trim($_POST['soyad'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $telefon = trim($_POST['telefon'] ?? '');
        $rol = trim($_POST['rol'] ?? ($existing['rol'] ?? 'kullanici'));
        $grup_id = isset($_POST['grup_id']) && $_POST['grup_id'] !== '' ? intval($_POST['grup_id']) : null;
        $password = (string)($_POST['password'] ?? '');
        if ($ad === '' || $email === '') {
            echo json_encode(['success' => false, 'message' => 'Ad ve e-posta zorunlu']);
            exit;
        }
        if ($user_role === 'fiyat_editoru') {
            if ($rol === 'admin') {
                echo json_encode(['success' => false, 'message' => 'Admin rolü veremezsiniz']);
                exit;
            }
            if (!in_array($rol, ['kullanici', 'fiyat_editoru'], true)) {
                $rol = 'kullanici';
            }
        }
        $check = $pdo->prepare("SELECT id FROM kullanicilar WHERE email = ? AND id <> ? LIMIT 1");
        $check->execute([$email, $id]);
        if ($check->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Bu e-posta başka kullanıcıda kayıtlı']);
            exit;
        }
        if ($password !== '') {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $upd = $pdo->prepare("UPDATE kullanicilar SET ad = ?, soyad = ?, email = ?, telefon = ?, rol = ?, grup_id = ?, sifre = ? WHERE id = ?");
            $upd->execute([$ad, $soyad, $email, $telefon, $rol, $grup_id, $passwordHash, $id]);
        } else {
            $upd = $pdo->prepare("UPDATE kullanicilar SET ad = ?, soyad = ?, email = ?, telefon = ?, rol = ?, grup_id = ? WHERE id = ?");
            $upd->execute([$ad, $soyad, $email, $telefon, $rol, $grup_id, $id]);
        }
        echo json_encode(['success' => true, 'message' => 'Kullanıcı güncellendi']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Hata: ' . $e->getMessage()]);
    }
    exit;
}

if ($action === 'delete_user') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    header('Content-Type: application/json');
    try {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Session yok']);
            exit;
        }
        $user_role = $_SESSION['user_role'] ?? 'kullanici';
        $allowed_roles = ['admin', 'fiyat_editoru'];
        if (!in_array($user_role, $allowed_roles, true)) {
            echo json_encode(['success' => false, 'message' => 'Yetkiniz yok']);
            exit;
        }
        require_once __DIR__ . '/config/database.php';
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Geçersiz kullanıcı']);
            exit;
        }
        $stmt = $pdo->prepare("SELECT id, rol FROM kullanicilar WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$existing) {
            echo json_encode(['success' => false, 'message' => 'Kullanıcı bulunamadı']);
            exit;
        }
        if ($user_role === 'fiyat_editoru' && ($existing['rol'] ?? '') === 'admin') {
            echo json_encode(['success' => false, 'message' => 'Admin kullanıcıyı silemezsiniz']);
            exit;
        }
        $del = $pdo->prepare("DELETE FROM kullanicilar WHERE id = ?");
        $del->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Kullanıcı silindi']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Hata: ' . $e->getMessage()]);
    }
    exit;
}

if ($action === 'products_page') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    header('Content-Type: application/json');

    try {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Session yok']);
            exit;
        }

        require_once __DIR__ . '/config/database.php';

        $kategori_id = isset($_GET['kategori']) ? (int)$_GET['kategori'] : 0;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 40;
        $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
        if ($limit < 1) $limit = 1;
        if ($limit > 100) $limit = 100;
        if ($offset < 0) $offset = 0;

        $where = ["u.aktif = 1"];
        $params = [];
        if ($kategori_id > 0) {
            $where[] = "u.kategori_id = ?";
            $params[] = $kategori_id;
        }
        $whereSql = implode(' AND ', $where);

        $stmt = $pdo->prepare("SELECT u.*, k.ad as kategori_ad FROM urunler u LEFT JOIN kategoriler k ON u.kategori_id = k.id WHERE $whereSql ORDER BY u.sira_no ASC, u.ad ASC LIMIT ? OFFSET ?");
        $stmt->execute(array_merge($params, [$limit, $offset]));
        $urunler = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'urunler' => $urunler
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Hata: ' . $e->getMessage()]);
    }
    exit;
}

if ($action === 'bulk_delete_products') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    header('Content-Type: application/json');

    try {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Session yok']);
            exit;
        }

        if ((int)$_SESSION['user_id'] !== 20) {
            echo json_encode(['success' => false, 'message' => 'Yetkisiz işlem']);
            exit;
        }

        require_once __DIR__ . '/config/database.php';

        $raw = file_get_contents('php://input');
        $body = json_decode($raw, true);
        $ids = $body['ids'] ?? [];
        if (!is_array($ids) || count($ids) === 0) {
            echo json_encode(['success' => false, 'message' => 'Silinecek ürün seçilmedi']);
            exit;
        }

        $ids = array_values(array_unique(array_filter(array_map(function ($v) {
            if (is_int($v)) return $v;
            if (is_string($v) && preg_match('/^\d+$/', $v)) return (int)$v;
            if (is_float($v)) return (int)$v;
            return null;
        }, $ids), function ($v) {
            return is_int($v) && $v > 0;
        })));

        if (count($ids) === 0) {
            echo json_encode(['success' => false, 'message' => 'Geçersiz ürün listesi']);
            exit;
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("DELETE FROM urunler WHERE id IN ($placeholders)");
        $stmt->execute($ids);

        echo json_encode([
            'success' => true,
            'deleted_count' => $stmt->rowCount()
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Hata: ' . $e->getMessage()]);
    }
    exit;
}

if ($action === 'search') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    header('Content-Type: application/json');
    
    try {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode(['success' => false, 'message' => 'Session yok']);
            exit;
        }
        
        require_once __DIR__ . '/config/database.php';
        
        $arama_terimi = trim($_GET['q'] ?? ($_GET['arama'] ?? ''));
        $kategori_id = isset($_GET['kategori']) ? (int)$_GET['kategori'] : 0;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
        $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
        if ($limit < 1) $limit = 1;
        if ($limit > 100) $limit = 100;
        if ($offset < 0) $offset = 0;
        $arama_sayisal = ($arama_terimi !== '' && ctype_digit($arama_terimi)) ? (int)$arama_terimi : null;
        
        if ($kategori_id <= 0 && strlen($arama_terimi) > 0 && strlen($arama_terimi) < 2 && $arama_sayisal === null) {
            echo json_encode(['success' => false, 'message' => 'En az 2 karakter gerekli']);
            exit;
        }
        
        if ($kategori_id <= 0 && $arama_terimi === '') {
            echo json_encode(['success' => true, 'urunler' => [], 'duyurular' => []]);
            exit;
        }
        
        $productWhere = ["u.aktif = 1"];
        $productParams = [];
        
        $search_term = $arama_terimi !== '' ? "%$arama_terimi%" : null;
        
        if ($kategori_id > 0) {
            $productWhere[] = "u.kategori_id = ?";
            $productParams[] = $kategori_id;
        }
        
        if ($arama_terimi !== '') {
            if ($arama_sayisal !== null) {
                $productWhere[] = "(u.sira_no = ? OR u.ad LIKE ? OR u.aciklama LIKE ? OR u.barkod LIKE ?)";
                $productParams[] = $arama_sayisal;
                $productParams[] = $search_term;
                $productParams[] = $search_term;
                $productParams[] = $search_term;
            } else {
                $productWhere[] = "(u.ad LIKE ? OR u.aciklama LIKE ? OR u.barkod LIKE ?)";
                $productParams[] = $search_term;
                $productParams[] = $search_term;
                $productParams[] = $search_term;
            }
        }
        
        $productWhereSql = implode(' AND ', $productWhere);
        
        // Ürün arama
        $stmt = $pdo->prepare("
            SELECT u.*, k.ad as kategori_ad 
            FROM urunler u 
            LEFT JOIN kategoriler k ON u.kategori_id = k.id 
            WHERE $productWhereSql
            ORDER BY u.sira_no ASC, u.ad ASC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute(array_merge($productParams, [$limit, $offset]));
        $urunler = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $duyurular = [];
        if ($arama_terimi !== '') {
            // Duyuru arama yalnızca arama terimi varsa
            $stmt = $pdo->prepare("
                SELECT d.*, k.ad, k.soyad 
                FROM duyurular d 
                JOIN kullanicilar k ON d.yayinlayan_id = k.id 
                WHERE d.aktif = 1 AND (d.baslik LIKE ? OR d.icerik LIKE ?)
                ORDER BY d.olusturma_tarihi DESC
                LIMIT 10
            ");
            $stmt->execute([$search_term, $search_term]);
            $duyurular = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        echo json_encode([
            'success' => true,
            'urunler' => $urunler,
            'duyurular' => $duyurular
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Hata: ' . $e->getMessage()]);
    }
    exit;
}

// Giriş yapmış mı kontrol et
$isLoggedIn = isset($_SESSION['user_id']);

try {
    // Login sayfası
    if ($page === 'login' || $page === 'giriş') {
        if ($isLoggedIn) {
            $role = $_SESSION['user_role'] ?? 'kullanici';
            if ($role === 'admin') {
                header('Location: index.php?page=anasayfa');
            } else {
                header('Location: index.php?page=urunler_mobil');
            }
            exit;
        }
        $authController = new AuthController();
        if ($action === 'login') {
            $authController->login();
        } else {
            $authController->showLogin();
        }
    }
    // Logout
    elseif ($page === 'logout' || $page === 'cikis') {
        $authController = new AuthController();
        $authController->logout();
    }
    // Dashboard sayfaları
    elseif ($isLoggedIn) {
        switch ($page) {
            case 'anasayfa':
                include 'frontend/views/dashboard.php';
                break;
            case 'kategoriler':
                include 'frontend/views/pages/kategoriler.php';
                break;
            case 'urunler':
                include 'frontend/views/pages/urunler.php';
                break;
            case 'import_urunler':
                include 'frontend/views/pages/import_urunler.php';
                break;
            case 'download_template':
                include 'frontend/views/pages/download_template.php';
                break;
            case 'download_template_xlsx':
                include 'frontend/views/pages/download_template_xlsx.php';
                break;
            case 'export_urunler_excel':
                include 'frontend/views/pages/export_urunler_excel.php';
                break;
            case 'export_urunler_xls':
                include 'frontend/views/pages/export_urunler_xls.php';
                break;
            case 'urunler_mobil':
                include 'frontend/views/mobile/urunler_mobil.php';
                break;
            case 'duyurular':
                include 'frontend/views/pages/duyurular.php';
                break;
            case 'duyurular_mobil':
                include 'frontend/views/mobile/duyurular_mobil.php';
                break;
            case 'ara':
                include 'frontend/views/mobile/ara.php';
                break;
            case 'profil':
                include 'frontend/views/mobile/profil.php';
                break;
            case 'kullanicilar':
                include 'frontend/views/pages/kullanicilar.php';
                break;
            case 'kullanici_gruplari':
                include 'frontend/views/pages/kullanici_gruplari.php';
                break;
            case 'ayarlar':
                include 'frontend/views/pages/ayarlar.php';
                break;
            default:
                include 'frontend/views/dashboard.php';
                break;
        }
    }
    // Giriş yapılmamışsa login sayfasına yönlendir
    else {
        header('Location: index.php?page=login');
        exit;
    }
} catch (Exception $e) {
    echo "<div style='color: red; padding: 20px; border: 1px solid red; margin: 20px;'>";
    echo "<h3>Hata:</h3>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
}
?>
