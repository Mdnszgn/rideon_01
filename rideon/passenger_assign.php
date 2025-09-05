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

// Personel atama
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'assign') {
    $user_id = (int)$_POST['user_id'];
    $vehicle_id = !empty($_POST['vehicle_id']) ? (int)$_POST['vehicle_id'] : null;
    $route_id = !empty($_POST['route_id']) ? (int)$_POST['route_id'] : null;
    $stop_id = !empty($_POST['stop_id']) ? (int)$_POST['stop_id'] : null;
    
    if (empty($user_id)) {
        $error = 'Lütfen personel seçin.';
    } else {
        // Önce bu personelin aktif ataması var mı kontrol et
        $check_query = "SELECT id FROM passengers WHERE user_id = :user_id AND durum = 'aktif'";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(':user_id', $user_id);
        $check_stmt->execute();
        
        if ($check_stmt->rowCount() > 0) {
            $error = 'Bu personelin zaten aktif bir ataması bulunuyor.';
        } else {
            $query = "INSERT INTO passengers (user_id, vehicle_id, route_id, stop_id, durum) 
                      VALUES (:user_id, :vehicle_id, :route_id, :stop_id, 'aktif')";
            $stmt = $db->prepare($query);
            $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
            $stmt->bindValue(':vehicle_id', $vehicle_id, PDO::PARAM_INT);
            $stmt->bindValue(':route_id', $route_id, PDO::PARAM_INT);
            $stmt->bindValue(':stop_id', $stop_id, PDO::PARAM_INT);
            
            if ($stmt->execute()) {
                $passenger_id = $db->lastInsertId();
                $new_values = [
                    'user_id' => $user_id,
                    'vehicle_id' => $vehicle_id,
                    'route_id' => $route_id,
                    'stop_id' => $stop_id,
                    'durum' => 'aktif'
                ];
                
                // Log kaydı
                $logger->logAssign('passengers', $passenger_id, $new_values, "Personel ataması yapıldı (ID: $passenger_id)");
                
                $message = 'Personel başarıyla atandı.';
            } else {
                $error = 'Personel atanırken hata oluştu.';
            }
        }
    }
}

// Atama güncelleme
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update') {
    $passenger_id = (int)$_POST['passenger_id'];
    $vehicle_id = !empty($_POST['vehicle_id']) ? (int)$_POST['vehicle_id'] : null;
    $route_id = !empty($_POST['route_id']) ? (int)$_POST['route_id'] : null;
    $stop_id = !empty($_POST['stop_id']) ? (int)$_POST['stop_id'] : null;
    $durum = $_POST['durum'];
    
    $query = "UPDATE passengers SET vehicle_id = :vehicle_id, route_id = :route_id, stop_id = :stop_id, 
              durum = :durum 
              WHERE id = :passenger_id";
    $stmt = $db->prepare($query);
    $stmt->bindValue(':passenger_id', $passenger_id, PDO::PARAM_INT);
    $stmt->bindValue(':vehicle_id', $vehicle_id, PDO::PARAM_INT);
    $stmt->bindValue(':route_id', $route_id, PDO::PARAM_INT);
    $stmt->bindValue(':stop_id', $stop_id, PDO::PARAM_INT);
    $stmt->bindValue(':durum', $durum);
    
    // Güncellemeden önce eski değerleri al
    $old_query = "SELECT vehicle_id, route_id, stop_id, durum FROM passengers WHERE id = :passenger_id";
    $old_stmt = $db->prepare($old_query);
    $old_stmt->bindValue(':passenger_id', $passenger_id, PDO::PARAM_INT);
    $old_stmt->execute();
    $old_values = $old_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($stmt->execute()) {
        // Log kaydı
        $new_values = [
            'vehicle_id' => $vehicle_id,
            'route_id' => $route_id,
            'stop_id' => $stop_id,
            'durum' => $durum
        ];
        $logger->logUpdate('passengers', $passenger_id, $old_values, $new_values, "Personel ataması güncellendi (ID: $passenger_id)");
        
        $message = 'Atama başarıyla güncellendi.';
    } else {
        $error = 'Atama güncellenirken hata oluştu.';
    }
}

// Atama silme
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'delete') {
    $passenger_id = (int)$_POST['passenger_id'];
    
    $query = "DELETE FROM passengers WHERE id = :passenger_id";
    $stmt = $db->prepare($query);
    $stmt->bindValue(':passenger_id', $passenger_id, PDO::PARAM_INT);
    
    // Silinmeden önce atama bilgilerini al
    $assignment_query = "SELECT p.vehicle_id, p.route_id, p.stop_id, p.durum, u.ad_soyad 
                        FROM passengers p 
                        LEFT JOIN users u ON p.user_id = u.id 
                        WHERE p.id = :passenger_id";
    $assignment_stmt = $db->prepare($assignment_query);
    $assignment_stmt->bindValue(':passenger_id', $passenger_id, PDO::PARAM_INT);
    $assignment_stmt->execute();
    $assignment_info = $assignment_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($assignment_info) {
        $query = "DELETE FROM passengers WHERE id = :passenger_id";
        $stmt = $db->prepare($query);
        $stmt->bindValue(':passenger_id', $passenger_id, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            // Log kaydı
            $old_values = $assignment_info;
            $logger->logDelete('passengers', $passenger_id, $old_values, "Personel ataması silindi: {$assignment_info['ad_soyad']}");
            
            $message = 'Atama başarıyla silindi.';
        } else {
            $error = 'Atama silinirken hata oluştu.';
        }
    } else {
        $error = 'Atama bulunamadı.';
    }
}

// Personelleri listele (select için) - zaten atanmış olanları hariç tut
$users_query = "SELECT u.id, u.ad_soyad, u.email 
                FROM users u 
                WHERE u.rol = 'yolcu' 
                AND u.id NOT IN (
                    SELECT DISTINCT p.user_id 
                    FROM passengers p 
                    WHERE p.durum = 'aktif'
                )
                ORDER BY u.ad_soyad";
$users_stmt = $db->prepare($users_query);
$users_stmt->execute();
$users = $users_stmt->fetchAll(PDO::FETCH_ASSOC);

// Araçları listele (select için)
$vehicles_query = "SELECT id, plaka, marka, model FROM vehicles WHERE durum = 'aktif' ORDER BY plaka";
$vehicles_stmt = $db->prepare($vehicles_query);
$vehicles_stmt->execute();
$vehicles = $vehicles_stmt->fetchAll(PDO::FETCH_ASSOC);

// Güzergahları listele (select için)
$routes_query = "SELECT id, ad FROM routes WHERE durum = 'aktif' ORDER BY ad";
$routes_stmt = $db->prepare($routes_query);
$routes_stmt->execute();
$routes = $routes_stmt->fetchAll(PDO::FETCH_ASSOC);

// Mevcut atamaları listele
$assignments_query = "SELECT 
                        p.id,
                        p.vehicle_id,
                        p.route_id,
                        p.stop_id,
                        p.durum,
                        u.ad_soyad,
                        u.email,
                        v.plaka,
                        v.marka,
                        v.model,
                        r.ad as route_adi,
                        s.durak_adi,
                        u_sofor.ad_soyad as sofor_adi
                      FROM passengers p
                      LEFT JOIN users u ON p.user_id = u.id
                      LEFT JOIN vehicles v ON p.vehicle_id = v.id
                      LEFT JOIN routes r ON p.route_id = r.id
                      LEFT JOIN stops s ON p.stop_id = s.id
                      LEFT JOIN users u_sofor ON v.sofor_id = u_sofor.id
                      ORDER BY p.created_at DESC";
$assignments_stmt = $db->prepare($assignments_query);
$assignments_stmt->execute();
$assignments = $assignments_stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Personel Atama";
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
                    <h1 class="m-0">Personel Atama</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="index.php">Ana Sayfa</a></li>
                        <li class="breadcrumb-item active">Personel Atama</li>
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
                    <!-- Personel Atama Formu -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Yeni Personel Atama</h3>
                        </div>
                        <div class="card-body">
                            <form method="post">
                                <input type="hidden" name="action" value="assign">
                                
                                <?php if (empty($users)): ?>
                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle"></i>
                                        <strong>Bilgi:</strong> Atanabilecek personel bulunmuyor. Tüm personeller zaten atanmış durumda.
                                    </div>
                                <?php else: ?>
                                    <div class="form-group">
                                        <label for="user_id">Personel *</label>
                                        <select class="form-control" id="user_id" name="user_id" required>
                                            <option value="">Personel Seçiniz</option>
                                            <?php foreach ($users as $user): ?>
                                                <option value="<?php echo $user['id']; ?>">
                                                    <?php echo htmlspecialchars($user['ad_soyad'] . ' (' . $user['email'] . ')'); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="form-group">
                                    <label for="route_id">Güzergah</label>
                                    <select class="form-control" id="route_id" name="route_id">
                                        <option value="">Güzergah Seçiniz</option>
                                        <?php foreach ($routes as $route): ?>
                                            <option value="<?php echo $route['id']; ?>">
                                                <?php echo htmlspecialchars($route['ad']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <!-- Araç bilgileri burada gösterilecek -->
                                <div id="vehicle_info"></div>
                                
                                <!-- Gizli araç ID alanı -->
                                <input type="hidden" id="vehicle_id" name="vehicle_id" value="">
                                
                                <div class="form-group">
                                    <label for="stop_id">Durak</label>
                                    <select class="form-control" id="stop_id" name="stop_id">
                                        <option value="">Önce Güzergah Seçiniz</option>
                                    </select>
                                </div>
                                

                                
                                <?php if (!empty($users)): ?>
                                    <button type="submit" class="btn btn-primary">Personel Ata</button>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-8">
                    <!-- Atama Listesi -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Personel Atama Listesi</h3>
                            <div class="card-tools">
                                <span class="badge badge-info">
                                    <i class="fas fa-users"></i>
                                    <?php echo count($assignments); ?> Atanmış Personel
                                </span>
                                <?php if (!empty($users)): ?>
                                    <span class="badge badge-success ml-2">
                                        <i class="fas fa-user-plus"></i>
                                        <?php echo count($users); ?> Atanabilir Personel
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="card-body">
                            <table id="assignmentsTable" class="table table-bordered table-striped dataTable dtr-inline">
                                <thead>
                                    <tr>
                                        <th>Personel</th>
                                        <th>Araç</th>
                                        <th>Güzergah</th>
                                        <th>Durak</th>
                                        <th>Şoför</th>
                                        <th>Durum</th>
                                        <th>İşlemler</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($assignments)): ?>
                                        <?php foreach ($assignments as $assignment): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($assignment['ad_soyad']); ?></strong><br>
                                                <small class="text-muted"><?php echo htmlspecialchars($assignment['email']); ?></small>
                                            </td>
                                            <td>
                                                <?php if ($assignment['plaka']): ?>
                                                    <?php echo htmlspecialchars($assignment['plaka']); ?><br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($assignment['marka'] . ' ' . $assignment['model']); ?></small>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($assignment['route_adi'] ?? '-'); ?></td>
                                            <td><?php echo htmlspecialchars($assignment['durak_adi'] ?? '-'); ?></td>
                                            <td><?php echo htmlspecialchars($assignment['sofor_adi'] ?? '-'); ?></td>
                                            <td>
                                                <?php
                                                $durum_class = '';
                                                $durum_text = '';
                                                switch($assignment['durum']) {
                                                    case 'aktif':
                                                        $durum_class = 'success';
                                                        $durum_text = 'Aktif';
                                                        break;
                                                    case 'pasif':
                                                        $durum_class = 'secondary';
                                                        $durum_text = 'Pasif';
                                                        break;
                                                }
                                                ?>
                                                <span class="badge badge-<?php echo $durum_class; ?>">
                                                    <?php echo $durum_text; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <button type="button" class="btn btn-sm btn-info" 
                                                        onclick="editAssignment(<?php echo htmlspecialchars(json_encode($assignment)); ?>)">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-danger" 
                                                        onclick="deleteAssignment(<?php echo $assignment['id']; ?>, '<?php echo htmlspecialchars($assignment['ad_soyad']); ?>')">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th>Personel</th>
                                        <th>Araç</th>
                                        <th>Güzergah</th>
                                        <th>Durak</th>
                                        <th>Şoför</th>
                                        <th>Durum</th>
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

<!-- Düzenleme Modal -->
<div class="modal fade" id="editModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Atama Düzenle</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form method="post" id="editForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="passenger_id" id="edit_passenger_id">
                    
                    <!-- Personel Bilgisi -->
                    <div class="alert alert-info">
                        <i class="fas fa-user"></i>
                        <strong>Personel:</strong> <span id="edit_personel_adi"></span>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <!-- Düzenleme modalında araç bilgileri burada gösterilecek -->
                            <div id="edit_vehicle_info"></div>
                            
                            <!-- Gizli araç ID alanı -->
                            <input type="hidden" id="edit_vehicle_id" name="vehicle_id" value="">
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="edit_route_id">Güzergah</label>
                                <select class="form-control" id="edit_route_id" name="route_id">
                                    <option value="">Güzergah Seçiniz</option>
                                    <?php foreach ($routes as $route): ?>
                                        <option value="<?php echo $route['id']; ?>">
                                            <?php echo htmlspecialchars($route['ad']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="edit_stop_id">Durak</label>
                                <select class="form-control" id="edit_stop_id" name="stop_id">
                                    <option value="">Önce Güzergah Seçiniz</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="edit_durum">Durum</label>
                                <select class="form-control" id="edit_durum" name="durum">
                                    <option value="aktif">Aktif</option>
                                    <option value="pasif">Pasif</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">İptal</button>
                    <button type="submit" class="btn btn-primary">Güncelle</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php include 'templates/footer1.php'; ?>

<script>
// Güzergah seçimi için event listener
document.getElementById('route_id').addEventListener('change', function() {
    const routeId = this.value;
    const vehicleInput = document.getElementById('vehicle_id');
    const stopSelect = document.getElementById('stop_id');
    
    // Önce araç ve durak seçimlerini sıfırla
    vehicleInput.value = '';
    stopSelect.innerHTML = '<option value="">Önce Güzergah Seçiniz</option>';
    
    if (routeId) {
        // AJAX ile güzergaha ait aracı getir
        fetch(`get_route_vehicle.php?route_id=${routeId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.vehicle) {
                    // Gizli araç ID alanına değer ata
                    vehicleInput.value = data.vehicle.id;
                    
                    // Araç bilgilerini göster
                    const vehicleInfo = document.getElementById('vehicle_info');
                    if (vehicleInfo) {
                        vehicleInfo.innerHTML = `
                            <div class="alert alert-info">
                                <i class="fas fa-bus"></i>
                                <strong>Güzergah Aracı:</strong> ${data.vehicle.plaka} - ${data.vehicle.marka} ${data.vehicle.model}
                                <br><small>Şoför: ${data.vehicle.sofor_adi || 'Atanmamış'}</small>
                            </div>
                        `;
                    }
                } else {
                    // Araç atanmamışsa bilgi ver
                    vehicleInput.value = '';
                    
                    const vehicleInfo = document.getElementById('vehicle_info');
                    if (vehicleInfo) {
                        vehicleInfo.innerHTML = `
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle"></i>
                                <strong>Uyarı:</strong> ${data.message}
                            </div>
                        `;
                    }
                }
            })
            .catch(error => {
                console.error('Araç bilgisi yükleme hatası:', error);
                vehicleInput.value = '';
                
                const vehicleInfo = document.getElementById('vehicle_info');
                if (vehicleInfo) {
                    vehicleInfo.innerHTML = `
                        <div class="alert alert-danger">
                            <i class="fas fa-times-circle"></i>
                            <strong>Hata:</strong> Araç bilgisi yüklenirken hata oluştu.
                        </div>
                    `;
                }
            });
        
        // AJAX ile durakları yükle
        fetch(`get_stops.php?route_id=${routeId}`)
            .then(response => response.json())
            .then(stops => {
                stopSelect.innerHTML = '<option value="">Durak Seçiniz</option>';
                stops.forEach(stop => {
                    const option = document.createElement('option');
                    option.value = stop.id;
                    option.textContent = `${stop.sira}. ${stop.durak_adi}`;
                    stopSelect.appendChild(option);
                });
            })
            .catch(error => {
                console.error('Durak yükleme hatası:', error);
                stopSelect.innerHTML = '<option value="">Hata oluştu</option>';
            });
    } else {
        // Güzergah seçilmediyse araç bilgilerini temizle
        vehicleInput.value = '';
        
        const vehicleInfo = document.getElementById('vehicle_info');
        if (vehicleInfo) {
            vehicleInfo.innerHTML = '';
        }
    }
});

// Düzenleme modalı için
function editAssignment(assignment) {
    console.log('Assignment data:', assignment); // Debug için
    
    document.getElementById('edit_passenger_id').value = assignment.id;
    document.getElementById('edit_personel_adi').textContent = assignment.ad_soyad + ' (' + assignment.email + ')';
    document.getElementById('edit_vehicle_id').value = assignment.vehicle_id || '';
    document.getElementById('edit_route_id').value = assignment.route_id || '';
    document.getElementById('edit_stop_id').value = assignment.stop_id || '';
    document.getElementById('edit_durum').value = assignment.durum;
    
    // Araç bilgilerini temizle ve gizli araç ID alanını sıfırla
    const editVehicleInfo = document.getElementById('edit_vehicle_info');
    if (editVehicleInfo) {
        editVehicleInfo.innerHTML = '';
    }
    
    const editVehicleInput = document.getElementById('edit_vehicle_id');
    if (editVehicleInput) {
        editVehicleInput.value = '';
    }

    // Düzenleme modalında güzergah değiştiğinde durakları yükle
    if (assignment.route_id) {
        loadStopsForEdit(assignment.route_id, assignment.stop_id);
        
        // Mevcut araç bilgilerini göster ve gizli araç ID alanına değer ata
        if (assignment.vehicle_id && assignment.plaka) {
            const vehicleInput = document.getElementById('edit_vehicle_id');
            vehicleInput.value = assignment.vehicle_id;
            
            const editVehicleInfo = document.getElementById('edit_vehicle_info');
            if (editVehicleInfo) {
                editVehicleInfo.innerHTML = `
                    <div class="alert alert-info">
                        <i class="fas fa-bus"></i>
                        <strong>Mevcut Araç:</strong> ${assignment.plaka} - ${assignment.marka || ''} ${assignment.model || ''}
                        <br><small>Şoför: ${assignment.sofor_adi || 'Atanmamış'}</small>
                    </div>
                `;
            }
        }
    } else {
        // Eğer güzergah yoksa araç bilgilerini temizle
        const editVehicleInfo = document.getElementById('edit_vehicle_info');
        if (editVehicleInfo) {
            editVehicleInfo.innerHTML = '';
        }
    }
    
    $('#editModal').modal('show');
}

// Düzenleme modalında durakları yükle
function loadStopsForEdit(routeId, selectedStopId) {
    const stopSelect = document.getElementById('edit_stop_id');
    
    if (routeId) {
        fetch(`get_stops.php?route_id=${routeId}`)
            .then(response => response.json())
            .then(stops => {
                stopSelect.innerHTML = '<option value="">Durak Seçiniz</option>';
                stops.forEach(stop => {
                    const option = document.createElement('option');
                    option.value = stop.id;
                    option.textContent = `${stop.sira}. ${stop.durak_adi}`;
                    if (stop.id == selectedStopId) {
                        option.selected = true;
                    }
                    stopSelect.appendChild(option);
                });
            })
            .catch(error => {
                console.error('Durak yükleme hatası:', error);
                stopSelect.innerHTML = '<option value="">Hata oluştu</option>';
            });
    } else {
        stopSelect.innerHTML = '<option value="">Önce Güzergah Seçiniz</option>';
    }
}

// Düzenleme modalında güzergah değiştiğinde araç ve durakları yükle
document.getElementById('edit_route_id').addEventListener('change', function() {
    const routeId = this.value;
    const vehicleInput = document.getElementById('edit_vehicle_id');
    
    // Önce araç seçimini sıfırla
    vehicleInput.value = '';
    
    if (routeId) {
        // AJAX ile güzergaha ait aracı getir
        fetch(`get_route_vehicle.php?route_id=${routeId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.vehicle) {
                    // Gizli araç ID alanına değer ata
                    vehicleInput.value = data.vehicle.id;
                    
                    // Araç bilgilerini göster
                    const editVehicleInfo = document.getElementById('edit_vehicle_info');
                    if (editVehicleInfo) {
                        editVehicleInfo.innerHTML = `
                            <div class="alert alert-info">
                                <i class="fas fa-bus"></i>
                                <strong>Güzergah Aracı:</strong> ${data.vehicle.plaka} - ${data.vehicle.marka} ${data.vehicle.model}
                                <br><small>Şoför: ${data.vehicle.sofor_adi || 'Atanmamış'}</small>
                            </div>
                        `;
                    }
                } else {
                    // Araç atanmamışsa bilgi ver
                    vehicleInput.value = '';
                    
                    const editVehicleInfo = document.getElementById('edit_vehicle_info');
                    if (editVehicleInfo) {
                        editVehicleInfo.innerHTML = `
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle"></i>
                                <strong>Uyarı:</strong> ${data.message}
                            </div>
                        `;
                    }
                }
            })
            .catch(error => {
                console.error('Araç bilgisi yükleme hatası:', error);
                vehicleInput.value = '';
                
                const editVehicleInfo = document.getElementById('edit_vehicle_info');
                if (editVehicleInfo) {
                    editVehicleInfo.innerHTML = `
                        <div class="alert alert-danger">
                            <i class="fas fa-times-circle"></i>
                            <strong>Hata:</strong> Araç bilgisi yüklenirken hata oluştu.
                        </div>
                    `;
                }
            });
        
        // Durakları yükle
        loadStopsForEdit(routeId, '');
    } else {
        // Güzergah seçilmediyse araç bilgilerini temizle
        vehicleInput.value = '';
        
        const editVehicleInfo = document.getElementById('edit_vehicle_info');
        if (editVehicleInfo) {
            editVehicleInfo.innerHTML = '';
        }
    }
});

// Silme fonksiyonu
function deleteAssignment(passengerId, personelAdi) {
    if (confirm(`"${personelAdi}" adlı personelin atamasını silmek istediğinizden emin misiniz?`)) {
        // Form oluştur ve gönder
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '';
        
        const actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'delete';
        
        const passengerIdInput = document.createElement('input');
        passengerIdInput.type = 'hidden';
        passengerIdInput.name = 'passenger_id';
        passengerIdInput.value = passengerId;
        
        form.appendChild(actionInput);
        form.appendChild(passengerIdInput);
        document.body.appendChild(form);
        form.submit();
    }
}

// DataTable'ı başlat
$(function () {
    $("#assignmentsTable").DataTable({
        "responsive": true, "lengthChange": true, "autoWidth": false,
        "buttons": ["copy", "csv", "excel", "pdf", "print", "colvis"]
    }).buttons().container().appendTo('#assignmentsTable_wrapper .col-md-6:eq(0)');
});
</script>
