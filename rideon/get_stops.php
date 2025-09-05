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
    // Durakları getir
    $query = "SELECT id, durak_adi, sira FROM stops 
              WHERE route_id = :route_id 
              ORDER BY sira ASC, created_at ASC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':route_id', $route_id);
    $stmt->execute();
    $stops = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // JSON header
    header('Content-Type: application/json');
    echo json_encode($stops);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Veritabanı hatası']);
}
?>
