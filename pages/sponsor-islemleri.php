<?php
// SESSION'I BAŞLAT
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Admin kontrolü
if(!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: login.php');
    exit;
}

include_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Bağlantı kontrolü
if($db === null) {
    $_SESSION['error_message'] = 'Veritabanı bağlantısı kurulamadı.';
    header('Location: sponsorlar.php');
    exit;
}

// Sponsor ekleme işlemi
if(isset($_POST['add_sponsor'])) {
    $sponsor_adi = trim($_POST['sponsor_adi']);
    $sponsor_turu = trim($_POST['sponsor_turu']);
    $iletisim = trim($_POST['iletisim']);
    
    // Validation
    if(empty($sponsor_adi) || empty($sponsor_turu)) {
        $_SESSION['error_message'] = 'Sponsor adı ve türü zorunludur.';
        header('Location: sponsorlar.php');
        exit;
    }
    
    try {
        // Aynı isimde sponsor var mı kontrol et
        $check_query = "SELECT COUNT(*) FROM sponsor WHERE sponsor_adi = ?";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->execute([$sponsor_adi]);
        
        if($check_stmt->fetchColumn() > 0) {
            $_SESSION['error_message'] = 'Bu isimde bir sponsor zaten mevcut.';
            header('Location: sponsorlar.php');
            exit;
        }
        
        // Sponsor ekle
        $query = "INSERT INTO sponsor (sponsor_adi, sponsor_turu, iletisim) VALUES (?, ?, ?)";
        $stmt = $db->prepare($query);
        $stmt->execute([$sponsor_adi, $sponsor_turu, $iletisim]);
        
        $_SESSION['success_message'] = 'Sponsor başarıyla eklendi.';
        
    } catch(Exception $e) {
        $_SESSION['error_message'] = 'Sponsor eklenirken hata oluştu: ' . $e->getMessage();
    }
    
    header('Location: sponsorlar.php');
    exit;
}

// Sponsor güncelleme işlemi
if(isset($_POST['update_sponsor'])) {
    $sponsor_id = (int)$_POST['sponsor_id'];
    $sponsor_adi = trim($_POST['sponsor_adi']);
    $sponsor_turu = trim($_POST['sponsor_turu']);
    $iletisim = trim($_POST['iletisim']);
    
    // Validation
    if(empty($sponsor_adi) || empty($sponsor_turu)) {
        $_SESSION['error_message'] = 'Sponsor adı ve türü zorunludur.';
        header('Location: sponsorlar.php');
        exit;
    }
    
    try {
        // Aynı isimde başka sponsor var mı kontrol et
        $check_query = "SELECT COUNT(*) FROM sponsor WHERE sponsor_adi = ? AND sponsor_id != ?";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->execute([$sponsor_adi, $sponsor_id]);
        
        if($check_stmt->fetchColumn() > 0) {
            $_SESSION['error_message'] = 'Bu isimde başka bir sponsor zaten mevcut.';
            header('Location: sponsorlar.php');
            exit;
        }
        
        // Sponsor güncelle
        $query = "UPDATE sponsor SET sponsor_adi = ?, sponsor_turu = ?, iletisim = ? WHERE sponsor_id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$sponsor_adi, $sponsor_turu, $iletisim, $sponsor_id]);
        
        $_SESSION['success_message'] = 'Sponsor başarıyla güncellendi.';
        
    } catch(Exception $e) {
        $_SESSION['error_message'] = 'Sponsor güncellenirken hata oluştu: ' . $e->getMessage();
    }
    
    header('Location: sponsorlar.php');
    exit;
}

// Etkinliğe sponsor ekleme işlemi
if(isset($_POST['add_event_sponsor'])) {
    $etkinlik_id = (int)$_POST['etkinlik_id'];
    $sponsor_id = (int)$_POST['sponsor_id'];
    
    try {
        // Zaten var mı kontrol et
        $check_query = "SELECT COUNT(*) FROM etkinlik_sponsoru WHERE etkinlik_id = ? AND sponsor_id = ?";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->execute([$etkinlik_id, $sponsor_id]);
        
        if($check_stmt->fetchColumn() > 0) {
            $_SESSION['error_message'] = 'Bu sponsor zaten bu etkinliğe eklenmiş.';
        } else {
            // Etkinlik-sponsor ilişkisi ekle
            $query = "INSERT INTO etkinlik_sponsoru (etkinlik_id, sponsor_id) VALUES (?, ?)";
            $stmt = $db->prepare($query);
            $stmt->execute([$etkinlik_id, $sponsor_id]);
            
            $_SESSION['success_message'] = 'Sponsor etkinliğe başarıyla eklendi.';
        }
        
    } catch(Exception $e) {
        $_SESSION['error_message'] = 'Sponsor eklenirken hata oluştu: ' . $e->getMessage();
    }
    
    header('Location: etkinlik-detay.php?id=' . $etkinlik_id);
    exit;
}

// Etkinlikten sponsor çıkarma işlemi
if(isset($_POST['remove_event_sponsor'])) {
    $etkinlik_id = (int)$_POST['etkinlik_id'];
    $sponsor_id = (int)$_POST['sponsor_id'];
    
    try {
        $query = "DELETE FROM etkinlik_sponsoru WHERE etkinlik_id = ? AND sponsor_id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$etkinlik_id, $sponsor_id]);
        
        $_SESSION['success_message'] = 'Sponsor etkinlikten başarıyla çıkarıldı.';
        
    } catch(Exception $e) {
        $_SESSION['error_message'] = 'Sponsor çıkarılırken hata oluştu: ' . $e->getMessage();
    }
    
    header('Location: etkinlik-detay.php?id=' . $etkinlik_id);
    exit;
}

// Eğer buraya kadar geldiyse, geçersiz istek
$_SESSION['error_message'] = 'Geçersiz işlem.';
header('Location: sponsorlar.php');
exit;
?>