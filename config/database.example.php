<?php
/**
 * Veritabanı Bağlantısı Örneği
 * 
 * Bu dosyayı 'database.php' olarak kopyalayın ve kendi ayarlarınızı girin.
 */

class Database
{
    private $host = 'localhost';
    private $db_name = 'hicret';
    private $username = 'root';
    private $password = '';
    private $conn;

    public function getConnection()
    {
        $this->conn = null;

        try {
            $this->conn = new mysqli($this->host, $this->username, $this->password, $this->db_name);
            $this->conn->set_charset("utf8mb4");
        } catch (Exception $e) {
            echo "Veritabanı bağlantısı kurulamadı: " . $e->getMessage();
        }

        return $this->conn;
    }
}
?>