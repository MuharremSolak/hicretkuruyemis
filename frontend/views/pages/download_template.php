<?php
/**
 * Ürün İçe Aktarma Şablonu İndir
 */

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

// Kullanıcı rolünü kontrol et
$user_role = $_SESSION['user_role'] ?? 'kullanici';
$is_admin = ($user_role === 'admin');

if (!$is_admin) {
    header('Location: index.php?page=urunler');
    exit;
}

// XLS çıktısı için basit HTML tablo oluştur
$rows = [
    ['1', 'Antep Fıstığı', 'Çerezler', '150.00', '120.00', '1234567890123', 'Kaliteli antep fıstığı'],
    ['2', 'Kuru Üzüm', 'Kurutulmuş Meyveler', '80.00', '60.00', '1234567890124', 'Doğal kuru üzüm'],
    ['3', 'Fındık', 'Çerezler', '120.00', '95.00', '1234567890125', 'Taze fındık'],
    ['4', 'Ceviz', 'Çerezler', '100.00', '80.00', '1234567890126', 'İri ceviz içi'],
    ['5', 'Kaju', 'Atıştırmalıklar', '180.00', '150.00', '1234567890127', 'Kavrulmuş kaju'],
];

$html = '<table border="1">';
$html .= '<tr><th>ID</th><th>Ürün Adı</th><th>Kategori</th><th>Fiyat</th><th>Satın Alım</th><th>Barkod</th><th>Açıklama</th></tr>';
foreach ($rows as $row) {
    $html .= '<tr><td>' . implode('</td><td>', array_map('htmlspecialchars', $row)) . '</td></tr>';
}
$html .= '</table>';

// Header'ları ayarla (XLS olarak)
header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="urun_sablonu.xls"');
header('Pragma: no-cache');
header('Expires: 0');

echo "\xEF\xBB\xBF" . $html;
exit;
?>
