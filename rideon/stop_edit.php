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
$stop = null;
$route = null;

// Durak ID kontrolü
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: routes.php");
    exit;
}

$stop_id = (int)$_GET['id'];

// Durak bilgilerini getir
$query = "SELECT s.*, r.ad as route_adi FROM stops s 
          LEFT JOIN routes r ON s.route_id = r.id 
          WHERE s.id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $stop_id);
$stmt->execute();

if ($stmt->rowCount() == 0) {
    header("Location: routes.php");
    exit;
}

$stop = $stmt->fetch(PDO::FETCH_ASSOC);
$route_id = $stop['route_id'];

// Güzergah bilgilerini getir
$route_query = "SELECT * FROM routes WHERE id = :route_id";
$route_stmt = $db->prepare($route_query);
$route_stmt->bindParam(':route_id', $route_id);
$route_stmt->execute();
$route = $route_stmt->fetch(PDO::FETCH_ASSOC);

// Form gönderildiğinde
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $durak_adi = trim($_POST['durak_adi']);
    $sira = (int)$_POST['sira'];
    $lat = !empty($_POST['lat']) ? (float)$_POST['lat'] : null;
    $lng = !empty($_POST['lng']) ? (float)$_POST['lng'] : null;
    $gecis_saat = isset($_POST['gecis_saat']) ? (int)$_POST['gecis_saat'] : null;
    $gecis_dakika = isset($_POST['gecis_dakika']) ? (int)$_POST['gecis_dakika'] : null;
    
    if (empty($durak_adi)) {
        $error = 'Lütfen durak adını girin.';
    } else {
        // Güncelleme sorgusu
        $query = "UPDATE stops SET durak_adi = :durak_adi, sira = :sira, 
                 lat = :lat, lng = :lng, gecis_saat = :gecis_saat, gecis_dakika = :gecis_dakika, updated_at = NOW() WHERE id = :id";
        $stmt = $db->prepare($query);
        
        $stmt->bindParam(':durak_adi', $durak_adi);
        $stmt->bindParam(':sira', $sira);
        $stmt->bindValue(':lat', $lat);
        $stmt->bindValue(':lng', $lng);
        $stmt->bindValue(':gecis_saat', $gecis_saat);
        $stmt->bindValue(':gecis_dakika', $gecis_dakika);
        $stmt->bindParam(':id', $stop_id);
        
        if ($stmt->execute()) {
            $message = 'Durak başarıyla güncellendi.';
            // Güncel bilgileri yeniden yükle
            $stmt = $db->prepare("SELECT s.*, r.ad as route_adi FROM stops s 
                                 LEFT JOIN routes r ON s.route_id = r.id 
                                 WHERE s.id = :id");
            $stmt->bindParam(':id', $stop_id);
            $stmt->execute();
            $stop = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $error = 'Durak güncellenirken hata oluştu.';
        }
    }
}

$page_title = "Durak Düzenle";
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
                    <h1 class="m-0">Durak Düzenle</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="index.php">Ana Sayfa</a></li>
                        <li class="breadcrumb-item"><a href="routes.php">Güzergahlar</a></li>
                        <li class="breadcrumb-item"><a href="stops.php?route_id=<?php echo $route_id; ?>">Duraklar</a></li>
                        <li class="breadcrumb-item active">Durak Düzenle</li>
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
                            <h3 class="card-title">Durak Bilgilerini Düzenle</h3>
                        </div>
                        <div class="card-body">
                            <form method="post">
                                <div class="form-group">
                                    <label for="durak_adi">Adres / Durak Adı *</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" id="durak_adi" name="durak_adi" 
                                               value="<?php echo htmlspecialchars($stop['durak_adi']); ?>" required>
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-outline-primary" id="btnStopEditHarita">
                                                <i class="fas fa-map-marker-alt"></i> Haritada Seç
                                            </button>
                                        </div>
                                    </div>
                                    <input type="hidden" id="lat" name="lat" value="<?php echo htmlspecialchars($stop['lat'] ?? ''); ?>">
                                    <input type="hidden" id="lng" name="lng" value="<?php echo htmlspecialchars($stop['lng'] ?? ''); ?>">
                                    <small class="form-text text-muted" id="stopEditKoordinatBilgi" style="display:<?php echo (!empty($stop['lat']) && !empty($stop['lng'])) ? 'block' : 'none'; ?>;">
                                        <?php if (!empty($stop['lat']) && !empty($stop['lng'])) { echo 'Mevcut: ' . $stop['lat'] . ', ' . $stop['lng']; } ?>
                                    </small>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="sira">Sıra</label>
                                            <input type="number" class="form-control" id="sira" name="sira" 
                                                   value="<?php echo htmlspecialchars($stop['sira'] ?? ''); ?>" 
                                                   min="1" max="100">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="gecis_saat">Geçiş Saati</label>
                                            <div class="form-row">
                                                <div class="col">
                                                    <select class="form-control" id="gecis_saat" name="gecis_saat">
                                                        <?php for ($h=0; $h<24; $h++): $sel = ((int)($stop['gecis_saat'] ?? -1) === $h) ? 'selected' : ''; ?>
                                                        <option value="<?php echo $h; ?>" <?php echo $sel; ?>><?php echo str_pad($h,2,'0',STR_PAD_LEFT); ?></option>
                                                        <?php endfor; ?>
                                                    </select>
                                                </div>
                                                <div class="col">
                                                    <select class="form-control" id="gecis_dakika" name="gecis_dakika">
                                                        <?php for ($m=0; $m<60; $m+=5): $selm = ((int)($stop['gecis_dakika'] ?? -1) === $m) ? 'selected' : ''; ?>
                                                        <option value="<?php echo $m; ?>" <?php echo $selm; ?>><?php echo str_pad($m,2,'0',STR_PAD_LEFT); ?></option>
                                                        <?php endfor; ?>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="route_adi">Güzergah</label>
                                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($route['ad']); ?>" readonly>
                                </div>
                                
                                
                                
                                <div class="form-group">
                                    <button type="submit" class="btn btn-primary">Güncelle</button>
                                    <a href="stops.php?route_id=<?php echo $route_id; ?>" class="btn btn-secondary">İptal</a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Durak Bilgileri</h3>
                        </div>
                        <div class="card-body">
                            <p><strong>Güzergah:</strong><br>
                            <?php echo htmlspecialchars($route['ad']); ?></p>
                            
                            <p><strong>Kayıt Tarihi:</strong><br>
                            <?php echo date('d.m.Y H:i', strtotime($stop['created_at'])); ?></p>
                            
                            <?php if (!empty($stop['updated_at'])): ?>
                            <p><strong>Son Güncelleme:</strong><br>
                            <?php echo date('d.m.Y H:i', strtotime($stop['updated_at'])); ?></p>
                            <?php endif; ?>
                            
                            <?php if (!empty($stop['lat']) && !empty($stop['lng'])): ?>
                            <div class="mt-3">
                                <a href="https://maps.google.com/?q=<?php echo $stop['lat']; ?>,<?php echo $stop['lng']; ?>" 
                                   target="_blank" class="btn btn-info btn-block">
                                    <i class="fas fa-map-marker-alt"></i> Haritada Göster
                                </a>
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

<!-- Edit için harita modalı -->
<div class="modal fade" id="modalStopEditHarita" tabindex="-1" role="dialog" aria-labelledby="modalStopEditHaritaLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalStopEditHaritaLabel">Haritada Durak Konumu Seç</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <div class="form-group">
          <div class="input-group">
            <input type="text" id="stopEditHaritaAramaInput" class="form-control" placeholder="Adres veya yer adı arayın">
            <div class="input-group-append">
              <button class="btn btn-outline-secondary" type="button" id="btnStopEditHaritaAra"><i class="fas fa-search"></i> Ara</button>
            </div>
          </div>
        </div>
        <div id="stopEditHarita" style="height: 450px; width: 100%;"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">İptal</button>
        <button type="button" class="btn btn-primary" id="btnStopEditHaritaTamam">Tamam</button>
      </div>
    </div>
  </div>
</div>

<style>
  .pac-container { z-index: 3000 !important; }
  #modalStopEditHarita .modal-body { overflow: visible; }
</style>

<script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyDC76krSYzm6nRj3336EldWyWIJB4XHZ0w&libraries=places&language=tr&region=TR" async defer></script>
<script>
  var stopEditMap, stopEditMarker, stopEditAutocomplete, stopEditGeocoder;
  function initStopEditMap() {
    var center = { lat: <?php echo !empty($stop['lat']) ? (float)$stop['lat'] : 39.9334; ?>, lng: <?php echo !empty($stop['lng']) ? (float)$stop['lng'] : 32.8597; ?> };
    stopEditMap = new google.maps.Map(document.getElementById('stopEditHarita'), { center: center, zoom: <?php echo (!empty($stop['lat']) && !empty($stop['lng'])) ? 14 : 12; ?> });
    stopEditMarker = new google.maps.Marker({ map: stopEditMap, draggable: true });
    stopEditGeocoder = new google.maps.Geocoder({ language: 'tr', region: 'TR' });
    var input = document.getElementById('stopEditHaritaAramaInput');
    stopEditAutocomplete = new google.maps.places.Autocomplete(input, { componentRestrictions: { country: 'tr' } });
    stopEditAutocomplete.bindTo('bounds', stopEditMap);

    // Mevcut konum varsa işaretle
    <?php if (!empty($stop['lat']) && !empty($stop['lng'])): ?>
      stopEditMarker.setPosition(center);
      stopEditMarker.setVisible(true);
    <?php endif; ?>

    stopEditAutocomplete.addListener('place_changed', function(){
      var place = stopEditAutocomplete.getPlace();
      if (!place.geometry) return;
      if (place.geometry.viewport) { stopEditMap.fitBounds(place.geometry.viewport); }
      else { stopEditMap.setCenter(place.geometry.location); stopEditMap.setZoom(16); }
      stopEditMarker.setPosition(place.geometry.location);
      stopEditMarker.setVisible(true);
      var nameInput = document.getElementById('durak_adi');
      if (!nameInput.value) { nameInput.value = place.formatted_address || place.name || nameInput.value; }
    });

    stopEditMap.addListener('click', function(e){
      stopEditMarker.setPosition(e.latLng);
      stopEditMarker.setVisible(true);
      stopEditGeocoder.geocode({ location: e.latLng }, function(results, status){
        if (status === 'OK' && results && results[0]) {
          var nameInput = document.getElementById('durak_adi');
          if (!nameInput.value) { nameInput.value = results[0].formatted_address; }
        }
      });
    });

    stopEditMarker.addListener('dragend', function(e){});
  }

  document.getElementById('btnStopEditHarita').addEventListener('click', function(){
    $('#modalStopEditHarita').modal('show');
    setTimeout(function(){
      if (!stopEditMap) { initStopEditMap(); } else { google.maps.event.trigger(stopEditMap, 'resize'); }
    }, 300);
  });

  document.getElementById('btnStopEditHaritaAra').addEventListener('click', function(){
    var q = document.getElementById('stopEditHaritaAramaInput').value.trim();
    if (!q) return;
    stopEditGeocoder.geocode({ address: q, region: 'TR' }, function(results, status){
      if (status === 'OK' && results && results[0]) {
        var loc = results[0].geometry.location;
        stopEditMap.setCenter(loc); stopEditMap.setZoom(16);
        stopEditMarker.setPosition(loc); stopEditMarker.setVisible(true);
      }
    });
  });

  document.getElementById('stopEditHaritaAramaInput').addEventListener('keydown', function(e){
    if (e.key === 'Enter') { e.preventDefault(); document.getElementById('btnStopEditHaritaAra').click(); }
  });

  document.getElementById('btnStopEditHaritaTamam').addEventListener('click', function(){
    if (stopEditMarker && stopEditMarker.getPosition()) {
      var pos = stopEditMarker.getPosition();
      document.getElementById('lat').value = pos.lat();
      document.getElementById('lng').value = pos.lng();
      var info = document.getElementById('stopEditKoordinatBilgi');
      if (info) { info.style.display = 'block'; info.textContent = 'Seçilen koordinatlar: ' + pos.lat().toFixed(6) + ', ' + pos.lng().toFixed(6); }
    }
    $('#modalStopEditHarita').modal('hide');
  });
</script>
