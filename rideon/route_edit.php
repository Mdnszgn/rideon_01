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
$route = null;

// Güzergah ID kontrolü
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: routes.php");
    exit;
}

$route_id = (int)$_GET['id'];

// Güzergah bilgilerini getir
$query = "SELECT * FROM routes WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $route_id);
$stmt->execute();

if ($stmt->rowCount() == 0) {
    header("Location: routes.php");
    exit;
}

$route = $stmt->fetch(PDO::FETCH_ASSOC);

// Araçları listele (select için) - sadece güzergahı olmayan araçlar + mevcut güzergahın aracı
if ($route['vehicle_id']) {
    // Mevcut güzergahın aracı varsa
    $vehicles_query = "SELECT v.id, v.plaka, v.marka, v.model 
                       FROM vehicles v 
                       WHERE v.durum = 'aktif' 
                       AND (v.id NOT IN (
                           SELECT DISTINCT r.vehicle_id 
                           FROM routes r 
                           WHERE r.vehicle_id IS NOT NULL
                       ) OR v.id = :current_vehicle_id)
                       ORDER BY v.plaka";
    $vehicles_stmt = $db->prepare($vehicles_query);
    $vehicles_stmt->bindParam(':current_vehicle_id', $route['vehicle_id']);
} else {
    // Mevcut güzergahın aracı yoksa
    $vehicles_query = "SELECT v.id, v.plaka, v.marka, v.model 
                       FROM vehicles v 
                       WHERE v.durum = 'aktif' 
                       AND v.id NOT IN (
                           SELECT DISTINCT r.vehicle_id 
                           FROM routes r 
                           WHERE r.vehicle_id IS NOT NULL
                       )
                       ORDER BY v.plaka";
    $vehicles_stmt = $db->prepare($vehicles_query);
}
$vehicles_stmt->execute();
$vehicles = $vehicles_stmt->fetchAll(PDO::FETCH_ASSOC);

// Eğer hiç araç yoksa veya tüm araçlar zaten güzergahlara atanmışsa
if (empty($vehicles) && !$route['vehicle_id']) {
    // Tüm aktif araçları kontrol et
    $all_vehicles_query = "SELECT COUNT(*) as count FROM vehicles WHERE durum = 'aktif'";
    $all_vehicles_stmt = $db->prepare($all_vehicles_query);
    $all_vehicles_stmt->execute();
    $total_vehicles = $all_vehicles_stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    if ($total_vehicles == 0) {
        $error = 'Sistemde hiç aktif araç bulunmamaktadır. Önce araç ekleyin.';
    }
}

// Form gönderildiğinde
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $ad = trim($_POST['ad']);
    $baslangic = trim($_POST['baslangic']);
    $bitis = trim($_POST['bitis']);
    $durum = $_POST['durum'];
    $aciklama = trim($_POST['aciklama']);
    $vehicle_id = !empty($_POST['vehicle_id']) ? (int)$_POST['vehicle_id'] : null;
    
    if (empty($ad)) {
        $error = 'Lütfen güzergah adını girin.';
    } else {
        // Eğer araç değiştiriliyorsa, yeni araç başka bir güzergahta kullanılıyor mu kontrol et
        if ($vehicle_id && $vehicle_id != $route['vehicle_id']) {
            $check_query = "SELECT id, ad FROM routes WHERE vehicle_id = :vehicle_id AND id != :route_id";
            $check_stmt = $db->prepare($check_query);
            $check_stmt->bindParam(':vehicle_id', $vehicle_id);
            $check_stmt->bindParam(':route_id', $route_id);
            $check_stmt->execute();
            
            if ($check_stmt->rowCount() > 0) {
                $existing_route = $check_stmt->fetch(PDO::FETCH_ASSOC);
                $error = 'Seçilen araç zaten "' . $existing_route['ad'] . '" güzergahında kullanılıyor.';
            } else {
                // Güncelleme sorgusu
                $query = "UPDATE routes SET ad = :ad, baslangic = :baslangic, bitis = :bitis, 
                         durum = :durum, aciklama = :aciklama, vehicle_id = :vehicle_id, updated_at = NOW() WHERE id = :id";
                $stmt = $db->prepare($query);
                
                $stmt->bindParam(':ad', $ad);
                $stmt->bindParam(':baslangic', $baslangic);
                $stmt->bindParam(':bitis', $bitis);
                $stmt->bindParam(':durum', $durum);
                $stmt->bindParam(':aciklama', $aciklama);
                $stmt->bindParam(':vehicle_id', $vehicle_id);
                $stmt->bindParam(':id', $route_id);
                
                if ($stmt->execute()) {
                    $message = 'Güzergah başarıyla güncellendi.';
                    // Güncel bilgileri yeniden yükle
                    $stmt = $db->prepare("SELECT * FROM routes WHERE id = :id");
                    $stmt->bindParam(':id', $route_id);
                    $stmt->execute();
                    $route = $stmt->fetch(PDO::FETCH_ASSOC);
                } else {
                    $error = 'Güzergah güncellenirken hata oluştu.';
                }
            }
        } else {
            // Araç değişmiyorsa normal güncelleme
            $query = "UPDATE routes SET ad = :ad, baslangic = :baslangic, bitis = :bitis, 
                     durum = :durum, aciklama = :aciklama, vehicle_id = :vehicle_id, updated_at = NOW() WHERE id = :id";
            $stmt = $db->prepare($query);
            
            $stmt->bindParam(':ad', $ad);
            $stmt->bindParam(':baslangic', $baslangic);
            $stmt->bindParam(':bitis', $bitis);
            $stmt->bindParam(':durum', $durum);
            $stmt->bindParam(':aciklama', $aciklama);
            $stmt->bindParam(':vehicle_id', $vehicle_id);
            $stmt->bindParam(':id', $route_id);
            
            if ($stmt->execute()) {
                $message = 'Güzergah başarıyla güncellendi.';
                // Güncel bilgileri yeniden yükle
                $stmt = $db->prepare("SELECT * FROM routes WHERE id = :id");
                $stmt->bindParam(':id', $route_id);
                $stmt->execute();
                $route = $stmt->fetch(PDO::FETCH_ASSOC);
            } else {
                $error = 'Güzergah güncellenirken hata oluştu.';
            }
        }
    }
}

$page_title = "Güzergah Düzenle";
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
                    <h1 class="m-0">Güzergah Düzenle</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="index.php">Ana Sayfa</a></li>
                        <li class="breadcrumb-item"><a href="routes.php">Güzergahlar</a></li>
                        <li class="breadcrumb-item active">Güzergah Düzenle</li>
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
                            <h3 class="card-title">Güzergah Bilgilerini Düzenle</h3>
                        </div>
                        <div class="card-body">
                            <form method="post">
                                <div class="form-group">
                                    <label for="ad">Güzergah Adı *</label>
                                    <input type="text" class="form-control" id="ad" name="ad" 
                                           value="<?php echo htmlspecialchars($route['ad']); ?>" required>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="baslangic">Başlangıç Noktası</label>
                                            <div class="input-group">
                                                <input type="text" class="form-control" id="baslangic" name="baslangic" 
                                                       value="<?php echo htmlspecialchars($route['baslangic'] ?? ''); ?>">
                                                <div class="input-group-append">
                                                    <button type="button" class="btn btn-outline-primary" id="btnRouteStartMap">
                                                        <i class="fas fa-map-marker-alt"></i> Haritada Seç
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="bitis">Bitiş Noktası</label>
                                            <div class="input-group">
                                                <input type="text" class="form-control" id="bitis" name="bitis" 
                                                       value="<?php echo htmlspecialchars($route['bitis'] ?? ''); ?>">
                                                <div class="input-group-append">
                                                    <button type="button" class="btn btn-outline-primary" id="btnRouteEndMap">
                                                        <i class="fas fa-map-marker-alt"></i> Haritada Seç
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="vehicle_id">Araç</label>
                                    <select class="form-control" id="vehicle_id" name="vehicle_id">
                                        <option value="">Araç Seçiniz</option>
                                        <?php foreach ($vehicles as $vehicle): ?>
                                            <option value="<?php echo $vehicle['id']; ?>" <?php echo $route['vehicle_id'] == $vehicle['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($vehicle['plaka'] . ' - ' . $vehicle['marka'] . ' ' . $vehicle['model']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if (empty($vehicles) && !$route['vehicle_id']): ?>
                                        <small class="text-danger">
                                            <i class="fas fa-exclamation-triangle"></i>
                                            Sistemde hiç aktif araç bulunmamaktadır. Önce araç ekleyin.
                                        </small>
                                    <?php elseif (empty($vehicles) && $route['vehicle_id']): ?>
                                        <small class="text-muted">
                                            <i class="fas fa-info-circle"></i>
                                            Sadece mevcut araç listelenmektedir. Diğer araçlar zaten güzergahlara atanmış.
                                        </small>
                                    <?php else: ?>
                                        <small class="text-muted">
                                            <i class="fas fa-info-circle"></i>
                                            Sadece güzergahı olmayan araçlar ve mevcut araç listelenmektedir.
                                        </small>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="form-group">
                                    <label for="durum">Durum *</label>
                                    <select class="form-control" id="durum" name="durum" required>
                                        <option value="aktif" <?php echo $route['durum'] == 'aktif' ? 'selected' : ''; ?>>Aktif</option>
                                        <option value="pasif" <?php echo $route['durum'] == 'pasif' ? 'selected' : ''; ?>>Pasif</option>
                                        <option value="bakim" <?php echo $route['durum'] == 'bakim' ? 'selected' : ''; ?>>Bakım</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label for="aciklama">Açıklama</label>
                                    <textarea class="form-control" id="aciklama" name="aciklama" rows="3"><?php echo htmlspecialchars($route['aciklama'] ?? ''); ?></textarea>
                                </div>
                                
                                <div class="form-group">
                                    <button type="submit" class="btn btn-primary">Güncelle</button>
                                    <a href="routes.php" class="btn btn-secondary">İptal</a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Güzergah Bilgileri</h3>
                        </div>
                        <div class="card-body">
                            <p><strong>Kayıt Tarihi:</strong><br>
                            <?php echo date('d.m.Y H:i', strtotime($route['created_at'])); ?></p>
                            
                            <?php if (!empty($route['updated_at'])): ?>
                            <p><strong>Son Güncelleme:</strong><br>
                            <?php echo date('d.m.Y H:i', strtotime($route['updated_at'])); ?></p>
                            <?php endif; ?>
                            
                            <div class="mt-3">
                                <a href="stops.php?route_id=<?php echo $route_id; ?>" class="btn btn-info btn-block">
                                    <i class="fas fa-map-marker-alt"></i> Durakları Yönet
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<?php include 'templates/footer1.php'; ?>

<!-- Başlangıç/Bitış için harita modalları -->
<div class="modal fade" id="modalRouteMap" tabindex="-1" role="dialog" aria-labelledby="modalRouteMapLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalRouteMapLabel">Haritada Konum Seç</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <div class="form-group">
          <div class="input-group">
            <input type="text" id="routeMapSearchInput" class="form-control" placeholder="Adres veya yer adı arayın">
            <div class="input-group-append">
              <button class="btn btn-outline-secondary" type="button" id="btnRouteMapSearch"><i class="fas fa-search"></i> Ara</button>
            </div>
          </div>
        </div>
        <div id="routeMap" style="height: 450px; width: 100%;"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">İptal</button>
        <button type="button" class="btn btn-primary" id="btnRouteMapOk">Tamam</button>
      </div>
    </div>
  </div>
</div>

<style>
  .pac-container { z-index: 3000 !important; }
  #modalRouteMap .modal-body { overflow: visible; }
</style>

<script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyDC76krSYzm6nRj3336EldWyWIJB4XHZ0w&libraries=places&language=tr&region=TR" async defer></script>
<script>
  var routeMap, routeMarker, routeAutocomplete, routeGeocoder, activeTarget = null;
  function initRouteMap() {
    var center = { lat: 39.9334, lng: 32.8597 };
    routeMap = new google.maps.Map(document.getElementById('routeMap'), { center: center, zoom: 12 });
    routeMarker = new google.maps.Marker({ map: routeMap, draggable: true });
    routeGeocoder = new google.maps.Geocoder({ language: 'tr', region: 'TR' });
    var input = document.getElementById('routeMapSearchInput');
    routeAutocomplete = new google.maps.places.Autocomplete(input, { componentRestrictions: { country: 'tr' } });
    routeAutocomplete.bindTo('bounds', routeMap);

    routeAutocomplete.addListener('place_changed', function(){
      var place = routeAutocomplete.getPlace();
      if (!place.geometry) return;
      if (place.geometry.viewport) { routeMap.fitBounds(place.geometry.viewport); }
      else { routeMap.setCenter(place.geometry.location); routeMap.setZoom(16); }
      routeMarker.setPosition(place.geometry.location);
      routeMarker.setVisible(true);
      if (activeTarget) {
        if (!activeTarget.value) { activeTarget.value = place.formatted_address || place.name || activeTarget.value; }
      }
    });

    routeMap.addListener('click', function(e){
      routeMarker.setPosition(e.latLng);
      routeMarker.setVisible(true);
      routeGeocoder.geocode({ location: e.latLng }, function(results, status){
        if (status === 'OK' && results && results[0] && activeTarget && !activeTarget.value) {
          activeTarget.value = results[0].formatted_address;
        }
      });
    });
  }

  function openRouteMap(targetInput) {
    activeTarget = targetInput;
    $('#modalRouteMap').modal('show');
    setTimeout(function(){
      if (!routeMap) { initRouteMap(); } else { google.maps.event.trigger(routeMap, 'resize'); }
    }, 300);
  }

  document.getElementById('btnRouteStartMap').addEventListener('click', function(){ openRouteMap(document.getElementById('baslangic')); });
  document.getElementById('btnRouteEndMap').addEventListener('click', function(){ openRouteMap(document.getElementById('bitis')); });

  document.getElementById('btnRouteMapSearch').addEventListener('click', function(){
    var q = document.getElementById('routeMapSearchInput').value.trim();
    if (!q) return;
    routeGeocoder.geocode({ address: q, region: 'TR' }, function(results, status){
      if (status === 'OK' && results && results[0]) {
        var loc = results[0].geometry.location;
        routeMap.setCenter(loc); routeMap.setZoom(16);
        routeMarker.setPosition(loc); routeMarker.setVisible(true);
      }
    });
  });

  document.getElementById('routeMapSearchInput').addEventListener('keydown', function(e){
    if (e.key === 'Enter') { e.preventDefault(); document.getElementById('btnRouteMapSearch').click(); }
  });

  document.getElementById('btnRouteMapOk').addEventListener('click', function(){ $('#modalRouteMap').modal('hide'); });
</script>
