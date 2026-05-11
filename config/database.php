<?php
class Database {
    private $host = "localhost";
    private $db_name = "Etkinlik_Yonetim_Sistemi";
    private $conn;
    
    public function getConnection() {
        $this->conn = null;
        
        try {
            // Windows Authentication için - username ve password null olmalı
            $dsn = "sqlsrv:server=" . $this->host . ";Database=" . $this->db_name . ";TrustServerCertificate=true";
            
            $this->conn = new PDO(
                $dsn,
                null, // Windows Authentication için null
                null, // Windows Authentication için null
                array(
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::SQLSRV_ATTR_ENCODING => PDO::SQLSRV_ENCODING_UTF8
                )
            );
            
        } catch(PDOException $exception) {
            echo "Bağlantı hatası: " . $exception->getMessage();
            echo "<br>DSN: " . $dsn;
            die(); // Hata durumunda scripti durdur
        }
        
        return $this->conn;
    }
    
    // Bağlantı test fonksiyonu
    public function testConnection() {
        $conn = $this->getConnection();
        if($conn) {
            echo "Veritabanı bağlantısı başarılı!";
            return true;
        }
        return false;
    }
    
    // Sponsor tablolarını oluşturma fonksiyonu
    public function createSponsorTables() {
        $conn = $this->getConnection();
        
        if(!$conn) {
            return false;
        }
        
        try {
            // Sponsor tablosu oluştur
            $sponsorTable = "
                IF NOT EXISTS (SELECT * FROM sysobjects WHERE name='sponsor' AND xtype='U')
                CREATE TABLE sponsor (
                    sponsor_id INT IDENTITY(1,1) PRIMARY KEY,
                    sponsor_adi NVARCHAR(255) NOT NULL,
                    sponsor_turu NVARCHAR(100) NOT NULL,
                    iletisim NVARCHAR(500)
                )
            ";
            
            $conn->exec($sponsorTable);
            
            // etkinlik_sponsoru tablosu oluştur
            $etkinlikSponsorTable = "
                IF NOT EXISTS (SELECT * FROM sysobjects WHERE name='etkinlik_sponsoru' AND xtype='U')
                CREATE TABLE etkinlik_sponsoru (
                    etkinlik_sponsor_id INT IDENTITY(1,1) PRIMARY KEY,
                    etkinlik_id INT NOT NULL,
                    sponsor_id INT NOT NULL,
                    FOREIGN KEY (etkinlik_id) REFERENCES etkinlik(etkinlik_id) ON DELETE CASCADE,
                    FOREIGN KEY (sponsor_id) REFERENCES sponsor(sponsor_id) ON DELETE CASCADE
                )
            ";
            
            $conn->exec($etkinlikSponsorTable);
            
            echo "Sponsor tabloları başarıyla oluşturuldu!<br>";
            return true;
            
        } catch(PDOException $e) {
            echo "Tablo oluşturma hatası: " . $e->getMessage() . "<br>";
            return false;
        }
    }
    
    // Örnek sponsor verileri ekleme
    public function insertSampleSponsors() {
        $conn = $this->getConnection();
        
        if(!$conn) {
            return false;
        }
        
        try {
            // Önce sponsor tablosunda veri var mı kontrol et
            $checkQuery = "SELECT COUNT(*) FROM sponsor";
            $stmt = $conn->prepare($checkQuery);
            $stmt->execute();
            $count = $stmt->fetchColumn();
            
            if($count == 0) {
                // Örnek sponsor verileri
                $sponsors = [
                    ['TechCorp', 'Ana Sponsor', 'info@techcorp.com - 0212 123 45 67'],
                    ['MediaPlus', 'Medya Sponsor', 'contact@mediaplus.com - 0212 987 65 43'],
                    ['EventSupport', 'Destek Sponsor', 'support@eventsupport.com - 0212 555 44 33'],
                    ['DigitalArt', 'Teknoloji Sponsor', 'hello@digitalart.com - 0212 777 88 99']
                ];
                
                $insertQuery = "INSERT INTO sponsor (sponsor_adi, sponsor_turu, iletisim) VALUES (?, ?, ?)";
                $stmt = $conn->prepare($insertQuery);
                
                foreach($sponsors as $sponsor) {
                    $stmt->execute($sponsor);
                }
                
                echo "Örnek sponsor verileri eklendi!<br>";
            }
            
            return true;
            
        } catch(PDOException $e) {
            echo "Sponsor veri ekleme hatası: " . $e->getMessage() . "<br>";
            return false;
        }
    }
    
    // Tüm tabloları oluşturma ve veri ekleme
    public function setupDatabase() {
        echo "<h3>Veritabanı Kurulumu</h3>";
        
        // Bağlantı testi
        if(!$this->testConnection()) {
            return false;
        }
        
        echo "<br>";
        
        // Sponsor tablolarını oluştur
        if($this->createSponsorTables()) {
            // Örnek verileri ekle
            $this->insertSampleSponsors();
        }
        
        echo "<br><strong>Kurulum tamamlandı! Artık sponsor sistemi kullanılabilir.</strong>";
        return true;
    }
}
?>