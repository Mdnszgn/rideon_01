<?php
session_start();

// Giriş kontrolü
if (!isset($_SESSION['kullanici_id']) || $_SESSION['rol'] !== 'admin') {
    header("Location: login_unified.php");
    exit;
}

require_once 'config/database.php';
require_once 'config/logger.php';

$database = new Database();
$db = $database->getConnection();
$logger = new Logger($db);

$message = '';
$error = '';

// Kullanıcı ekleme
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add') {
    $ad_soyad = trim($_POST['ad_soyad']);
    $email = trim($_POST['email']);
    $sifre = $_POST['sifre'];
    $rol = $_POST['rol'];
    $telefon = trim($_POST['telefon']);
    $adres = trim($_POST['adres']);
    
    if (empty($ad_soyad) || empty($email) || empty($sifre) || empty($rol)) {
        $error = 'Lütfen gerekli alanları doldurun.';
    } else {
        // E-posta kontrolü
        $check_query = "SELECT id FROM users WHERE email = :email";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(':email', $email);
        $check_stmt->execute();
        
        if ($check_stmt->rowCount() > 0) {
            $error = 'Bu e-posta adresi zaten kullanılıyor.';
        } else {
            $hashed_password = password_hash($sifre, PASSWORD_DEFAULT);
            
            $query = "INSERT INTO users (ad_soyad, email, sifre, rol, durum, telefon, adres) 
                      VALUES (:ad_soyad, :email, :sifre, :rol, :durum, :telefon, :adres)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':ad_soyad', $ad_soyad);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':sifre', $hashed_password);
            $stmt->bindParam(':rol', $rol);
            $durum = isset($_POST['durum']) ? $_POST['durum'] : 'pasif';
            $stmt->bindParam(':durum', $durum);
            $stmt->bindParam(':telefon', $telefon);
            $stmt->bindParam(':adres', $adres);
            
            if ($stmt->execute()) {
                $user_id = $db->lastInsertId();
                $new_values = [
                    'ad_soyad' => $ad_soyad,
                    'email' => $email,
                    'rol' => $rol,
                    'telefon' => $telefon,
                    'adres' => $adres
                ];
                
                // Log kaydı
                $logger->logCreate('users', $user_id, $new_values, "Yeni kullanıcı eklendi: $ad_soyad ($email)");
                
                $message = 'Kullanıcı başarıyla eklendi.';
            } else {
                $error = 'Kullanıcı eklenirken hata oluştu.';
            }
        }
    }
}

// Kullanıcı silme
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = $_GET['delete'];
    
    // Admin kendini silemesin
    if ($id == $_SESSION['kullanici_id']) {
        $error = 'Kendi hesabınızı silemezsiniz.';
    } else {
        // Silinmeden önce kullanıcı bilgilerini al
        $user_query = "SELECT ad_soyad, email, rol FROM users WHERE id = :id";
        $user_stmt = $db->prepare($user_query);
        $user_stmt->bindParam(':id', $id);
        $user_stmt->execute();
        $user_info = $user_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user_info) {
            $query = "DELETE FROM users WHERE id = :id AND rol != 'admin'";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $id);
            
            if ($stmt->execute()) {
                // Log kaydı
                $old_values = $user_info;
                $logger->logDelete('users', $id, $old_values, "Kullanıcı silindi: {$user_info['ad_soyad']} ({$user_info['email']})");
                
                $message = 'Kullanıcı başarıyla silindi.';
            } else {
                $error = 'Kullanıcı silinirken hata oluştu.';
            }
        } else {
            $error = 'Kullanıcı bulunamadı.';
        }
    }
}

// Hızlı onay
if (isset($_GET['approve']) && is_numeric($_GET['approve'])) {
    $id = (int)$_GET['approve'];
    $upd = $db->prepare("UPDATE users SET durum = 'aktif' WHERE id = :id AND rol != 'admin'");
    $upd->bindParam(':id', $id);
    if ($upd->execute()) {
        $message = 'Kullanıcı aktif edildi.';
    } else {
        $error = 'Kullanıcı aktif edilirken hata oluştu.';
    }
}

// Kullanıcıları listele
$query = "SELECT id, ad_soyad, email, rol, telefon, durum, created_at FROM users WHERE rol != 'admin' ORDER BY created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Kullanıcı Yönetimi";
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
                    <h1 class="m-0">Kullanıcı Yönetimi</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="index.php">Ana Sayfa</a></li>
                        <li class="breadcrumb-item active">Kullanıcılar</li>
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
                <div class="col-md-4">
                    <!-- Kullanıcı Ekleme Formu -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Yeni Kullanıcı Ekle</h3>
                        </div>
                        <div class="card-body">
                            <form method="post">
                                <input type="hidden" name="action" value="add">
                                
                                <div class="form-group">
                                    <label for="ad_soyad">Ad Soyad *</label>
                                    <input type="text" class="form-control" id="ad_soyad" name="ad_soyad" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="email">E-posta *</label>
                                    <input type="email" class="form-control" id="email" name="email" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="sifre">Şifre *</label>
                                    <input type="password" class="form-control" id="sifre" name="sifre" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="rol">Rol *</label>
                                    <select class="form-control" id="rol" name="rol" required>
                                        <option value="">Seçiniz</option>
                                        <option value="sofor">Şoför</option>
                                        <option value="yolcu">Yolcu</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label for="durum">Durum</label>
                                    <select class="form-control" id="durum" name="durum">
                                        <option value="aktif">Aktif</option>
                                        <option value="pasif" selected>Pasif</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label for="telefon">Telefon</label>
                                    <input type="text" class="form-control" id="telefon" name="telefon">
                                </div>
                                
                                <div class="form-group">
                                    <label for="adres">Adres</label>
                                    <textarea class="form-control" id="adres" name="adres" rows="3"></textarea>
                                </div>
                                
                                <button type="submit" class="btn btn-primary">Kullanıcı Ekle</button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-8">
                    <!-- Kullanıcı Listesi -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Kullanıcı Listesi</h3>
                        </div>
                        <div class="card-body">
                            <table id="usersTable" class="table table-bordered table-striped dataTable dtr-inline">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Ad Soyad</th>
                                        <th>E-posta</th>
                                        <th>Rol</th>
                                        <th>Telefon</th>
                                        <th>Durum</th>
                                        <th>Kayıt Tarihi</th>
                                        <th>İşlemler</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td><?php echo $user['id']; ?></td>
                                        <td><?php echo htmlspecialchars($user['ad_soyad']); ?></td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo $user['rol'] == 'sofor' ? 'success' : 'info'; ?>">
                                                <?php echo ucfirst($user['rol']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($user['telefon'] ?? '-'); ?></td>
                                        <td>
                                            <?php $d = $user['durum'] ?? 'pasif'; $cls = $d==='aktif' ? 'success' : 'secondary'; ?>
                                            <span class="badge badge-<?php echo $cls; ?>"><?php echo ucfirst($d); ?></span>
                                        </td>
                                        <td><?php echo date('d.m.Y H:i', strtotime($user['created_at'])); ?></td>
                                        <td>
                                            <a href="user_edit.php?id=<?php echo $user['id']; ?>" class="btn btn-sm btn-info">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <?php if (($user['durum'] ?? 'pasif') !== 'aktif'): ?>
                                            <a href="?approve=<?php echo $user['id']; ?>" class="btn btn-sm btn-success" title="Aktif Et">
                                                <i class="fas fa-check"></i>
                                            </a>
                                            <?php endif; ?>
                                            <a href="?delete=<?php echo $user['id']; ?>" class="btn btn-sm btn-danger" 
                                               onclick="return confirm('Bu kullanıcıyı silmek istediğinizden emin misiniz?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th>ID</th>
                                        <th>Ad Soyad</th>
                                        <th>E-posta</th>
                                        <th>Rol</th>
                                        <th>Telefon</th>
                                        <th>Durum</th>
                                        <th>Kayıt Tarihi</th>
                                        <th>İşlemler</th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<?php include 'templates/footer1.php'; ?>

<script>
$(function () {
    $("#usersTable").DataTable({
        "responsive": true, "lengthChange": true, "autoWidth": false,
        "buttons": ["copy", "csv", "excel", "pdf", "print", "colvis"]
    }).buttons().container().appendTo('#usersTable_wrapper .col-md-6:eq(0)');
});
</script>
