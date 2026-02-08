<?php
class AuthController {
    private $userModel;
    
    public function __construct() {
        require_once 'models/User.php';
        $this->userModel = new User();
    }
    
    public function showLogin() {
        require_once 'frontend/views/login.php';
    }
    
    public function login() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $emailOrPhone = $_POST['email'] ?? '';
            $password = $_POST['password'] ?? ($_POST['sifre'] ?? '');
            $remember = isset($_POST['remember']) ? true : false;
            
            if (empty($emailOrPhone) || empty($password)) {
                $error = "E-posta/Telefon ve şifre alanları boş bırakılamaz.";
                require_once 'frontend/views/login.php';
                return;
            }
            
            $user = $this->userModel->authenticate($emailOrPhone, $password);
            
            if ($user) {
                // Session zaten index.php'de başlatıldı, kontrol et
                if (session_status() === PHP_SESSION_NONE) {
                    session_start();
                }
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['ad'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['rol'] ?? 'kullanici';
                
                // "Beni hatırla" - 30 gün geçerli cookie
                if ($remember) {
                    $cookie_expiry = time() + (30 * 24 * 60 * 60); // 30 gün
                    $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

                    if (PHP_VERSION_ID >= 70300) {
                        setcookie('remember_user_id', (string)$user['id'], [
                            'expires' => $cookie_expiry,
                            'path' => '/',
                            'secure' => $isSecure,
                            'httponly' => true,
                            'samesite' => 'Lax',
                        ]);
                        setcookie('remember_user_email', (string)$user['email'], [
                            'expires' => $cookie_expiry,
                            'path' => '/',
                            'secure' => $isSecure,
                            'httponly' => true,
                            'samesite' => 'Lax',
                        ]);
                    } else {
                        setcookie('remember_user_id', (string)$user['id'], $cookie_expiry, '/', '', $isSecure, true);
                        setcookie('remember_user_email', (string)$user['email'], $cookie_expiry, '/', '', $isSecure, true);
                    }
                }
                
                // Rol bazlı yönlendirme
                if ($user['rol'] === 'admin') {
                    header('Location: index.php?page=anasayfa');
                } else {
                    header('Location: index.php?page=urunler_mobil');
                }
                exit();
            } else {
                // Debug için daha detaylı hata mesajı (geliştirme aşamasında)
                $error = "Geçersiz e-posta veya şifre. Lütfen bilgilerinizi kontrol edin.";
                require_once 'frontend/views/login.php';
            }
        }
    }
    
    public function logout() {
        // Session zaten başlatıldı, kontrol et
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        session_destroy();
        
        // "Beni hatırla" cookie'lerini sil
        $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

        if (PHP_VERSION_ID >= 70300) {
            setcookie('remember_user_id', '', [
                'expires' => time() - 3600,
                'path' => '/',
                'secure' => $isSecure,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            setcookie('remember_user_email', '', [
                'expires' => time() - 3600,
                'path' => '/',
                'secure' => $isSecure,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        } else {
            setcookie('remember_user_id', '', time() - 3600, '/', '', $isSecure, true);
            setcookie('remember_user_email', '', time() - 3600, '/', '', $isSecure, true);
        }
        
        header('Location: index.php');
        exit();
    }
}
?>
