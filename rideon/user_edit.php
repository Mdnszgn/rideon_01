<?php
session_start();

// Giriş kontrolü
if (!isset($_SESSION['kullanici_id']) || $_SESSION['rol'] !== 'admin') {
    header("Location: login_unified.php");
    exit;
}

require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

$message = '';
$error = '';
$user = null;

// Kullanıcı ID kontrolü
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: users.php");
    exit;
}

$user_id = (int)$_GET['id'];

// Kullanıcı bilgilerini getir
$query = "SELECT * FROM users WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $user_id);
$stmt->execute();

if ($stmt->rowCount() == 0) {
    header("Location: users.php");
    exit;
}

$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Form gönderildiğinde
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $ad_soyad = trim($_POST['ad_soyad']);
    $email = trim($_POST['email']);
    $rol = $_POST['rol'];
    $durum = $_POST['durum'] ?? ($user['durum'] ?? 'pasif');
    $telefon = trim($_POST['telefon']);
    $adres = trim($_POST['adres']);
    $yeni_sifre = trim($_POST['yeni_sifre']);
    
    if (empty($ad_soyad) || empty($email) || empty($rol)) {
        $error = 'Lütfen gerekli alanları doldurun.';
    } else {
        // Email benzersizlik kontrolü (kendi email'i hariç)
        $check_query = "SELECT id FROM users WHERE email = :email AND id != :id";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(':email', $email);
        $check_stmt->bindParam(':id', $user_id);
        $check_stmt->execute();
        
        if ($check_stmt->rowCount() > 0) {
            $error = 'Bu email adresi başka bir kullanıcı tarafından kullanılıyor.';
        } else {
            // Güncelleme sorgusu
            if (!empty($yeni_sifre)) {
                // Şifre değiştirilecek
                $hashed_password = password_hash($yeni_sifre, PASSWORD_DEFAULT);
                $query = "UPDATE users SET ad_soyad = :ad_soyad, email = :email, rol = :rol, durum = :durum, 
                         telefon = :telefon, adres = :adres, sifre = :sifre, updated_at = NOW() 
                         WHERE id = :id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':sifre', $hashed_password);
            } else {
                // Şifre değiştirilmeyecek
                $query = "UPDATE users SET ad_soyad = :ad_soyad, email = :email, rol = :rol, durum = :durum, 
                         telefon = :telefon, adres = :adres, updated_at = NOW() 
                         WHERE id = :id";
                $stmt = $db->prepare($query);
            }
            
            $stmt->bindParam(':ad_soyad', $ad_soyad);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':rol', $rol);
            $stmt->bindParam(':durum', $durum);
            $stmt->bindParam(':telefon', $telefon);
            $stmt->bindParam(':adres', $adres);
            $stmt->bindParam(':id', $user_id);
            
            if ($stmt->execute()) {
                $message = 'Kullanıcı başarıyla güncellendi.';
                // Güncel bilgileri yeniden yükle
                $stmt = $db->prepare("SELECT * FROM users WHERE id = :id");
                $stmt->bindParam(':id', $user_id);
                $stmt->execute();
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
            } else {
                $error = 'Kullanıcı güncellenirken hata oluştu.';
            }
        }
    }
}

$page_title = "Kullanıcı Düzenle";
include 'templates/header1.php';
include 'templates/sidebar1.php';
?>

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Kullanıcı Düzenle</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="index.php">Ana Sayfa</a></li>
                        <li class="breadcrumb-item"><a href="users.php">Kullanıcılar</a></li>
                        <li class="breadcrumb-item active">Kullanıcı Düzenle</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">
            <?php if (!empty($message)): ?>
                <div class="alert alert-success alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <div class="row">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Kullanıcı Bilgilerini Düzenle</h3>
                        </div>
                        <div class="card-body">
                            <form method="post">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="ad_soyad">Ad Soyad *</label>
                                            <input type="text" class="form-control" id="ad_soyad" name="ad_soyad" 
                                                   value="<?php echo htmlspecialchars($user['ad_soyad']); ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="email">Email *</label>
                                            <input type="email" class="form-control" id="email" name="email" 
                                                   value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="rol">Rol *</label>
                                            <select class="form-control" id="rol" name="rol" required>
                                                <option value="admin" <?php echo $user['rol'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                                                <option value="sofor" <?php echo $user['rol'] == 'sofor' ? 'selected' : ''; ?>>Şoför</option>
                                                <option value="yolcu" <?php echo $user['rol'] == 'yolcu' ? 'selected' : ''; ?>>Yolcu</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="durum">Durum</label>
                                            <select class="form-control" id="durum" name="durum">
                                                <option value="aktif" <?php echo ($user['durum'] ?? 'pasif') == 'aktif' ? 'selected' : ''; ?>>Aktif</option>
                                                <option value="pasif" <?php echo ($user['durum'] ?? 'pasif') != 'aktif' ? 'selected' : ''; ?>>Pasif</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="telefon">Telefon</label>
                                    <input type="text" class="form-control" id="telefon" name="telefon" 
                                           value="<?php echo htmlspecialchars($user['telefon'] ?? ''); ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label for="adres">Adres</label>
                                    <textarea class="form-control" id="adres" name="adres" rows="3"><?php echo htmlspecialchars($user['adres'] ?? ''); ?></textarea>
                                </div>
                                
                                <div class="form-group">
                                    <label for="yeni_sifre">Yeni Şifre (Boş bırakılırsa değişmez)</label>
                                    <input type="password" class="form-control" id="yeni_sifre" name="yeni_sifre" 
                                           placeholder="Yeni şifre giriniz">
                                </div>
                                
                                <div class="form-group">
                                    <button type="submit" class="btn btn-primary">Güncelle</button>
                                    <a href="users.php" class="btn btn-secondary">İptal</a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Kullanıcı Bilgileri</h3>
                        </div>
                        <div class="card-body">
                            <p><strong>Kayıt Tarihi:</strong><br>
                            <?php echo date('d.m.Y H:i', strtotime($user['created_at'])); ?></p>
                            
                            <?php if (!empty($user['updated_at'])): ?>
                            <p><strong>Son Güncelleme:</strong><br>
                            <?php echo date('d.m.Y H:i', strtotime($user['updated_at'])); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<?php include 'templates/footer1.php'; ?>
