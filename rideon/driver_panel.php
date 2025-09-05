<?php
session_start();

if (!isset($_SESSION['kullanici_id']) || ($_SESSION['rol'] ?? '') !== 'sofor') {
    header("Location: login_unified.php");
    exit;
}

require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();
$driver_id = $_SESSION['kullanici_id'];

// Şoföre atanmış araç
$stmt = $db->prepare("SELECT v.*, r.id as route_id, r.ad as route_adi, r.baslangic as route_baslangic, r.bitis as route_bitis FROM vehicles v LEFT JOIN routes r ON r.vehicle_id = v.id WHERE v.sofor_id = :sid");
$stmt->bindParam(':sid', $driver_id);
$stmt->execute();
$vehicle = $stmt->fetch(PDO::FETCH_ASSOC);

$stops = [];
$passengers = [];
if ($vehicle && $vehicle['route_id']) {
  // Duraklar
  $st = $db->prepare("SELECT id, durak_adi, lat, lng, sira, gecis_saat, gecis_dakika FROM stops WHERE route_id = :rid ORDER BY sira ASC");
  $st->bindParam(':rid', $vehicle['route_id']);
  $st->execute();
  $stops = $st->fetchAll(PDO::FETCH_ASSOC);

  // Yolcular (users ile join)
  $pt = $db->prepare("SELECT p.id, u.ad_soyad, u.telefon, s.durak_adi, s.gecis_saat, s.gecis_dakika, s.sira
                      FROM passengers p
                      LEFT JOIN users u ON u.id = p.user_id
                      LEFT JOIN stops s ON s.id = p.stop_id
                      WHERE p.vehicle_id = :vid
                      ORDER BY s.sira");
  $pt->bindParam(':vid', $vehicle['id']);
  $pt->execute();
  $passengers = $pt->fetchAll(PDO::FETCH_ASSOC);
}

$page_title = 'Şoför Paneli';
include 'templates/header1.php';
include 'templates/sidebar1.php';
?>

<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2"><div class="col-sm-6"><h1 class="m-0">Şoför Paneli</h1></div></div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">
      <?php if (!$vehicle): ?>
        <div class="alert alert-warning">Herhangi bir araç atanmamış.</div>
      <?php else: ?>
      <div class="row">
        <div class="col-md-4">
          <div class="card">
            <div class="card-header"><h3 class="card-title">Araç Bilgileri</h3></div>
            <div class="card-body">
              <p><strong>Plaka:</strong> <?php echo htmlspecialchars($vehicle['plaka']); ?></p>
              <p><strong>Marka/Model:</strong> <?php echo htmlspecialchars(($vehicle['marka'] ?? '').' '.($vehicle['model'] ?? '')); ?></p>
              <p><strong>Kapasite:</strong> <?php echo (int)$vehicle['kapasite']; ?> (Yolcu: <?php echo count($passengers); ?>)</p>
              <p><strong>Durum:</strong> <?php echo htmlspecialchars($vehicle['durum']); ?></p>
              <?php if ($vehicle['route_id']): ?>
              <hr>
              <p><strong>Güzergah:</strong> <?php echo htmlspecialchars($vehicle['route_adi']); ?></p>
              <?php endif; ?>
            </div>
          </div>

          <div class="card">
            <div class="card-header"><h3 class="card-title">Yolcular</h3></div>
            <div class="card-body p-0">
              <ul class="list-group list-group-flush">
                <?php foreach ($passengers as $p): ?>
                  <li class="list-group-item">
                    <strong><?php echo htmlspecialchars($p['ad_soyad']); ?></strong><br>
                    <?php if (!empty($p['durak_adi'])): ?>
                      <small><i class="fas fa-map-pin"></i> Durak: <?php echo htmlspecialchars($p['durak_adi']); ?><?php if ($p['gecis_saat'] !== null): ?>, Saat: <?php echo str_pad((int)$p['gecis_saat'],2,'0',STR_PAD_LEFT).':'.str_pad((int)$p['gecis_dakika'],2,'0',STR_PAD_LEFT); ?><?php endif; ?></small>
                    <?php endif; ?>
                  </li>
                <?php endforeach; if (empty($passengers)): ?>
                  <li class="list-group-item text-muted">Kayıtlı yolcu yok.</li>
                <?php endif; ?>
              </ul>
            </div>
          </div>
        </div>

        <div class="col-md-8">
          <div class="card">
            <div class="card-header"><h3 class="card-title">Rota Haritası</h3></div>
            <div class="card-body">
              <div id="driverMap" style="height: 480px; width: 100%;"></div>
              <div class="mt-2" id="routeStats"></div>
            </div>
          </div>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </section>
</div>

<?php include 'templates/footer1.php'; ?>

<?php if ($vehicle && $vehicle['route_id']): ?>
<script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyDC76krSYzm6nRj3336EldWyWIJB4XHZ0w&libraries=places&language=tr&region=TR" async defer></script>
<script>
  function initDriver() {
    var map = new google.maps.Map(document.getElementById('driverMap'), { center: { lat: 39.9334, lng: 32.8597 }, zoom: 12 });
    var directionsService = new google.maps.DirectionsService();
    var directionsRenderer = new google.maps.DirectionsRenderer({ map: map });
    var stops = <?php echo json_encode($stops); ?>;
    var points = stops.filter(s => s.lat && s.lng).map(s => ({ lat: parseFloat(s.lat), lng: parseFloat(s.lng), name: s.durak_adi }));
    var startText = <?php echo json_encode($vehicle['route_baslangic'] ?? null); ?>;
    var endText = <?php echo json_encode($vehicle['route_bitis'] ?? null); ?>;

    var geocoder = new google.maps.Geocoder();

    function draw(pointsAll) {
      if (pointsAll.length === 0) return;
      if (pointsAll.length === 1) { new google.maps.Marker({ position: pointsAll[0], map, title: pointsAll[0].name || '' }); map.setCenter(pointsAll[0]); return; }
      var origin = pointsAll[0]; var destination = pointsAll[pointsAll.length-1];
      var waypoints = pointsAll.slice(1, pointsAll.length-1).map(p => ({ location: new google.maps.LatLng(p.lat, p.lng), stopover: true }));
      directionsService.route({ origin: new google.maps.LatLng(origin.lat, origin.lng), destination: new google.maps.LatLng(destination.lat, destination.lng), waypoints: waypoints, travelMode: google.maps.TravelMode.DRIVING }, function(res, st){
        if (st === 'OK') {
          directionsRenderer.setDirections(res);
          var totalKm = 0; var totalMin = 0;
          res.routes[0].legs.forEach(function(l){ totalKm += l.distance.value; totalMin += l.duration.value; });
          totalKm = (totalKm/1000).toFixed(1);
          totalMin = Math.round(totalMin/60);
          document.getElementById('routeStats').innerHTML = '<strong>Toplam Mesafe:</strong> ' + totalKm + ' km &nbsp; <strong>Tahmini Süre:</strong> ' + totalMin + ' dk';
        }
      });
    }

    // Başlangıç/bitişi geocode edip başa/sona ekle
    var promises = [];
    var pts = points.slice();
    if (startText) {
      promises.push(new Promise(function(resolve){ geocoder.geocode({ address: startText }, function(r,s){ if (s==='OK'&&r&&r[0]) pts.unshift({ lat: r[0].geometry.location.lat(), lng: r[0].geometry.location.lng(), name: startText }); resolve(); }); }));
    }
    if (endText) {
      promises.push(new Promise(function(resolve){ geocoder.geocode({ address: endText }, function(r,s){ if (s==='OK'&&r&&r[0]) pts.push({ lat: r[0].geometry.location.lat(), lng: r[0].geometry.location.lng(), name: endText }); resolve(); }); }));
    }

    Promise.all(promises).then(function(){ draw(pts); });
  }
  window.addEventListener('load', function(){ setTimeout(initDriver, 400); });
</script>
<?php endif; ?>


