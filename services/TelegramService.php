<?php
/**
 * Telegram Bildirim Servisi
 */

class TelegramService {
    private $pdo;
    private $bot_token;
    private $chat_id;
    private $aktif;

    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->loadSettings();
    }

    private function maskTokenForLog() {
        if (!is_string($this->bot_token) || $this->bot_token === '') {
            return 'empty';
        }
        $len = strlen($this->bot_token);
        if ($len <= 8) {
            return str_repeat('*', $len);
        }
        return '***' . substr($this->bot_token, -6);
    }

    /**
     * Ayarları veritabanından yükle
     */
    private function loadSettings() {
        try {
            $stmt = $this->pdo->query("
                SELECT anahtar, deger FROM ayarlar 
                WHERE anahtar IN ('telegram_aktif', 'telegram_bot_token', 'telegram_chat_id')
            ");
            $ayarlar = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
            
            $this->aktif = ($ayarlar['telegram_aktif'] ?? '0') === '1';
            $this->bot_token = $ayarlar['telegram_bot_token'] ?? '';
            $this->chat_id = $ayarlar['telegram_chat_id'] ?? '';
        } catch (Exception $e) {
            $this->aktif = false;
        }
    }

    /**
     * Fiyat değişikliği bildirimi gönder
     */
    public function sendPriceChangeNotification($urun_ad, $eski_fiyat, $yeni_fiyat, $kullanici_ad = 'Sistem') {
        if (!$this->aktif || empty($this->bot_token) || empty($this->chat_id)) {
            return false;
        }

        $message = trim((string)$urun_ad) . "\n";
        $message .= "Yeni Satış Fiyatı " . rtrim(rtrim(number_format($yeni_fiyat, 2, '.', ''), '0'), '.') . " TL";

        return $this->sendMessage($message);
    }

    /**
     * Toplu fiyat güncellemesi bildirimi gönder
     */
    public function sendBulkPriceUpdateNotification($urun_sayisi, $toplam_degisim, $kullanici_ad = 'Sistem') {
        if (!$this->aktif || empty($this->bot_token) || empty($this->chat_id)) {
            return false;
        }

        $message = "🔔 *TOPLU FİYAT GÜNCELLEMESI*\n\n";
        $message .= "📦 *Güncellenen Ürün Sayısı:* `" . $urun_sayisi . "`\n";

        return $this->sendMessage($message);
    }

    /**
     * Telegram API'ye mesaj gönder
     */
    private function sendMessage($message) {
        if (!$this->aktif || empty($this->bot_token) || empty($this->chat_id)) {
            $this->logError("Telegram ayarları eksik. Aktif: " . ($this->aktif ? 'true' : 'false') . ", Token: " . (empty($this->bot_token) ? 'boş' : 'var') . ", Chat ID: " . (empty($this->chat_id) ? 'boş' : 'var'));
            return false;
        }

        $url = "https://api.telegram.org/bot" . $this->bot_token . "/sendMessage";
        
        $data = [
            'chat_id' => $this->chat_id,
            'text' => $message,
            'parse_mode' => 'Markdown'
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);

        // Hata kaydı
        if ($http_code !== 200) {
            $this->logError(
                "Telegram API hatası. HTTP Code: $http_code, chat_id: {$this->chat_id}, token: {$this->maskTokenForLog()}, Response: " . substr((string)$response, 0, 200) . ", cURL Error: $curl_error"
            );
            return false;
        }

        $decoded = null;
        if (is_string($response) && $response !== '') {
            $decoded = json_decode($response, true);
        }

        if (!is_array($decoded) || !isset($decoded['ok'])) {
            $this->logError(
                "Telegram API geçersiz yanıt. chat_id: {$this->chat_id}, token: {$this->maskTokenForLog()}, Response: " . substr((string)$response, 0, 200)
            );
            return false;
        }

        if ($decoded['ok'] !== true) {
            $description = $decoded['description'] ?? 'Bilinmeyen hata';
            $error_code = $decoded['error_code'] ?? 'N/A';
            $this->logError(
                "Telegram API hatası. Error Code: $error_code, Description: $description, chat_id: {$this->chat_id}, token: {$this->maskTokenForLog()}"
            );
            return false;
        }

        $message_id = $decoded['result']['message_id'] ?? null;
        $sent_chat_id = $decoded['result']['chat']['id'] ?? null;
        $this->logSuccess(
            "Telegram mesajı başarıyla gönderildi" .
            ($message_id !== null ? ", message_id: $message_id" : "") .
            ($sent_chat_id !== null ? ", chat_id: $sent_chat_id" : "") .
            ", token: {$this->maskTokenForLog()}"
        );
        return true;
    }

    /**
     * Hata kaydı
     */
    private function logError($message) {
        $log_dir = __DIR__ . '/../logs';
        if (!is_dir($log_dir)) {
            mkdir($log_dir, 0755, true);
        }
        
        $log_file = $log_dir . '/telegram_errors.log';
        $timestamp = date('Y-m-d H:i:s');
        $log_entry = "[$timestamp] ERROR: $message\n";
        
        // Dosya boyutu 1MB'ı geçerse yeni dosya oluştur
        if (file_exists($log_file) && filesize($log_file) > 1048576) {
            $backup_file = $log_dir . '/telegram_errors_' . date('Y-m-d_H-i-s') . '.log';
            rename($log_file, $backup_file);
        }
        
        file_put_contents($log_file, $log_entry, FILE_APPEND);
    }

    /**
     * Başarı kaydı
     */
    private function logSuccess($message) {
        $log_dir = __DIR__ . '/../logs';
        if (!is_dir($log_dir)) {
            mkdir($log_dir, 0755, true);
        }
        
        $log_file = $log_dir . '/telegram_success.log';
        $timestamp = date('Y-m-d H:i:s');
        $log_entry = "[$timestamp] SUCCESS: $message\n";
        
        // Dosya boyutu 1MB'ı geçerse yeni dosya oluştur
        if (file_exists($log_file) && filesize($log_file) > 1048576) {
            $backup_file = $log_dir . '/telegram_success_' . date('Y-m-d_H-i-s') . '.log';
            rename($log_file, $backup_file);
        }
        
        file_put_contents($log_file, $log_entry, FILE_APPEND);
    }

    /**
     * Telegram'ın aktif olup olmadığını kontrol et
     */
    public function isActive() {
        return $this->aktif && !empty($this->bot_token) && !empty($this->chat_id);
    }
}
?>
