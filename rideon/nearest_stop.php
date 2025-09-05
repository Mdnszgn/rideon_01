<?php
session_start();

if (!isset($_SESSION['kullanici_id'])) {
    header("Location: login_unified.php");
    exit;
}

require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

// Tüm durakları çek (id, ad, lat, lng, route_id)
$stmt = $db->prepare("SELECT s.id, s.durak_adi, s.lat, s.lng, s.route_id, r.ad as route_adi,
                             v.plaka, v.marka, v.model, v.kapasite,
                             u.ad_soyad as sofor_adi, u.telefon as sofor_tel
                      FROM stops s 
                      LEFT JOIN routes r ON r.id = s.route_id 
                      LEFT JOIN vehicles v ON r.vehicle_id = v.id
                      LEFT JOIN users u ON v.sofor_id = u.id
                      WHERE s.lat IS NOT NULL AND s.lng IS NOT NULL");
$stmt->execute();
$stops = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "En Yakın Durak";
include 'templates/header1.php';
include 'templates/sidebar1.php';
?>

<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6"><h1 class="m-0">En Yakın Durak</h1></div>
      </div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">
      <div class="row">
        <div class="col-md-8">
          <div class="card">
            <div class="card-header"><h3 class="card-title">Harita</h3></div>
            <div class="card-body">
              <div class="form-group">
                <div class="input-group">
                  <input type="text" id="addrSearch" class="form-control" placeholder="Adres veya yer ara">
                  <div class="input-group-append">
                    <button id="btnAddrSearch" class="btn btn-outline-secondary" type="button"><i class="fas fa-search"></i> Ara</button>
                  </div>
                </div>
              </div>
              <div id="nearestMap" style="height: 500px; width: 100%;"></div>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card">
            <div class="card-header"><h3 class="card-title">Seçim Sonucu</h3></div>
            <div class="card-body" id="resultPanel">
              <p class="text-muted">Haritadan konum seçin veya adres arayın.</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</div>

<?php include 'templates/footer1.php'; ?>

<script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyDC76krSYzm6nRj3336EldWyWIJB4XHZ0w&libraries=places&language=tr&region=TR" async defer></script>
<script>
  var map, userMarker, geocoder, autocomplete; 
  var stops = <?php echo json_encode($stops); ?>;

  function initNearest() {
    var center = { lat: 39.9334, lng: 32.8597 };
    map = new google.maps.Map(document.getElementById('nearestMap'), { center: center, zoom: 12 });
    geocoder = new google.maps.Geocoder({ language: 'tr', region: 'TR' });
    autocomplete = new google.maps.places.Autocomplete(document.getElementById('addrSearch'), { componentRestrictions: { country: 'tr' } });
    autocomplete.bindTo('bounds', map);

    autocomplete.addListener('place_changed', function(){
      var place = autocomplete.getPlace();
      if (!place.geometry) return;
      map.setCenter(place.geometry.location); map.setZoom(15);
      setUserPoint(place.geometry.location);
      showNearest(place.geometry.location);
    });

    map.addListener('click', function(e){
      setUserPoint(e.latLng);
      showNearest(e.latLng);
    });

    document.getElementById('btnAddrSearch').addEventListener('click', function(){
      var q = document.getElementById('addrSearch').value.trim();
      if (!q) return;
      geocoder.geocode({ address: q, region: 'TR' }, function(res, st){
        if (st === 'OK' && res && res[0]) {
          map.setCenter(res[0].geometry.location); map.setZoom(15);
          setUserPoint(res[0].geometry.location);
          showNearest(res[0].geometry.location);
        }
      });
    });
  }

  function setUserPoint(latlng) {
    if (!userMarker) userMarker = new google.maps.Marker({ map: map, draggable: false, icon: { path: google.maps.SymbolPath.CIRCLE, scale: 6, fillColor: '#007bff', fillOpacity: 1, strokeColor: '#fff', strokeWeight: 2 } });
    userMarker.setPosition(latlng);
  }

  function showNearest(latlng) {
    if (!stops || stops.length === 0) return;
    var nearest = null; var nearestDist = Infinity;
    stops.forEach(function(s){
      if (!s.lat || !s.lng) return;
      var d = haversine(latlng.lat(), latlng.lng(), parseFloat(s.lat), parseFloat(s.lng));
      if (d < nearestDist) { nearestDist = d; nearest = s; }
    });
    var panel = document.getElementById('resultPanel');
    if (!nearest) { panel.innerHTML = '<p class="text-danger">Uygun durak bulunamadı.</p>'; return; }

    var vehicleLine = '';
    if (nearest.plaka) {
      vehicleLine = '<span class="badge badge-primary mr-1"><i class="fas fa-bus"></i> ' + escapeHtml(nearest.plaka) + '</span>' +
                    '<span class="badge badge-info mr-1">' + escapeHtml((nearest.marka||'') + ' ' + (nearest.model||'')) + '</span>' +
                    (nearest.kapasite ? '<span class="badge badge-success">Kapasite: ' + nearest.kapasite + '</span>' : '');
    }
    var driverLine = '';
    if (nearest.sofor_adi) {
      var tel = nearest.sofor_tel || '';
      var telClean = tel.replace(/[^\d]/g,'');
      var phoneBtn = tel ? (' <a class="btn btn-xs btn-outline-primary ml-1" href="tel:' + telClean + '"><i class="fas fa-phone"></i></a>') : '';
      var waBtn = telClean ? (' <a class="btn btn-xs btn-outline-success ml-1" target="_blank" href="https://wa.me/' + telClean + '"><i class="fab fa-whatsapp"></i></a>') : '';
      driverLine = '<span class="badge badge-warning text-dark"><i class="fas fa-id-badge"></i> ' + escapeHtml(nearest.sofor_adi) + '</span>' + phoneBtn + waBtn;
    } else {
      driverLine = '<span class="text-muted">Şoför atanmamış</span>';
    }

    panel.innerHTML = '' +
      '<p><strong>En Yakın Durak:</strong><br><span class="badge badge-dark">' + escapeHtml(nearest.durak_adi) + '</span> <small class="text-muted">(' + nearestDist.toFixed(2) + ' km)</small></p>' +
      '<p><strong>Güzergah:</strong><br><span class="badge badge-secondary">' + escapeHtml(nearest.route_adi || '-') + '</span></p>' +
      '<div class="mb-2">' + vehicleLine + '</div>' +
      '<div class="mb-3">' + driverLine + '</div>' +
      '<div id="miniRoute" style="height: 220px; width: 100%; border: 1px solid #e9ecef; border-radius: .25rem;"></div>' +
      (<?php echo json_encode($_SESSION['rol'] ?? ''); ?> === 'admin' ?
        '<a class="btn btn-sm btn-info mt-2" href="stops.php?route_id=' + nearest.route_id + '"><i class="fas fa-route"></i> Güzergahı Gör</a>'
        : '') ;

    // Mini rota: sadece seçilen nokta -> en yakın durak
    var mini = new google.maps.Map(document.getElementById('miniRoute'), { center: latlng, zoom: 13 });
    var dirS = new google.maps.DirectionsService();
    var dirR = new google.maps.DirectionsRenderer({ map: mini });
    dirS.route({
      origin: latlng,
      destination: new google.maps.LatLng(parseFloat(nearest.lat), parseFloat(nearest.lng)),
      travelMode: google.maps.TravelMode.DRIVING
    }, function(res, st){ if (st === 'OK') dirR.setDirections(res); });
  }

  function haversine(lat1, lon1, lat2, lon2) {
    function toRad(x){ return x * Math.PI / 180; }
    var R = 6371; // km
    var dLat = toRad(lat2-lat1);
    var dLon = toRad(lon2-lon1);
    var a = Math.sin(dLat/2)*Math.sin(dLat/2) + Math.cos(toRad(lat1))*Math.cos(toRad(lat2))*Math.sin(dLon/2)*Math.sin(dLon/2);
    var c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
    return R * c;
  }

  function escapeHtml(str){ return (str||'').replace(/[&<>"']/g, function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;','\'':'&#39;'}[c]; }); }

  window.addEventListener('load', function(){ setTimeout(initNearest, 400); });
</script>

<style>
  #resultPanel .badge { font-size: 90%; }
  #resultPanel .badge + .badge { margin-left: .25rem; }
  #resultPanel .btn-xs { padding: .125rem .35rem; font-size: .75rem; line-height: 1; }
</style>


