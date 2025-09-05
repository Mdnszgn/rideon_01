<?php
session_start();

// Giriş kontrolü
if (!isset($_SESSION['kullanici_id']) || $_SESSION['rol'] !== 'admin') {
    http_response_code(403);
    exit('Yetkisiz erişim');
}

require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

// Route ID kontrolü
$route_id = isset($_GET['route_id']) ? (int)$_GET['route_id'] : 0;

if ($route_id == 0) {
    http_response_code(400);
    exit('Geçersiz güzergah ID');
}

try {
    // Güzergaha ait aracı getir
    $query = "SELECT v.id, v.plaka, v.marka, v.model, v.kapasite, v.durum,
                     u.ad_soyad as sofor_adi
              FROM routes r
              LEFT JOIN vehicles v ON r.vehicle_id = v.id
              LEFT JOIN users u ON v.sofor_id = u.id
              WHERE r.id = :route_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':route_id', $route_id);
    $stmt->execute();
    $vehicle = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // JSON header
    header('Content-Type: application/json');
    
    if ($vehicle && $vehicle['id']) {
        echo json_encode([
            'success' => true,
            'vehicle' => $vehicle
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Bu güzergaha henüz araç atanmamış.'
        ]);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Veritabanı hatası']);
}
?>
