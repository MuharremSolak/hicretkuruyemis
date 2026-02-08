<?php

use Minishlink\WebPush\VAPID;

/**
 * VAPID Keys Oluşturma
 * Web Push API için gerekli
 */

if (!extension_loaded('openssl')) {
    die('❌ OpenSSL extension yüklü değil!');
}

$autoload = __DIR__ . '/../vendor/autoload.php';
if (!file_exists($autoload)) {
    die('❌ composer install çalıştırılmadı. Lütfen önce `composer require minishlink/web-push` komutunu çalıştırın.');
}
require_once $autoload;

$candidatePaths = [
    getenv('OPENSSL_CONF') ?: null,
    ini_get('openssl.cafile') ?: null,
    ini_get('openssl.capath') ?: null,
    PHP_BINDIR ? PHP_BINDIR . DIRECTORY_SEPARATOR . 'openssl.cnf' : null,
    dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'openssl.cnf',
    'C:/xampp/php/extras/openssl/openssl.cnf',
    '/etc/ssl/openssl.cnf',
];
if (!getenv('OPENSSL_CONF')) {
    foreach ($candidatePaths as $path) {
        if ($path && file_exists($path)) {
            putenv('OPENSSL_CONF=' . $path);
            break;
        }
    }
}

$keysFile = __DIR__ . '/vapid_keys.json';
if (file_exists($keysFile)) {
    $keys = json_decode(file_get_contents($keysFile), true);
    echo "✅ VAPID Keys zaten var:<br><br>";
    echo "<strong>Public Key:</strong><br>";
    echo "<code>" . htmlspecialchars($keys['publicKey']) . "</code><br><br>";
    echo "<strong>Private Key:</strong><br>";
    echo "<code>" . htmlspecialchars($keys['privateKey']) . "</code><br><br>";
    echo "Bu keyleri kullanabilirsin!";
    exit;
}

try {
    $vapidKeys = VAPID::createVapidKeys();
    $vapidKeys['subject'] = 'mailto:admin@hicret.local';

    file_put_contents($keysFile, json_encode($vapidKeys, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

    echo "✅ VAPID Keys başarıyla oluşturuldu!<br><br>";
    echo "<strong>Public Key:</strong><br>";
    echo "<code>" . htmlspecialchars($vapidKeys['publicKey']) . "</code><br><br>";
    echo "<strong>Private Key:</strong><br>";
    echo "<code>" . htmlspecialchars($vapidKeys['privateKey']) . "</code><br><br>";
    echo "Bu keyleri güvenli bir yerde sakla!";
} catch (Exception $e) {
    echo "❌ Hata: " . $e->getMessage();
}
