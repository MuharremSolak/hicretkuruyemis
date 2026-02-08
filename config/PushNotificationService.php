<?php

use Minishlink\WebPush\Report;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/**
 * Push Notification Service
 * Web Push API ile bildirimleri gönderir
 */
class PushNotificationService {
    private WebPush $webPush;
    private PDO $pdo;
    private string $vapidPublicKey;
    private string $vapidPrivateKey;
    private string $vapidSubject;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;

        $keysFile = __DIR__ . '/vapid_keys.json';
        if (!file_exists($keysFile)) {
            throw new Exception('VAPID keys dosyası bulunamadı. Önce generate_vapid_keys aksiyonunu çalıştırın.');
        }

        $keys = json_decode(file_get_contents($keysFile), true) ?: [];
        if (empty($keys['publicKey']) || empty($keys['privateKey'])) {
            throw new Exception('VAPID keys dosyası geçersiz.');
        }

        $this->vapidPublicKey = $keys['publicKey'];
        $this->vapidPrivateKey = $keys['privateKey'];
        $this->vapidSubject = $keys['subject'] ?? 'mailto:admin@hicret.local';

        $this->webPush = new WebPush([
            'VAPID' => [
                'subject' => $this->vapidSubject,
                'publicKey' => $this->vapidPublicKey,
                'privateKey' => $this->vapidPrivateKey,
            ],
        ]);
    }

    public function sendPriceChangeNotification(string $productName, int $productId, float $oldPrice, float $newPrice): array {
        error_log("PushNotificationService: Fiyat değişikliği bildirimi gönderiliyor - Ürün: {$productName}");
        
        $title = "Fiyat Güncellendi: {$productName}";
        $message = sprintf("₺%s → ₺%s", number_format($oldPrice, 2, ',', '.'), number_format($newPrice, 2, ',', '.'));

        $payload = [
            'title' => $title,
            'message' => $message,
            'urun_id' => $productId,
            'eski_fiyat' => $oldPrice,
            'yeni_fiyat' => $newPrice,
            'product_name' => $productName,
        ];

        return $this->sendToAll($payload);
    }

    /**
     * Tüm kullanıcılara push notification gönder
     */
    public function sendToAll(array $payload): array {
        try {
            $stmt = $this->pdo->prepare("SELECT id, subscription_data FROM push_subscriptions");
            $stmt->execute();
            $subscriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);

            error_log("PushNotificationService: Toplam subscription sayısı: " . count($subscriptions));

            if (empty($subscriptions)) {
                error_log("PushNotificationService: Hiç subscription yok!");
                return ['success' => true, 'sent' => 0, 'failed' => 0, 'message' => 'Hiç subscription yok'];
            }

            $sent = 0;
            $failed = 0;

            foreach ($subscriptions as $sub) {
                error_log("PushNotificationService: Subscription ID " . $sub['id'] . " için bildirim gönderiliyor");
                $success = $this->sendNotification($sub, $payload);

                if ($success) {
                    $sent++;
                    error_log("PushNotificationService: Subscription ID " . $sub['id'] . " başarılı");
                } else {
                    $failed++;
                    error_log("PushNotificationService: Subscription ID " . $sub['id'] . " başarısız");
                    // Başarısız subscription'ları silme, sadece log et
                    // Çünkü geçici ağ hatası olabilir
                }
            }

            error_log("PushNotificationService: Gönderilen: $sent, Başarısız: $failed");

            return [
                'success' => true,
                'sent' => $sent,
                'failed' => $failed,
                'message' => "$sent kullanıcıya bildirim gönderildi",
            ];
        } catch (Exception $e) {
            error_log("PushNotificationService sendToAll hatası: " . $e->getMessage());
            return ['success' => false, 'message' => 'Hata: ' . $e->getMessage()];
        }
    }

    /**
     * Tek bir subscription'a push notification gönder
     */
    private function sendNotification(array $subscriptionRow, array $payload): bool {
        try {
            $subscriptionData = json_decode($subscriptionRow['subscription_data'], true);
            if (!$subscriptionData || empty($subscriptionData['endpoint'])) {
                return false;
            }

            $subscription = Subscription::create($subscriptionData);
            $report = $this->webPush->sendOneNotification($subscription, json_encode($payload, JSON_UNESCAPED_UNICODE));

            if ($report instanceof Report && !$report->isSuccess()) {
                error_log(sprintf(
                    'Push notification başarısız (id: %s): %s',
                    $subscriptionRow['id'],
                    $report->getReason() ?? 'Bilinmeyen hata'
                ));
            }

            return $report instanceof Report ? $report->isSuccess() : false;
        } catch (Exception $e) {
            error_log('Push notification hatası: ' . $e->getMessage());
            return false;
        }
    }

    public function getPublicKey(): string {
        return $this->vapidPublicKey;
    }
}
