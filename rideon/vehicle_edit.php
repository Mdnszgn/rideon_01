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
$vehicle = null;

// Araç ID kontrolü
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: vehicles.php");
    exit;
}

$vehicle_id = (int)$_GET['id'];

// Araç bilgilerini getir
$query = "SELECT v.*, u.ad_soyad as sofor_adi FROM vehicles v 
          LEFT JOIN users u ON v.sofor_id = u.id 
          WHERE v.id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $vehicle_id);
$stmt->execute();

if ($stmt->rowCount() == 0) {
    header("Location: vehicles.php");
    exit;
}

$vehicle = $stmt->fetch(PDO::FETCH_ASSOC);

// Şoförleri listele (select için) - mevcut şoför + henüz araç atanmamış olanları
$drivers_query = "SELECT u.id, u.ad_soyad, u.email 
                  FROM users u 
                  WHERE u.rol = 'sofor' 
                  AND (u.id = :current_sofor_id OR u.id NOT IN (
                      SELECT DISTINCT v.sofor_id 
                      FROM vehicles v 
                      WHERE v.sofor_id IS NOT NULL
                  ))
                  ORDER BY u.ad_soyad";
$drivers_stmt = $db->prepare($drivers_query);
$drivers_stmt->bindParam(':current_sofor_id', $vehicle['sofor_id']);
$drivers_stmt->execute();
$drivers = $drivers_stmt->fetchAll(PDO::FETCH_ASSOC);

// Form gönderildiğinde
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $plaka = trim($_POST['plaka']);
    $marka = trim($_POST['marka']);
    $model = trim($_POST['model']);
    $kapasite = (int)$_POST['kapasite'];
    $sofor_id = !empty($_POST['sofor_id']) ? (int)$_POST['sofor_id'] : null;
    $durum = $_POST['durum'];
    if (empty($plaka) || empty($marka) || empty($model) || empty($kapasite)) {
        $error = 'Lütfen gerekli alanları doldurun.';
    } else {
        // Plaka benzersizlik kontrolü (kendi plakası hariç)
        $check_query = "SELECT id FROM vehicles WHERE plaka = :plaka AND id != :id";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(':plaka', $plaka);
        $check_stmt->bindParam(':id', $vehicle_id);
        $check_stmt->execute();
        
        if ($check_stmt->rowCount() > 0) {
            $error = 'Bu plaka başka bir araç tarafından kullanılıyor.';
        } else {
            // Güncelleme sorgusu
            $query = "UPDATE vehicles SET plaka = :plaka, marka = :marka, model = :model, 
                     kapasite = :kapasite, sofor_id = :sofor_id, durum = :durum, 
                     updated_at = NOW() WHERE id = :id";
            $stmt = $db->prepare($query);
            
            $stmt->bindParam(':plaka', $plaka);
            $stmt->bindParam(':marka', $marka);
            $stmt->bindParam(':model', $model);
            $stmt->bindParam(':kapasite', $kapasite);
            $stmt->bindValue(':sofor_id', $sofor_id, PDO::PARAM_INT);
            $stmt->bindParam(':durum', $durum);
            $stmt->bindParam(':id', $vehicle_id);
            
            if ($stmt->execute()) {
                $message = 'Araç başarıyla güncellendi.';
                // Güncel bilgileri yeniden yükle
                $stmt = $db->prepare("SELECT v.*, u.ad_soyad as sofor_adi FROM vehicles v 
                                     LEFT JOIN users u ON v.sofor_id = u.id 
                                     WHERE v.id = :id");
                $stmt->bindParam(':id', $vehicle_id);
                $stmt->execute();
                $vehicle = $stmt->fetch(PDO::FETCH_ASSOC);
            } else {
                $error = 'Araç güncellenirken hata oluştu.';
            }
        }
    }
}

$page_title = "Araç Düzenle";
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
                    <h1 class="m-0">Araç Düzenle</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="index.php">Ana Sayfa</a></li>
                        <li class="breadcrumb-item"><a href="vehicles.php<?php 
                            $sort = isset($_GET['sort']) ? $_GET['sort'] : '';
                            $order = isset($_GET['order']) ? $_GET['order'] : '';
                            if (!empty($sort) || !empty($order)) {
                                echo '?' . http_build_query(array_filter([
                                    'sort' => $sort,
                                    'order' => $order
                                ]));
                            }
                        ?>">Araçlar</a></li>
                        <li class="breadcrumb-item active">Araç Düzenle</li>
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
                            <h3 class="card-title">Araç Bilgilerini Düzenle</h3>
                        </div>
                        <div class="card-body">
                            <form method="post">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="plaka">Plaka *</label>
                                            <input type="text" class="form-control" id="plaka" name="plaka" 
                                                   value="<?php echo htmlspecialchars($vehicle['plaka']); ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="kapasite">Kapasite *</label>
                                            <input type="number" class="form-control" id="kapasite" name="kapasite" 
                                                   value="<?php echo htmlspecialchars($vehicle['kapasite']); ?>" 
                                                   min="1" max="100" required>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="marka">Marka *</label>
                                            <input type="text" class="form-control" id="marka" name="marka" 
                                                   value="<?php echo htmlspecialchars($vehicle['marka']); ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="model">Model *</label>
                                            <input type="text" class="form-control" id="model" name="model" 
                                                   value="<?php echo htmlspecialchars($vehicle['model']); ?>" required>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="sofor_id">Şoför</label>
                                            <select class="form-control" id="sofor_id" name="sofor_id">
                                                <option value="">Şoför Seçiniz</option>
                                                <?php foreach ($drivers as $driver): ?>
                                                    <option value="<?php echo $driver['id']; ?>" 
                                                            <?php echo $vehicle['sofor_id'] == $driver['id'] ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($driver['ad_soyad'] . ' (' . $driver['email'] . ')'); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="durum">Durum *</label>
                                            <select class="form-control" id="durum" name="durum" required>
                                                <option value="aktif" <?php echo $vehicle['durum'] == 'aktif' ? 'selected' : ''; ?>>Aktif</option>
                                                <option value="pasif" <?php echo $vehicle['durum'] == 'pasif' ? 'selected' : ''; ?>>Pasif</option>
                                                <option value="bakim" <?php echo $vehicle['durum'] == 'bakim' ? 'selected' : ''; ?>>Bakım</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <button type="submit" class="btn btn-primary">Güncelle</button>
                                    <a href="vehicles.php<?php 
                                        $sort = isset($_GET['sort']) ? $_GET['sort'] : '';
                                        $order = isset($_GET['order']) ? $_GET['order'] : '';
                                        if (!empty($sort) || !empty($order)) {
                                            echo '?' . http_build_query(array_filter([
                                                'sort' => $sort,
                                                'order' => $order
                                            ]));
                                        }
                                    ?>" class="btn btn-secondary">İptal</a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Araç Bilgileri</h3>
                        </div>
                        <div class="card-body">
                            <p><strong>Kayıt Tarihi:</strong><br>
                            <?php echo date('d.m.Y H:i', strtotime($vehicle['created_at'])); ?></p>
                            
                            <?php if (!empty($vehicle['updated_at'])): ?>
                            <p><strong>Son Güncelleme:</strong><br>
                            <?php echo date('d.m.Y H:i', strtotime($vehicle['updated_at'])); ?></p>
                            <?php endif; ?>
                            
                            <?php if (!empty($vehicle['sofor_adi'])): ?>
                            <p><strong>Mevcut Şoför:</strong><br>
                            <?php echo htmlspecialchars($vehicle['sofor_adi']); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<?php include 'templates/footer1.php'; ?>
