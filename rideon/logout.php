<?php
session_start();

// Çıkış logu kaydet (session temizlenmeden önce)
if (isset($_SESSION['kullanici_id']) && isset($_SESSION['email'])) {
    require_once 'config/database.php';
    require_once 'config/logger.php';
    
    $database = new Database();
    $db = $database->getConnection();
    $logger = new Logger($db);
    
    $logger->logLogout($_SESSION['kullanici_id'], $_SESSION['email']);
}

// Tüm session değişkenlerini temizle
$_SESSION = array();

// Session cookie'sini sil
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Session'ı yok et
session_destroy();

// Login sayfasına yönlendir
header("Location: login_unified.php");
exit;
?>
