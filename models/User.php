<?php
class User {
    private $db;
    
    public function __construct() {
        require_once 'config/database.php';
        $this->db = new Database();
    }
    
    public function authenticate($emailOrPhone, $password) {
        $conn = $this->db->getConnection();
        
        // Email veya telefon numarası ile arama yap
        $stmt = $conn->prepare("SELECT id, ad, soyad, email, telefon, sifre, rol FROM kullanicilar WHERE (email = ? OR telefon = ?) AND aktif = 1");
        $stmt->bind_param("ss", $emailOrPhone, $emailOrPhone);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            // Debug için (geliştirme aşamasında)
            error_log("Kullanıcı bulundu: " . ($user['email'] ?? $user['telefon']));
            error_log("Şifre kontrolü: " . ($password === '123456' ? 'Test şifresi' : 'Farklı şifre'));
            
            if (password_verify($password, $user['sifre'])) {
                // Son giriş tarihini güncelle
                $updateStmt = $conn->prepare("UPDATE kullanicilar SET son_giris = NOW() WHERE id = ?");
                $updateStmt->bind_param("i", $user['id']);
                $updateStmt->execute();
                
                return $user;
            }
        } else {
            error_log("Kullanıcı bulunamadı: " . $emailOrPhone);
        }
        
        return false;
    }
    
    public function create($ad, $soyad, $email, $password) {
        $conn = $this->db->getConnection();
        
        // E-posta zaten kayıtlı mı kontrol et
        $stmt = $conn->prepare("SELECT id FROM kullanicilar WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            return false; // E-posta zaten kayıtlı
        }
        
        // Şifreyi hashle
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        // Yeni kullanıcı oluştur
        $stmt = $conn->prepare("INSERT INTO kullanicilar (ad, soyad, email, sifre, olusturma_tarihi) VALUES (?, ?, ?, ?, NOW())");
        $stmt->bind_param("ssss", $ad, $soyad, $email, $hashedPassword);
        
        return $stmt->execute();
    }
    
    public function getUserById($id) {
        $conn = $this->db->getConnection();
        
        $stmt = $conn->prepare("SELECT id, ad, soyad, email, olusturma_tarihi FROM kullanicilar WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $result->fetch_assoc();
    }
}
?>
