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

// Araç ekleme
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add') {
    $plaka = trim($_POST['plaka']);
    $marka = trim($_POST['marka']);
    $model = trim($_POST['model']);
    $kapasite = (int)$_POST['kapasite'];
    $sofor_id = !empty($_POST['sofor_id']) ? (int)$_POST['sofor_id'] : null;
    $durum = $_POST['durum'];
    
    if (empty($plaka) || empty($kapasite)) {
        $error = 'Lütfen gerekli alanları doldurun.';
    } else {
        // Plaka kontrolü
        $check_query = "SELECT id FROM vehicles WHERE plaka = :plaka";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(':plaka', $plaka);
        $check_stmt->execute();
        
        if ($check_stmt->rowCount() > 0) {
            $error = 'Bu plaka zaten kayıtlı.';
        } else {
            $query = "INSERT INTO vehicles (plaka, marka, model, kapasite, sofor_id, durum) 
                      VALUES (:plaka, :marka, :model, :kapasite, :sofor_id, :durum)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':plaka', $plaka);
            $stmt->bindParam(':marka', $marka);
            $stmt->bindParam(':model', $model);
            $stmt->bindParam(':kapasite', $kapasite);
            $stmt->bindParam(':sofor_id', $sofor_id);
            $stmt->bindParam(':durum', $durum);
            
            if ($stmt->execute()) {
                $vehicle_id = $db->lastInsertId();
                $new_values = [
                    'plaka' => $plaka,
                    'marka' => $marka,
                    'model' => $model,
                    'kapasite' => $kapasite,
                    'sofor_id' => $sofor_id,
                    'durum' => $durum
                ];
                
                // Log kaydı
                $logger->logCreate('vehicles', $vehicle_id, $new_values, "Yeni araç eklendi: $plaka ($marka $model)");
                
                $message = 'Araç başarıyla eklendi.';
            } else {
                $error = 'Araç eklenirken hata oluştu.';
            }
        }
    }
}

// Araç silme
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = $_GET['delete'];
    
    // Silinmeden önce araç bilgilerini al
    $vehicle_query = "SELECT plaka, marka, model FROM vehicles WHERE id = :id";
    $vehicle_stmt = $db->prepare($vehicle_query);
    $vehicle_stmt->bindParam(':id', $id);
    $vehicle_stmt->execute();
    $vehicle_info = $vehicle_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($vehicle_info) {
        $query = "DELETE FROM vehicles WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        
        if ($stmt->execute()) {
            // Log kaydı
            $old_values = $vehicle_info;
            $logger->logDelete('vehicles', $id, $old_values, "Araç silindi: {$vehicle_info['plaka']} ({$vehicle_info['marka']} {$vehicle_info['model']})");
            
            $message = 'Araç başarıyla silindi.';
        } else {
            $error = 'Araç silinirken hata oluştu.';
        }
    } else {
        $error = 'Araç bulunamadı.';
    }
}

// Şoförleri listele (select için) - sadece henüz araç atanmamış olanları
$sofor_query = "SELECT u.id, u.ad_soyad 
                FROM users u 
                WHERE u.rol = 'sofor' 
                AND u.id NOT IN (
                    SELECT DISTINCT v.sofor_id 
                    FROM vehicles v 
                    WHERE v.sofor_id IS NOT NULL
                )
                ORDER BY u.ad_soyad";
$sofor_stmt = $db->prepare($sofor_query);
$sofor_stmt->execute();
$soforler = $sofor_stmt->fetchAll(PDO::FETCH_ASSOC);

// Sıralama seçeneği
$sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'created_at';
$sort_order = isset($_GET['order']) ? $_GET['order'] : 'DESC';

// Araçları listele (doluluk oranı ile birlikte)
$query = "SELECT v.id, v.plaka, v.marka, v.model, v.kapasite, v.durum, v.created_at, 
          u.ad_soyad as sofor_adi,
          COALESCE(passenger_count.personel_sayisi, 0) as personel_sayisi
          FROM vehicles v 
          LEFT JOIN users u ON v.sofor_id = u.id 
          LEFT JOIN (
              SELECT vehicle_id, COUNT(*) as personel_sayisi 
              FROM passengers 
              GROUP BY vehicle_id
          ) passenger_count ON v.id = passenger_count.vehicle_id
          ORDER BY ";
          
// Sıralama seçenekleri
switch($sort_by) {
    case 'doluluk':
        $query .= "COALESCE(passenger_count.personel_sayisi, 0) / v.kapasite " . $sort_order;
        break;
    case 'kapasite':
        $query .= "v.kapasite " . $sort_order;
        break;
    case 'plaka':
        $query .= "v.plaka " . $sort_order;
        break;
    case 'durum':
        $query .= "v.durum " . $sort_order;
        break;
    default:
        $query .= "v.created_at " . $sort_order;
}
$stmt = $db->prepare($query);
$stmt->execute();
$vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Araç Yönetimi";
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
                    <h1 class="m-0">Araç Yönetimi</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="index.php">Ana Sayfa</a></li>
                        <li class="breadcrumb-item active">Araçlar</li>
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
                    <!-- Araç Ekleme Formu -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Yeni Araç Ekle</h3>
                        </div>
                        <div class="card-body">
                            <form method="post">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sort_by); ?>">
                                <input type="hidden" name="order" value="<?php echo htmlspecialchars($sort_order); ?>">
                                
                                <div class="form-group">
                                    <label for="plaka">Plaka *</label>
                                    <input type="text" class="form-control" id="plaka" name="plaka" required 
                                           placeholder="34 ABC 123">
                                </div>
                                
                                <div class="form-group">
                                    <label for="marka">Marka</label>
                                    <input type="text" class="form-control" id="marka" name="marka" 
                                           placeholder="Mercedes">
                                </div>
                                
                                <div class="form-group">
                                    <label for="model">Model</label>
                                    <input type="text" class="form-control" id="model" name="model" 
                                           placeholder="Sprinter">
                                </div>
                                
                                <div class="form-group">
                                    <label for="kapasite">Kapasite *</label>
                                    <input type="number" class="form-control" id="kapasite" name="kapasite" 
                                           min="1" max="50" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="sofor_id">Şoför</label>
                                    <select class="form-control" id="sofor_id" name="sofor_id">
                                        <option value="">Şoför Seçiniz</option>
                                        <?php foreach ($soforler as $sofor): ?>
                                            <option value="<?php echo $sofor['id']; ?>">
                                                <?php echo htmlspecialchars($sofor['ad_soyad']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label for="durum">Durum</label>
                                    <select class="form-control" id="durum" name="durum">
                                        <option value="aktif">Aktif</option>
                                        <option value="pasif">Pasif</option>
                                        <option value="bakim">Bakım</option>
                                    </select>
                                </div>
                                
                                <button type="submit" class="btn btn-primary">Araç Ekle</button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-8">
                    <!-- Doluluk Oranı Özeti -->
                    <div class="row mb-3">
                        <div class="col-md-3">
                            <div class="info-box">
                                <span class="info-box-icon bg-success"><i class="fas fa-bus"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Toplam Araç</span>
                                    <span class="info-box-number"><?php echo count($vehicles); ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="info-box">
                                <span class="info-box-icon bg-info"><i class="fas fa-users"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Toplam Kapasite</span>
                                    <span class="info-box-number"><?php echo array_sum(array_column($vehicles, 'kapasite')); ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="info-box">
                                <span class="info-box-icon bg-warning"><i class="fas fa-user-check"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Atanan Personel</span>
                                    <span class="info-box-number"><?php echo array_sum(array_column($vehicles, 'personel_sayisi')); ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="info-box">
                                <span class="info-box-icon bg-primary"><i class="fas fa-percentage"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Genel Doluluk</span>
                                    <span class="info-box-number">
                                        <?php
                                        $toplam_kapasite = array_sum(array_column($vehicles, 'kapasite'));
                                        $toplam_personel = array_sum(array_column($vehicles, 'personel_sayisi'));
                                        $genel_doluluk = $toplam_kapasite > 0 ? round(($toplam_personel / $toplam_kapasite) * 100, 1) : 0;
                                        echo $genel_doluluk . '%';
                                        ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                                         <!-- Araç Listesi -->
                     <div class="card">
                         <div class="card-header">
                             <h3 class="card-title">Araç Listesi</h3>
                         </div>
                         <div class="card-body">
                                                           <table id="vehiclesTable" class="table table-bordered table-striped dataTable dtr-inline">
                                 <thead>
                                     <tr>
                                         <th>ID</th>
                                         <th>Plaka</th>
                                         <th>Marka/Model</th>
                                         <th>Kapasite</th>
                                         <th>Doluluk Oranı</th>
                                         <th>Şoför</th>
                                         <th>Durum</th>
                                         <th>Kayıt Tarihi</th>
                                         <th>İşlemler</th>
                                     </tr>
                                 </thead>
                                 <tbody>
                                     <?php foreach ($vehicles as $vehicle): ?>
                                     <tr>
                                         <td><?php echo $vehicle['id']; ?></td>
                                         <td><strong><?php echo htmlspecialchars($vehicle['plaka']); ?></strong></td>
                                         <td><?php echo htmlspecialchars($vehicle['marka'] . ' ' . $vehicle['model']); ?></td>
                                         <td><?php echo $vehicle['kapasite']; ?> kişi</td>
                                         <td>
                                             <?php
                                             $personel_sayisi = $vehicle['personel_sayisi'];
                                             $kapasite = $vehicle['kapasite'];
                                             $doluluk_orani = $kapasite > 0 ? round(($personel_sayisi / $kapasite) * 100, 1) : 0;
                                             $doluluk_class = '';
                                             
                                             if ($doluluk_orani == 0) {
                                                 $doluluk_class = 'secondary';
                                             } elseif ($doluluk_orani <= 50) {
                                                 $doluluk_class = 'success';
                                             } elseif ($doluluk_orani <= 80) {
                                                 $doluluk_class = 'warning';
                                             } else {
                                                 $doluluk_class = 'danger';
                                             }
                                             ?>
                                             <div class="d-flex align-items-center">
                                                 <span class="badge badge-<?php echo $doluluk_class; ?> mr-2">
                                                     <?php echo $doluluk_orani; ?>%
                                                 </span>
                                                 <small class="text-muted">
                                                     (<?php echo $personel_sayisi; ?>/<?php echo $kapasite; ?>)
                                                 </small>
                                             </div>
                                         </td>
                                         <td><?php echo htmlspecialchars($vehicle['sofor_adi'] ?? 'Atanmamış'); ?></td>
                                         <td>
                                             <?php
                                             $durum_class = '';
                                             $durum_text = '';
                                             switch($vehicle['durum']) {
                                                 case 'aktif':
                                                     $durum_class = 'success';
                                                     $durum_text = 'Aktif';
                                                     break;
                                                 case 'pasif':
                                                     $durum_class = 'secondary';
                                                     $durum_text = 'Pasif';
                                                     break;
                                                 case 'bakim':
                                                     $durum_class = 'warning';
                                                     $durum_text = 'Bakım';
                                                     break;
                                             }
                                             ?>
                                             <span class="badge badge-<?php echo $durum_class; ?>">
                                                 <?php echo $durum_text; ?>
                                             </span>
                                         </td>
                                         <td><?php echo date('d.m.Y H:i', strtotime($vehicle['created_at'])); ?></td>
                                         <td>
                                             <a href="vehicle_edit.php?id=<?php echo $vehicle['id']; ?>&sort=<?php echo urlencode($sort_by); ?>&order=<?php echo urlencode($sort_order); ?>" class="btn btn-sm btn-info">
                                                 <i class="fas fa-edit"></i>
                                             </a>
                                             <a href="?delete=<?php echo $vehicle['id']; ?>&sort=<?php echo urlencode($sort_by); ?>&order=<?php echo urlencode($sort_order); ?>" class="btn btn-sm btn-danger" 
                                                onclick="return confirm('Bu aracı silmek istediğinizden emin misiniz?')">
                                                 <i class="fas fa-trash"></i>
                                             </a>
                                         </td>
                                     </tr>
                                     <?php endforeach; ?>
                                 </tbody>
                                 <tfoot>
                                     <tr>
                                         <th>ID</th>
                                         <th>Plaka</th>
                                         <th>Marka/Model</th>
                                         <th>Kapasite</th>
                                         <th>Doluluk Oranı</th>
                                         <th>Şoför</th>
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
    $("#vehiclesTable").DataTable({
        "responsive": true, "lengthChange": true, "autoWidth": false,
        "buttons": ["copy", "csv", "excel", "pdf", "print", "colvis"]
    }).buttons().container().appendTo('#vehiclesTable_wrapper .col-md-6:eq(0)');
});
</script>
