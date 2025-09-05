<?php
session_start();

// Giriş kontrolü
if (!isset($_SESSION['kullanici_id'])) {
    header("Location: login_unified.php");
    exit;
}

require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

$user_id = $_SESSION['kullanici_id'];
$rol = $_SESSION['rol'];
$ad_soyad = $_SESSION['ad_soyad'];

$error = '';
$success = '';

// Kullanıcı bilgilerini getir
$query = "SELECT * FROM users WHERE id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Form gönderildiğinde
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $ad_soyad = trim($_POST['ad_soyad']);
    $email = trim($_POST['email']);
    $telefon = trim($_POST['telefon']);
    $adres = trim($_POST['adres']);
    $mevcut_sifre = $_POST['mevcut_sifre'];
    $yeni_sifre = $_POST['yeni_sifre'];
    $yeni_sifre_tekrar = $_POST['yeni_sifre_tekrar'];
    
    // Temel validasyon
    if (empty($ad_soyad) || empty($email)) {
        $error = 'Ad Soyad ve Email alanları zorunludur.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Geçerli bir email adresi giriniz.';
    } else {
        try {
            $db->beginTransaction();
            
            // Email benzersizlik kontrolü (kendi email'i hariç)
            if ($email !== $user['email']) {
                $email_check = "SELECT id FROM users WHERE email = :email AND id != :user_id";
                $stmt_check = $db->prepare($email_check);
                $stmt_check->bindParam(':email', $email);
                $stmt_check->bindParam(':user_id', $user_id);
                $stmt_check->execute();
                
                if ($stmt_check->rowCount() > 0) {
                    $error = 'Bu email adresi başka bir kullanıcı tarafından kullanılıyor.';
                    $db->rollBack();
                }
            }
            
            if (empty($error)) {
                // Şifre değişikliği kontrolü
                $password_changed = false;
                if (!empty($mevcut_sifre) && !empty($yeni_sifre)) {
                    // Mevcut şifre kontrolü
                    if (!password_verify($mevcut_sifre, $user['sifre'])) {
                        $error = 'Mevcut şifre hatalı.';
                        $db->rollBack();
                    } elseif ($yeni_sifre !== $yeni_sifre_tekrar) {
                        $error = 'Yeni şifreler eşleşmiyor.';
                        $db->rollBack();
                    } elseif (strlen($yeni_sifre) < 6) {
                        $error = 'Yeni şifre en az 6 karakter olmalıdır.';
                        $db->rollBack();
                    } else {
                        $password_changed = true;
                    }
                }
                
                if (empty($error)) {
                    // Kullanıcı bilgilerini güncelle
                    if ($password_changed) {
                        $update_query = "UPDATE users SET ad_soyad = :ad_soyad, email = :email, telefon = :telefon, adres = :adres, sifre = :sifre WHERE id = :user_id";
                        $hashed_password = password_hash($yeni_sifre, PASSWORD_DEFAULT);
                    } else {
                        $update_query = "UPDATE users SET ad_soyad = :ad_soyad, email = :email, telefon = :telefon, adres = :adres WHERE id = :user_id";
                    }
                    
                    $stmt_update = $db->prepare($update_query);
                    $stmt_update->bindParam(':ad_soyad', $ad_soyad);
                    $stmt_update->bindParam(':email', $email);
                    $stmt_update->bindParam(':telefon', $telefon);
                    $stmt_update->bindParam(':adres', $adres);
                    if ($password_changed) {
                        $stmt_update->bindParam(':sifre', $hashed_password);
                    }
                    $stmt_update->bindParam(':user_id', $user_id);
                    
                    if ($stmt_update->execute()) {
                        // Session bilgilerini güncelle
                        $_SESSION['ad_soyad'] = $ad_soyad;
                        $_SESSION['email'] = $email;
                        
                        $success = 'Bilgileriniz başarıyla güncellendi.';
                        
                        // Güncel kullanıcı bilgilerini yeniden getir
                        $stmt->execute();
                        $user = $stmt->fetch(PDO::FETCH_ASSOC);
                        
                        $db->commit();
                    } else {
                        $error = 'Bilgiler güncellenirken bir hata oluştu.';
                        $db->rollBack();
                    }
                }
            }
        } catch (PDOException $e) {
            $error = 'Veritabanı hatası: ' . $e->getMessage();
            $db->rollBack();
        }
    }
}

$page_title = "Bilgilerim";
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
                    <h1 class="m-0">Bilgilerim</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="#">Ana Sayfa</a></li>
                        <li class="breadcrumb-item active">Bilgilerim</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-user-edit mr-2"></i>
                                Profil Bilgileri
                            </h3>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($error)): ?>
                                <div class="alert alert-danger alert-dismissible">
                                    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
                                    <i class="fas fa-exclamation-triangle mr-2"></i><?php echo htmlspecialchars($error); ?>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($success)): ?>
                                <div class="alert alert-success alert-dismissible">
                                    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
                                    <i class="fas fa-check-circle mr-2"></i><?php echo htmlspecialchars($success); ?>
                                </div>
                            <?php endif; ?>
                            
                            <form method="post">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="ad_soyad">Ad Soyad <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="ad_soyad" name="ad_soyad" 
                                                   value="<?php echo htmlspecialchars($user['ad_soyad']); ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="email">Email <span class="text-danger">*</span></label>
                                            <input type="email" class="form-control" id="email" name="email" 
                                                   value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="telefon">Telefon</label>
                                            <input type="text" class="form-control" id="telefon" name="telefon" 
                                                   value="<?php echo htmlspecialchars($user['telefon'] ?? ''); ?>" 
                                                   placeholder="0555 123 4567">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="rol">Rol</label>
                                            <input type="text" class="form-control" id="rol" 
                                                   value="<?php 
                                                   $rol_text = '';
                                                   switch($user['rol']) {
                                                       case 'admin': $rol_text = 'Yönetici'; break;
                                                       case 'yolcu': $rol_text = 'Personel'; break;
                                                       case 'sofor': $rol_text = 'Şoför'; break;
                                                       default: $rol_text = 'Bilinmiyor';
                                                   }
                                                   echo $rol_text;
                                                   ?>" readonly>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="adres">Adres</label>
                                    <textarea class="form-control" id="adres" name="adres" rows="3" 
                                              placeholder="Adres bilgilerinizi giriniz"><?php echo htmlspecialchars($user['adres'] ?? ''); ?></textarea>
                                </div>
                                
                                <hr>
                                <h5><i class="fas fa-lock mr-2"></i>Şifre Değiştir</h5>
                                <p class="text-muted">Şifrenizi değiştirmek istemiyorsanız bu alanları boş bırakın.</p>
                                
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="mevcut_sifre">Mevcut Şifre</label>
                                            <input type="password" class="form-control" id="mevcut_sifre" name="mevcut_sifre" 
                                                   placeholder="Mevcut şifrenizi giriniz">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="yeni_sifre">Yeni Şifre</label>
                                            <input type="password" class="form-control" id="yeni_sifre" name="yeni_sifre" 
                                                   placeholder="Yeni şifrenizi giriniz">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="yeni_sifre_tekrar">Yeni Şifre Tekrar</label>
                                            <input type="password" class="form-control" id="yeni_sifre_tekrar" name="yeni_sifre_tekrar" 
                                                   placeholder="Yeni şifrenizi tekrar giriniz">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save mr-2"></i>Bilgileri Güncelle
                                    </button>
                                    <a href="<?php echo $rol === 'admin' ? 'index.php' : 'personel_panel.php'; ?>" class="btn btn-secondary">
                                        <i class="fas fa-arrow-left mr-2"></i>Geri Dön
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-info-circle mr-2"></i>
                                Hesap Bilgileri
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="text-center mb-3">
                                <img src="dist/img/user2-160x160.jpg" class="img-circle elevation-2" alt="User Image" style="width: 100px; height: 100px;">
                            </div>
                            
                            <ul class="list-group list-group-flush">
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <strong>Kullanıcı ID:</strong>
                                    <span class="badge badge-primary badge-pill">#<?php echo $user['id']; ?></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <strong>Kayıt Tarihi:</strong>
                                    <span><?php echo date('d.m.Y H:i', strtotime($user['created_at'])); ?></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <strong>Son Güncelleme:</strong>
                                    <span><?php echo isset($user['updated_at']) ? date('d.m.Y H:i', strtotime($user['updated_at'])) : 'Güncellenmedi'; ?></span>
                                </li>
                            </ul>
                            
                            <?php if ($rol === 'yolcu'): ?>
                                <div class="mt-3">
                                    <h6><i class="fas fa-bus mr-2"></i>Atanan Araç Bilgileri</h6>
                                    <?php
                                    // Personel için atanan araç bilgilerini getir
                                    $vehicle_query = "SELECT v.*, u.ad_soyad as sofor_adi, r.ad as rota_adi, s.durak_adi 
                                                    FROM passengers p 
                                                    LEFT JOIN vehicles v ON p.vehicle_id = v.id 
                                                    LEFT JOIN users u ON v.sofor_id = u.id 
                                                    LEFT JOIN routes r ON p.route_id = r.id 
                                                    LEFT JOIN stops s ON p.stop_id = s.id 
                                                    WHERE p.user_id = :user_id and p.durum = 'aktif'";
                                    $vehicle_stmt = $db->prepare($vehicle_query);
                                    $vehicle_stmt->bindParam(':user_id', $user_id);
                                    $vehicle_stmt->execute();
                                    $vehicle_info = $vehicle_stmt->fetch(PDO::FETCH_ASSOC);
                                    ?>
                                    
                                    <?php if ($vehicle_info): ?>
                                        <div class="alert alert-info">
                                            <p class="mb-1"><strong>Araç:</strong> <?php echo htmlspecialchars($vehicle_info['plaka']); ?></p>
                                            <p class="mb-1"><strong>Şoför:</strong> <?php echo htmlspecialchars($vehicle_info['sofor_adi'] ?? 'Atanmamış'); ?></p>
                                            <p class="mb-1"><strong>Rota:</strong> <?php echo htmlspecialchars($vehicle_info['rota_adi'] ?? 'Atanmamış'); ?></p>
                                            <p class="mb-0"><strong>Durak:</strong> <?php echo htmlspecialchars($vehicle_info['durak_adi'] ?? 'Atanmamış'); ?></p>
                                        </div>
                                    <?php else: ?>
                                        <div class="alert alert-warning">
                                            <i class="fas fa-exclamation-triangle mr-2"></i>
                                            Henüz bir araç veya rota atanmamış.
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<?php include 'templates/footer1.php'; ?>
