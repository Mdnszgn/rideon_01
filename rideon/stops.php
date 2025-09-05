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

// Route ID kontrolü
$route_id = isset($_GET['route_id']) ? (int)$_GET['route_id'] : 0;
if ($route_id == 0) {
    header("Location: routes.php");
    exit;
}

// Güzergah bilgilerini al
$route_query = "SELECT id, ad, baslangic, bitis FROM routes WHERE id = :route_id";
$route_stmt = $db->prepare($route_query);
$route_stmt->bindParam(':route_id', $route_id);
$route_stmt->execute();
$route = $route_stmt->fetch(PDO::FETCH_ASSOC);

if (!$route) {
    header("Location: routes.php");
    exit;
}

// Durak ekleme
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add') {
    $durak_adi = trim($_POST['durak_adi']);
    $lat = !empty($_POST['lat']) ? (float)$_POST['lat'] : null;
    $lng = !empty($_POST['lng']) ? (float)$_POST['lng'] : null;
    $sira = (int)$_POST['sira'];
    $gecis_saat = isset($_POST['gecis_saat']) ? (int)$_POST['gecis_saat'] : null;
    $gecis_dakika = isset($_POST['gecis_dakika']) ? (int)$_POST['gecis_dakika'] : null;
    
    if (empty($durak_adi)) {
        $error = 'Lütfen durak adını girin.';
    } else {
        $query = "INSERT INTO stops (route_id, durak_adi, lat, lng, sira, gecis_saat, gecis_dakika) 
                  VALUES (:route_id, :durak_adi, :lat, :lng, :sira, :gecis_saat, :gecis_dakika)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':route_id', $route_id);
        $stmt->bindParam(':durak_adi', $durak_adi);
        $stmt->bindParam(':lat', $lat);
        $stmt->bindParam(':lng', $lng);
        $stmt->bindParam(':sira', $sira);
        $stmt->bindParam(':gecis_saat', $gecis_saat);
        $stmt->bindParam(':gecis_dakika', $gecis_dakika);
        
        if ($stmt->execute()) {
            $stop_id = $db->lastInsertId();
            $new_values = [
                'route_id' => $route_id,
                'durak_adi' => $durak_adi,
                'lat' => $lat,
                'lng' => $lng,
                'sira' => $sira,
                'gecis_saat' => $gecis_saat,
                'gecis_dakika' => $gecis_dakika
            ];
            
            // Log kaydı
            $logger->logCreate('stops', $stop_id, $new_values, "Yeni durak eklendi: $durak_adi (Güzergah: {$route['ad']})");
            
            $message = 'Durak başarıyla eklendi.';
        } else {
            $error = 'Durak eklenirken hata oluştu.';
        }
    }
}

// Durak silme
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = $_GET['delete'];
    
    $query = "DELETE FROM stops WHERE id = :id AND route_id = :route_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->bindParam(':route_id', $route_id);
    
    // Silinmeden önce durak bilgilerini al
    $stop_query = "SELECT durak_adi, sira FROM stops WHERE id = :id AND route_id = :route_id";
    $stop_stmt = $db->prepare($stop_query);
    $stop_stmt->bindParam(':id', $id);
    $stop_stmt->bindParam(':route_id', $route_id);
    $stop_stmt->execute();
    $stop_info = $stop_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($stop_info) {
        $query = "DELETE FROM stops WHERE id = :id AND route_id = :route_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':route_id', $route_id);
        
        if ($stmt->execute()) {
            // Log kaydı
            $old_values = $stop_info;
            $logger->logDelete('stops', $id, $old_values, "Durak silindi: {$stop_info['durak_adi']} (Güzergah: {$route['ad']}, Sıra: {$stop_info['sira']})");
            
            $message = 'Durak başarıyla silindi.';
        } else {
            $error = 'Durak silinirken hata oluştu.';
        }
    } else {
        $error = 'Durak bulunamadı.';
    }
}

// Durakları listele
$query = "SELECT id, durak_adi, lat, lng, sira, created_at FROM stops 
          WHERE route_id = :route_id ORDER BY sira ASC, created_at ASC";
$stmt = $db->prepare($query);
$stmt->bindParam(':route_id', $route_id);
$stmt->execute();
$stops = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Durak Yönetimi - " . $route['ad'];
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
                    <h1 class="m-0">Durak Yönetimi</h1>
                    <p class="text-muted"><?php echo htmlspecialchars($route['ad']); ?></p>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="index.php">Ana Sayfa</a></li>
                        <li class="breadcrumb-item"><a href="routes.php">Güzergahlar</a></li>
                        <li class="breadcrumb-item active">Duraklar</li>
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
                    <!-- Durak Ekleme Formu -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Yeni Durak Ekle</h3>
                        </div>
                        <div class="card-body">
                            <form method="post">
                                <input type="hidden" name="action" value="add">
                                
                                <div class="form-group">
                                    <label for="durak_adi">Adres / Durak Adı *</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" id="durak_adi" name="durak_adi" required 
                                               placeholder="Adres veya yer adı">
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-outline-primary" id="btnStopHarita">
                                                <i class="fas fa-map-marker-alt"></i> Haritada Seç
                                            </button>
                                        </div>
                                    </div>
                                    <input type="hidden" id="lat" name="lat">
                                    <input type="hidden" id="lng" name="lng">
                                    <small class="form-text text-muted" id="stopKoordinatBilgi" style="display:none;"></small>
                                </div>
                                
                                <div class="form-group">
                                    <label for="sira">Sıra</label>
                                    <input type="number" class="form-control" id="sira" name="sira" 
                                           min="1" value="<?php echo count($stops) + 1; ?>">
                                </div>

                                <div class="form-group">
                                    <label for="gecis_saat">Araç Geçiş Saati</label>
                                    <div class="form-row">
                                        <div class="col">
                                            <select class="form-control" id="gecis_saat" name="gecis_saat">
                                                <?php for ($h=0; $h<24; $h++): ?>
                                                    <option value="<?php echo $h; ?>"><?php echo str_pad($h,2,'0',STR_PAD_LEFT); ?></option>
                                                <?php endfor; ?>
                                            </select>
                                        </div>
                                        <div class="col">
                                            <select class="form-control" id="gecis_dakika" name="gecis_dakika">
                                                <?php for ($m=0; $m<60; $m+=5): ?>
                                                    <option value="<?php echo $m; ?>"><?php echo str_pad($m,2,'0',STR_PAD_LEFT); ?></option>
                                                <?php endfor; ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                
                                <button type="submit" class="btn btn-primary">Durak Ekle</button>
                                <a href="routes.php" class="btn btn-secondary">Geri Dön</a>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-8">
                    <!-- Durak Listesi -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Durak Listesi</h3>
                        </div>
                        <div class="card-body">
                            <table id="stopsTable" class="table table-bordered table-striped dataTable dtr-inline">
                                <thead>
                                    <tr>
                                        <th>Sıra</th>
                                        <th>Durak Adı</th>
                                        <th>Koordinatlar</th>
                                        <th>Kayıt Tarihi</th>
                                        <th>İşlemler</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($stops)): ?>
                                        <?php foreach ($stops as $stop): ?>
                                        <tr>
                                            <td>
                                                <span class="badge badge-primary"><?php echo $stop['sira']; ?></span>
                                            </td>
                                            <td><strong><?php echo htmlspecialchars($stop['durak_adi']); ?></strong></td>
                                            <td>
                                                <?php if ($stop['lat'] && $stop['lng']): ?>
                                                    <small class="text-muted">
                                                        <?php echo $stop['lat']; ?>, <?php echo $stop['lng']; ?>
                                                    </small>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo date('d.m.Y H:i', strtotime($stop['created_at'])); ?></td>
                                            <td>
                                                <a href="stop_edit.php?id=<?php echo $stop['id']; ?>&route_id=<?php echo $route_id; ?>" 
                                                   class="btn btn-sm btn-info">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="?route_id=<?php echo $route_id; ?>&delete=<?php echo $stop['id']; ?>" 
                                                   class="btn btn-sm btn-danger" 
                                                   onclick="return confirm('Bu durağı silmek istediğinizden emin misiniz?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th>Sıra</th>
                                        <th>Durak Adı</th>
                                        <th>Koordinatlar</th>
                                        <th>Kayıt Tarihi</th>
                                        <th>İşlemler</th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                    
                    <!-- Harita Önizleme -->
                    <?php if (!empty($stops)): ?>
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Güzergah Haritası</h3>
                        </div>
                        <div class="card-body">
                            <div id="map" style="height: 400px; width: 100%;"></div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</div>

<?php if (!empty($stops)): ?>
<!-- Google Maps API (Directions için) -->
<script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyDC76krSYzm6nRj3336EldWyWIJB4XHZ0w&libraries=places" async defer></script>
<script>
function initMapOverview() {
    const stops = <?php echo json_encode($stops); ?>;
    const baslangicText = <?php echo json_encode($route['baslangic'] ?? null); ?>;
    const bitisText = <?php echo json_encode($route['bitis'] ?? null); ?>;
    if (stops.length === 0) return;

    const map = new google.maps.Map(document.getElementById('map'), {
        zoom: 12,
        center: { lat: 39.9334, lng: 32.8597 }
    });

    const validStops = stops.filter(s => s.lat && s.lng).map(s => ({
        lat: parseFloat(s.lat), lng: parseFloat(s.lng), name: s.durak_adi
    }));
    const geocoder = new google.maps.Geocoder();

    function drawWithPoints(points) {
        if (points.length === 0) return;
        if (points.length === 1) {
            new google.maps.Marker({ position: points[0], map, title: points[0].name || '' });
            map.setCenter(points[0]); map.setZoom(14);
            return;
        }
        const origin = points[0];
        const destination = points[points.length - 1];
        const waypoints = points.slice(1, points.length - 1).map(p => ({ location: new google.maps.LatLng(p.lat, p.lng), stopover: true }));
        const directionsService = new google.maps.DirectionsService();
        const directionsRenderer = new google.maps.DirectionsRenderer({ suppressMarkers: false, map });
        directionsService.route({
            origin: new google.maps.LatLng(origin.lat, origin.lng),
            destination: new google.maps.LatLng(destination.lat, destination.lng),
            waypoints: waypoints,
            optimizeWaypoints: false,
            travelMode: google.maps.TravelMode.DRIVING
        }, function(result, status){
            if (status === google.maps.DirectionsStatus.OK) {
                directionsRenderer.setDirections(result);
            } else {
                const bounds = new google.maps.LatLngBounds();
                points.forEach((p,i)=>{ new google.maps.Marker({ position: p, map, label: String(i+1) }); bounds.extend(p); });
                map.fitBounds(bounds);
            }
        });
    }

    // Eğer başlangıç/bitiş adresleri varsa geocode et ve başa/sona ekle
    let promises = [];
    let points = [...validStops];
    if (baslangicText) {
        promises.push(new Promise(resolve => {
            geocoder.geocode({ address: baslangicText }, function(res, st){
                if (st === 'OK' && res && res[0]) {
                    points.unshift({ lat: res[0].geometry.location.lat(), lng: res[0].geometry.location.lng(), name: baslangicText });
                }
                resolve();
            });
        }));
    }
    if (bitisText) {
        promises.push(new Promise(resolve => {
            geocoder.geocode({ address: bitisText }, function(res, st){
                if (st === 'OK' && res && res[0]) {
                    points.push({ lat: res[0].geometry.location.lat(), lng: res[0].geometry.location.lng(), name: bitisText });
                }
                resolve();
            });
        }));
    }

    Promise.all(promises).then(function(){
        drawWithPoints(points);
    });

}

window.addEventListener('load', function(){
  if (document.getElementById('map')) { setTimeout(initMapOverview, 500); }
});
</script>
<?php endif; ?>

<?php include 'templates/footer1.php'; ?>

<script>
$(function () {
    $("#stopsTable").DataTable({
        "responsive": true, "lengthChange": true, "autoWidth": false,
        "buttons": ["copy", "csv", "excel", "pdf", "print", "colvis"]
    }).buttons().container().appendTo('#stopsTable_wrapper .col-md-6:eq(0)');
});
</script>

<!-- Durak seçimi için harita modalı -->
<div class="modal fade" id="modalStopHarita" tabindex="-1" role="dialog" aria-labelledby="modalStopHaritaLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalStopHaritaLabel">Haritada Durak Konumu Seç</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <div class="form-group" id="stopAutocompleteWrapper" style="position: relative;">
          <div class="input-group">
            <input type="text" id="stopHaritaAramaInput" class="form-control" placeholder="Adres veya yer adı arayın">
            <div class="input-group-append">
              <button class="btn btn-outline-secondary" type="button" id="btnStopHaritaAra"><i class="fas fa-search"></i> Ara</button>
            </div>
          </div>
        </div>
        <div id="stopHarita" style="height: 450px; width: 100%;"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">İptal</button>
        <button type="button" class="btn btn-primary" id="btnStopHaritaTamam">Tamam</button>
      </div>
    </div>
  </div>
</div>

<style>
  .pac-container { z-index: 3000 !important; }
  #modalStopHarita .modal-body { overflow: visible; }
</style>

<script>
  var stopMap, stopMarker, stopAutocomplete, stopGeocoder;

  function initStopMap() {
    var center = { lat: 39.9334, lng: 32.8597 };
    stopMap = new google.maps.Map(document.getElementById('stopHarita'), { center: center, zoom: 12 });
    stopMarker = new google.maps.Marker({ map: stopMap, draggable: true });
    stopGeocoder = new google.maps.Geocoder({ language: 'tr', region: 'TR' });
    var input = document.getElementById('stopHaritaAramaInput');
    stopAutocomplete = new google.maps.places.Autocomplete(input, { componentRestrictions: { country: 'tr' } });
    stopAutocomplete.bindTo('bounds', stopMap);

    stopAutocomplete.addListener('place_changed', function(){
      var place = stopAutocomplete.getPlace();
      if (!place.geometry) return;
      if (place.geometry.viewport) {
        stopMap.fitBounds(place.geometry.viewport);
      } else {
        stopMap.setCenter(place.geometry.location);
        stopMap.setZoom(16);
      }
      stopMarker.setPosition(place.geometry.location);
      stopMarker.setVisible(true);
      // durak adı alanını otomatik doldur
      var nameInput = document.getElementById('durak_adi');
      if (!nameInput.value) {
        nameInput.value = place.formatted_address || place.name || nameInput.value;
      }
    });

    stopMap.addListener('click', function(e){
      stopMarker.setPosition(e.latLng);
      stopMarker.setVisible(true);
      stopGeocoder.geocode({ location: e.latLng }, function(results, status){
        if (status === 'OK' && results && results[0]) {
          document.getElementById('stopHaritaAramaInput').value = results[0].formatted_address;
          var nameInput = document.getElementById('durak_adi');
          if (!nameInput.value) { nameInput.value = results[0].formatted_address; }
        }
      });
    });

    stopMarker.addListener('dragend', function(e){
      // no-op, but selection is updated on confirm
    });
  }

  document.getElementById('btnStopHarita').addEventListener('click', function(){
    $('#modalStopHarita').modal('show');
    setTimeout(function(){
      if (!stopMap) { initStopMap(); } else { google.maps.event.trigger(stopMap, 'resize'); }
    }, 300);
  });

  document.getElementById('btnStopHaritaAra').addEventListener('click', function(){
    var q = document.getElementById('stopHaritaAramaInput').value.trim();
    if (!q) return;
    stopGeocoder.geocode({ address: q, region: 'TR' }, function(results, status){
      if (status === 'OK' && results && results[0]) {
        var loc = results[0].geometry.location;
        stopMap.setCenter(loc); stopMap.setZoom(16);
        stopMarker.setPosition(loc); stopMarker.setVisible(true);
      }
    });
  });

  document.getElementById('stopHaritaAramaInput').addEventListener('keydown', function(e){
    if (e.key === 'Enter') { e.preventDefault(); document.getElementById('btnStopHaritaAra').click(); }
  });

  document.getElementById('btnStopHaritaTamam').addEventListener('click', function(){
    if (stopMarker && stopMarker.getPosition()) {
      var pos = stopMarker.getPosition();
      document.getElementById('lat').value = pos.lat();
      document.getElementById('lng').value = pos.lng();
      var info = document.getElementById('stopKoordinatBilgi');
      info.style.display = 'block';
      info.textContent = 'Seçilen koordinatlar: ' + pos.lat().toFixed(6) + ', ' + pos.lng().toFixed(6);
    }
    $('#modalStopHarita').modal('hide');
  });
</script>

<!-- Google Maps API (Stops modal için) -->
<script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyDC76krSYzm6nRj3336EldWyWIJB4XHZ0w&libraries=places&language=tr&region=TR" async defer></script>
