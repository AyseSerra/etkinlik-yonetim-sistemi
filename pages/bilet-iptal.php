<?php
session_start();
include_once '../config/database.php';

header('Content-Type: application/json');

// Admin kontrolü
if(!isset($_SESSION['admin'])) {
    echo json_encode(['success' => false, 'message' => 'Yetki yok']);
    exit;
}

if($_SERVER['REQUEST_METHOD'] != 'POST' || !isset($_POST['bilet_id'])) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek']);
    exit;
}

$bilet_id = (int)$_POST['bilet_id'];

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Bileti iptal et
    $query = "UPDATE bilet SET bilet_durumu = 'iptal' WHERE bilet_id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$bilet_id]);
    
    if($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Bilet başarıyla iptal edildi']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Bilet bulunamadı']);
    }
    
} catch(Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
}
?>