<?php
// test-db.php - Bu dosyayi etkinlik-yonetim klasoru icine koyun ve calistirin

echo "<h2>SQL Server Bağlantı Testi - Windows Authentication</h2>";

// Gerekli extension kontrolu
if (!extension_loaded('pdo_sqlsrv')) {
    echo "<div style='color: red;'>❌ PDO_SQLSRV extension yuklu degil!</div>";
    echo "<p>XAMPP'te SQL Server icin gerekli extensionlar:</p>";
    echo "<ul><li>extension=pdo_sqlsrv</li><li>extension=sqlsrv</li></ul>";
    echo "<p>php.ini dosyasinda bu satirlari aktif edin ve Apache'yi yeniden baslatin.</p>";
    exit;
} else {
    echo "<div style='color: green;'>✅ PDO_SQLSRV extension yuklu</div>";
}

// Windows Authentication test
$database_name = "Etkinlik_Yonetim_Sistemi";
$server_options = [
    "localhost",
    ".\SQLEXPRESS", 
    "(localdb)\MSSQLLocalDB",
    "localhost\SQLEXPRESS"
];

foreach($server_options as $server) {
    echo "<h3>Test Server: $server</h3>";
    
    try {
        $dsn = "sqlsrv:server=$server;Database=$database_name;TrustServerCertificate=true";
        echo "<p>DSN: $dsn</p>";
        
        $pdo = new PDO($dsn, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::SQLSRV_ATTR_ENCODING => PDO::SQLSRV_ENCODING_UTF8
        ]);
        
        echo "<div style='color: green;'>✅ Baglanti basarili!</div>";
        
        // Test sorgusu
        $stmt = $pdo->query("SELECT @@VERSION as version, SYSTEM_USER as current_user");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "<p><strong>SQL Server Version:</strong> " . substr($result['version'], 0, 100) . "...</p>";
        echo "<p><strong>Current User:</strong> " . $result['current_user'] . "</p>";
        
        // Veritabani kontrolu
        $stmt = $pdo->query("SELECT DB_NAME() as current_db");
        $db_result = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "<p><strong>Current Database:</strong> " . $db_result['current_db'] . "</p>";
        
        // Tablolari kontrol et
        $stmt = $pdo->query("SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_TYPE = 'BASE TABLE'");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if(count($tables) > 0) {
            echo "<div style='color: green;'>✅ Veritabaninda tablolar mevcut:</div>";
            echo "<ul>";
            foreach($tables as $table) {
                echo "<li>$table</li>";
            }
            echo "</ul>";
        } else {
            echo "<div style='color: orange;'>⚠️ Veritabaninda tablo bulunamadi</div>";
        }
        
        echo "<div style='background: #d4edda; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
        echo "<strong>✅ BAŞARILI BAĞLANTI BULUNDU!</strong><br>";
        echo "Server: <code>$server</code><br>";
        echo "Database: <code>$database_name</code><br>";
        echo "Bu ayarları config/database.php dosyasinda kullanin.";
        echo "</div>";
        
        break; // Basarili baglanti bulundu
        
    } catch(PDOException $e) {
        echo "<div style='color: red;'>❌ Baglanti basarisiz</div>";
        echo "<p><strong>Hata:</strong> " . $e->getMessage() . "</p>";
    }
    echo "<hr>";
}

// Sistem bilgileri
echo "<h3>Sistem Bilgileri</h3>";
echo "<p><strong>PHP Version:</strong> " . phpversion() . "</p>";
echo "<p><strong>Current Windows User:</strong> " . get_current_user() . "</p>";
echo "<p><strong>Server Software:</strong> " . $_SERVER['SERVER_SOFTWARE'] . "</p>";
echo "<p><strong>Yuklu PDO Driverlari:</strong> " . implode(', ', PDO::getAvailableDrivers()) . "</p>";

?>

<h3>Çözüm Önerileri</h3>
<div style="background: #f8f9fa; padding: 15px; border-radius: 5px; border-left: 4px solid #007bff;">
    <h4>1. SQL Server Servislerini Kontrol Edin</h4>
    <p>Command Prompt'ta (Admin olarak) şu komutları çalıştırın:</p>
    <pre>
sc query MSSQLSERVER
sc query "SQL Server (SQLEXPRESS)"
net start MSSQLSERVER
    </pre>
    
    <h4>2. SQL Server Configuration Manager</h4>
    <ul>
        <li>SQL Server Configuration Manager'ı açın</li>
        <li>SQL Server Network Configuration > Protocols for [Instance] > TCP/IP'yi Enable edin</li>
        <li>SQL Server Services'te ilgili servisleri başlatın</li>
    </ul>
    
    <h4>3. Windows Authentication Ayarları</h4>
    <ul>
        <li>SQL Server Management Studio'da server'a sağ tıklayın > Properties</li>
        <li>Security > Server authentication > "Windows Authentication mode" seçili olmalı</li>
        <li>Veya "SQL Server and Windows Authentication mode" seçin</li>
    </ul>
    
    <h4>4. Veritabanı Oluşturma</h4>
    <p>SSMS'te şu komutu çalıştırın:</p>
    <pre>CREATE DATABASE Etkinlik_Yonetim_Sistemi;</pre>
</div>