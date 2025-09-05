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

// Güzergah ekleme
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add') {
    $ad = trim($_POST['ad']);
    $baslangic = trim($_POST['baslangic']);
    $bitis = trim($_POST['bitis']);
    $aciklama = trim($_POST['aciklama']);
    $vehicle_id = !empty($_POST['vehicle_id']) ? (int)$_POST['vehicle_id'] : null;
    $durum = $_POST['durum'];
    
    if (empty($ad)) {
        $error = 'Lütfen güzergah adını girin.';
    } else {
        // Eğer araç seçildiyse, bu araç başka bir güzergahta kullanılıyor mu kontrol et
        if ($vehicle_id) {
            $check_query = "SELECT id, ad FROM routes WHERE vehicle_id = :vehicle_id";
            $check_stmt = $db->prepare($check_query);
            $check_stmt->bindParam(':vehicle_id', $vehicle_id);
            $check_stmt->execute();
            
            if ($check_stmt->rowCount() > 0) {
                $existing_route = $check_stmt->fetch(PDO::FETCH_ASSOC);
                $error = 'Seçilen araç zaten "' . $existing_route['ad'] . '" güzergahında kullanılıyor.';
            } else {
                $query = "INSERT INTO routes (ad, baslangic, bitis, aciklama, vehicle_id, durum) 
                          VALUES (:ad, :baslangic, :bitis, :aciklama, :vehicle_id, :durum)";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':ad', $ad);
                $stmt->bindParam(':baslangic', $baslangic);
                $stmt->bindParam(':bitis', $bitis);
                $stmt->bindParam(':aciklama', $aciklama);
                $stmt->bindParam(':vehicle_id', $vehicle_id);
                $stmt->bindParam(':durum', $durum);
                
                if ($stmt->execute()) {
                    $route_id = $db->lastInsertId();
                    $new_values = [
                        'ad' => $ad,
                        'baslangic' => $baslangic,
                        'bitis' => $bitis,
                        'aciklama' => $aciklama,
                        'vehicle_id' => $vehicle_id,
                        'durum' => $durum
                    ];
                    
                    // Log kaydı
                    $logger->logCreate('routes', $route_id, $new_values, "Yeni güzergah eklendi: $ad ($baslangic - $bitis)");
                    
                    $message = 'Güzergah başarıyla eklendi.';
                } else {
                    $error = 'Güzergah eklenirken hata oluştu.';
                }
            }
        } else {
            // Araç seçilmediyse normal ekleme
            $query = "INSERT INTO routes (ad, baslangic, bitis, aciklama, vehicle_id, durum) 
                      VALUES (:ad, :baslangic, :bitis, :aciklama, :vehicle_id, :durum)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':ad', $ad);
            $stmt->bindParam(':baslangic', $baslangic);
            $stmt->bindParam(':bitis', $bitis);
            $stmt->bindParam(':aciklama', $aciklama);
            $stmt->bindParam(':vehicle_id', $vehicle_id);
            $stmt->bindParam(':durum', $durum);
            
            if ($stmt->execute()) {
                $route_id = $db->lastInsertId();
                $new_values = [
                    'ad' => $ad,
                    'baslangic' => $baslangic,
                    'bitis' => $bitis,
                    'aciklama' => $aciklama,
                    'vehicle_id' => $vehicle_id,
                    'durum' => $durum
                ];
                
                // Log kaydı
                $logger->logCreate('routes', $route_id, $new_values, "Yeni güzergah eklendi: $ad ($baslangic - $bitis)");
                
                $message = 'Güzergah başarıyla eklendi.';
            } else {
                $error = 'Güzergah eklenirken hata oluştu.';
            }
        }
    }
}

// Güzergah silme
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = $_GET['delete'];
    
    // Önce bu güzergaha ait durakları kontrol et
    $check_query = "SELECT COUNT(*) as count FROM stops WHERE route_id = :route_id";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->bindParam(':route_id', $id);
    $check_stmt->execute();
    $stop_count = $check_stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    if ($stop_count > 0) {
        $error = 'Bu güzergaha ait duraklar bulunduğu için silinemez. Önce durakları silin.';
    } else {
        $query = "DELETE FROM routes WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        
        // Silinmeden önce güzergah bilgilerini al
        $route_query = "SELECT ad, baslangic, bitis FROM routes WHERE id = :id";
        $route_stmt = $db->prepare($route_query);
        $route_stmt->bindParam(':id', $id);
        $route_stmt->execute();
        $route_info = $route_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($route_info) {
            $query = "DELETE FROM routes WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $id);
            
            if ($stmt->execute()) {
                // Log kaydı
                $old_values = $route_info;
                $logger->logDelete('routes', $id, $old_values, "Güzergah silindi: {$route_info['ad']} ({$route_info['baslangic']} - {$route_info['bitis']})");
                
                $message = 'Güzergah başarıyla silindi.';
            } else {
                $error = 'Güzergah silinirken hata oluştu.';
            }
        } else {
            $error = 'Güzergah bulunamadı.';
        }
    }
}

// Araçları listele (select için) - sadece güzergahı olmayan araçlar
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
$vehicles_stmt->execute();
$vehicles = $vehicles_stmt->fetchAll(PDO::FETCH_ASSOC);

// Eğer hiç araç yoksa veya tüm araçlar zaten güzergahlara atanmışsa
if (empty($vehicles)) {
    // Tüm aktif araçları kontrol et
    $all_vehicles_query = "SELECT COUNT(*) as count FROM vehicles WHERE durum = 'aktif'";
    $all_vehicles_stmt = $db->prepare($all_vehicles_query);
    $all_vehicles_stmt->execute();
    $total_vehicles = $all_vehicles_stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    if ($total_vehicles == 0) {
        $error = 'Sistemde hiç aktif araç bulunmamaktadır. Önce araç ekleyin.';
    }
}

// Güzergahları listele
$query = "SELECT r.id, r.ad, r.baslangic, r.bitis, r.durum, r.created_at, r.vehicle_id,
          v.plaka, v.marka, v.model,
          (SELECT COUNT(*) FROM stops WHERE route_id = r.id) as stop_count
          FROM routes r 
          LEFT JOIN vehicles v ON r.vehicle_id = v.id
          ORDER BY r.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$routes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Güzergah Yönetimi";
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
                    <h1 class="m-0">Güzergah Yönetimi</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="index.php">Ana Sayfa</a></li>
                        <li class="breadcrumb-item active">Güzergahlar</li>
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
                    <!-- Güzergah Ekleme Formu -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Yeni Güzergah Ekle</h3>
                        </div>
                        <div class="card-body">
                            <form method="post">
                                <input type="hidden" name="action" value="add">
                                
                                <div class="form-group">
                                    <label for="ad">Güzergah Adı *</label>
                                    <input type="text" class="form-control" id="ad" name="ad" required 
                                           placeholder="Kadıköy - Beşiktaş">
                                </div>
                                
                                <div class="form-group">
                                    <label for="baslangic">Başlangıç Noktası</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" id="baslangic" name="baslangic" 
                                               placeholder="Kadıköy">
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-outline-primary" id="btnBaslangicHarita">
                                                <i class="fas fa-map-marker-alt"></i> Haritada Seç
                                            </button>
                                        </div>
                                    </div>
                                    <input type="hidden" id="baslangic_lat" name="baslangic_lat">
                                    <input type="hidden" id="baslangic_lng" name="baslangic_lng">
                                    <small class="form-text text-muted" id="baslangicKoordinatBilgi" style="display:none;"></small>
                                </div>
                                
                                <div class="form-group">
                                    <label for="bitis">Bitiş Noktası</label>
                                    <input type="text" class="form-control" id="bitis" name="bitis" 
                                           placeholder="Beşiktaş">
                                </div>
                                
                                <div class="form-group">
                                    <label for="aciklama">Açıklama</label>
                                    <textarea class="form-control" id="aciklama" name="aciklama" rows="3" 
                                              placeholder="Güzergah hakkında açıklama"></textarea>
                                </div>
                                
                                <div class="form-group">
                                    <label for="vehicle_id">Araç</label>
                                    <select class="form-control" id="vehicle_id" name="vehicle_id">
                                        <option value="">Araç Seçiniz</option>
                                        <?php foreach ($vehicles as $vehicle): ?>
                                            <option value="<?php echo $vehicle['id']; ?>">
                                                <?php echo htmlspecialchars($vehicle['plaka'] . ' - ' . $vehicle['marka'] . ' ' . $vehicle['model']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if (empty($vehicles)): ?>
                                        <small class="text-muted">
                                            <i class="fas fa-info-circle"></i>
                                            Tüm araçlar zaten güzergahlara atanmış durumda.
                                        </small>
                                    <?php else: ?>
                                        <small class="text-muted">
                                            <i class="fas fa-info-circle"></i>
                                            Sadece güzergahı olmayan araçlar listelenmektedir.
                                        </small>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="form-group">
                                    <label for="durum">Durum</label>
                                    <select class="form-control" id="durum" name="durum">
                                        <option value="aktif">Aktif</option>
                                        <option value="pasif">Pasif</option>
                                    </select>
                                </div>
                                
                                <button type="submit" class="btn btn-primary">Güzergah Ekle</button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-8">
                    <!-- Güzergah Listesi -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Güzergah Listesi</h3>
                        </div>
                        <div class="card-body">
                            <table id="routesTable" class="table table-bordered table-striped dataTable dtr-inline">
                                <thead>
                                                                         <tr>
                                         <th>ID</th>
                                         <th>Güzergah Adı</th>
                                         <th>Başlangıç</th>
                                         <th>Bitiş</th>
                                         <th>Araç</th>
                                         <th>Durak Sayısı</th>
                                         <th>Durum</th>
                                         <th>Kayıt Tarihi</th>
                                         <th>İşlemler</th>
                                     </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($routes as $route): ?>
                                                                         <tr>
                                         <td><?php echo $route['id']; ?></td>
                                         <td><strong><?php echo htmlspecialchars($route['ad']); ?></strong></td>
                                         <td><?php echo htmlspecialchars($route['baslangic'] ?? '-'); ?></td>
                                         <td><?php echo htmlspecialchars($route['bitis'] ?? '-'); ?></td>
                                         <td>
                                             <?php if ($route['plaka']): ?>
                                                 <strong><?php echo htmlspecialchars($route['plaka']); ?></strong><br>
                                                 <small class="text-muted"><?php echo htmlspecialchars($route['marka'] . ' ' . $route['model']); ?></small>
                                             <?php else: ?>
                                                 <span class="text-muted">Atanmamış</span>
                                             <?php endif; ?>
                                         </td>
                                         <td>
                                             <span class="badge badge-info"><?php echo $route['stop_count']; ?> durak</span>
                                         </td>
                                         <td>
                                             <?php
                                             $durum_class = $route['durum'] == 'aktif' ? 'success' : 'secondary';
                                             $durum_text = $route['durum'] == 'aktif' ? 'Aktif' : 'Pasif';
                                             ?>
                                             <span class="badge badge-<?php echo $durum_class; ?>">
                                                 <?php echo $durum_text; ?>
                                             </span>
                                         </td>
                                         <td><?php echo date('d.m.Y H:i', strtotime($route['created_at'])); ?></td>
                                         <td>
                                             <a href="route_edit.php?id=<?php echo $route['id']; ?>" class="btn btn-sm btn-info">
                                                 <i class="fas fa-edit"></i>
                                             </a>
                                             <a href="stops.php?route_id=<?php echo $route['id']; ?>" class="btn btn-sm btn-warning">
                                                 <i class="fas fa-map-marker-alt"></i>
                                             </a>
                                             <a href="?delete=<?php echo $route['id']; ?>" class="btn btn-sm btn-danger" 
                                                onclick="return confirm('Bu güzergahı silmek istediğinizden emin misiniz?')">
                                                 <i class="fas fa-trash"></i>
                                             </a>
                                         </td>
                                     </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                                                 <tfoot>
                                     <tr>
                                         <th>ID</th>
                                         <th>Güzergah Adı</th>
                                         <th>Başlangıç</th>
                                         <th>Bitiş</th>
                                         <th>Araç</th>
                                         <th>Durak Sayısı</th>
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

<style>
  /* Google Places öneri kutusu modalın üzerinde kalsın */
  .pac-container { z-index: 3000 !important; }
  .modal.show .pac-container { z-index: 3000 !important; }
  /* AdminLTE/Bootstrap overflow içlerinde taşmayı engelleme */
  #modalBaslangicHarita .modal-body { overflow: visible; }
  #autocompleteWrapper { position: relative; }
  #autocompleteResults { position: absolute; left: 0; right: 0; z-index: 3050; box-shadow: 0 8px 24px rgba(0,0,0,.12); }
  #autocompleteResults .list-group-item { padding: .5rem .75rem; }
  #autocompleteResults .list-group-item:hover { background: #f5f5f5; }
  /* Map kontrolü için input görünürlüğü */
  #haritaAramaInput.pac-target-input { background-clip: padding-box; }
  /* AdminLTE control-sidebar vs. ile çakışmayı engelle */
  .control-sidebar, .control-sidebar::before { z-index: 1040; }
  .modal { z-index: 1050; }
</style>

<script>
$(function () {
    $("#routesTable").DataTable({
        "responsive": true, "lengthChange": true, "autoWidth": false,
        "buttons": ["copy", "csv", "excel", "pdf", "print", "colvis"]
    }).buttons().container().appendTo('#routesTable_wrapper .col-md-6:eq(0)');
});
</script>

<!-- Başlangıç noktası için harita modalı -->
<div class="modal fade" id="modalBaslangicHarita" tabindex="-1" role="dialog" aria-labelledby="modalBaslangicHaritaLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalBaslangicHaritaLabel">Haritada Başlangıç Noktası Seç</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <div class="form-group" id="autocompleteWrapper" style="position: relative;">
          <div class="input-group">
            <input type="text" id="haritaAramaInput" class="form-control" placeholder="Adres veya yer adı arayın">
            <div class="input-group-append">
              <button class="btn btn-outline-secondary" type="button" id="btnHaritaAra"><i class="fas fa-search"></i> Ara</button>
            </div>
          </div>
          
        </div>
        <div id="baslangicHarita" style="height: 450px; width: 100%;"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">İptal</button>
        <button type="button" class="btn btn-primary" id="btnHaritaTamam">Tamam</button>
      </div>
    </div>
  </div>
  </div>

<script>
  var baslangicMap;
  var baslangicMarker;
  var placesAutocomplete;
  var geocoder;
  var secilenKonum = null;

  function initBaslangicMap() {
    var ankara = { lat: 39.9334, lng: 32.8597 };
    baslangicMap = new google.maps.Map(document.getElementById('baslangicHarita'), {
      center: ankara,
      zoom: 12
    });

    baslangicMarker = new google.maps.Marker({
      map: baslangicMap,
      draggable: true
    });

    // Arama kutusu - Autocomplete
    var input = document.getElementById('haritaAramaInput');
    // Map kontrolüne taşımıyoruz; modal içindeki yerinde kalacak
    placesAutocomplete = new google.maps.places.Autocomplete(input, { componentRestrictions: { country: 'tr' } });
    placesAutocomplete.bindTo('bounds', baslangicMap);

    placesAutocomplete.addListener('place_changed', function() {
      var place = placesAutocomplete.getPlace();
      if (!place.geometry) { return; }

      if (place.geometry.viewport) {
        baslangicMap.fitBounds(place.geometry.viewport);
      } else {
        baslangicMap.setCenter(place.geometry.location);
        baslangicMap.setZoom(16);
      }

      baslangicMarker.setPosition(place.geometry.location);
      baslangicMarker.setVisible(true);
      secilenKonum = {
        lat: place.geometry.location.lat(),
        lng: place.geometry.location.lng(),
        ad: place.formatted_address || (place.name || '')
      };
    });

    // SearchBox kaldırıldı; Autocomplete + Geocoder kullanıyoruz

    // Places Service ve Geocoder
    placesService = new google.maps.places.PlacesService(baslangicMap);
    geocoder = new google.maps.Geocoder({
      language: 'tr',
      region: 'TR'
    });

    // Ara butonu - geocode ile adres arama
    document.getElementById('btnHaritaAra').addEventListener('click', function(){
      var q = document.getElementById('haritaAramaInput').value.trim();
      if (!q) return;
      geocoder.geocode({ address: q, region: 'TR' }, function(results, status){
        if (status === 'OK' && results && results[0]) {
          var loc = results[0].geometry.location;
          baslangicMap.setCenter(loc);
          baslangicMap.setZoom(16);
          baslangicMarker.setPosition(loc);
          baslangicMarker.setVisible(true);
          secilenKonum = { lat: loc.lat(), lng: loc.lng(), ad: results[0].formatted_address };
        }
      });
    });

    // Enter ile arama
    document.getElementById('haritaAramaInput').addEventListener('keydown', function(e){
      if (e.key === 'Enter') {
        e.preventDefault();
        document.getElementById('btnHaritaAra').click();
      }
    });

    // Haritaya tıklayınca konum seç
    baslangicMap.addListener('click', function(e) {
      baslangicMarker.setPosition(e.latLng);
      baslangicMarker.setVisible(true);
      secilenKonum = {
        lat: e.latLng.lat(),
        lng: e.latLng.lng(),
        ad: document.getElementById('baslangic').value || ''
      };
      // Ters geocode ile adresi bulmaya çalış
      geocoder.geocode({ location: e.latLng }, function(results, status) {
        if (status === 'OK' && results && results[0]) {
          document.getElementById('haritaAramaInput').value = results[0].formatted_address;
          secilenKonum.ad = results[0].formatted_address;
        }
      });
    });

    // Marker sürüklenince güncelle
    baslangicMarker.addListener('dragend', function(e) {
      secilenKonum = {
        lat: e.latLng.lat(),
        lng: e.latLng.lng(),
        ad: document.getElementById('baslangic').value || ''
      };
    });
  }

  // Modal açma
  document.getElementById('btnBaslangicHarita').addEventListener('click', function() {
    $('#modalBaslangicHarita').modal('show');
    setTimeout(function(){
      if (!baslangicMap) {
        initBaslangicMap();
      } else {
        google.maps.event.trigger(baslangicMap, 'resize');
      }
      // pac-container z-index garanti altına alınsın
      ensurePacZIndex();
    }, 300);
  });

  // pac-container z-index'ini izleyip düzelt
  var pacObserver;
  function ensurePacZIndex() {
    var bump = function(){
      document.querySelectorAll('.pac-container').forEach(function(el){ el.style.zIndex = 3000; });
    };
    bump();
    if (pacObserver) pacObserver.disconnect();
    pacObserver = new MutationObserver(function(mutations){ bump(); });
    pacObserver.observe(document.body, { childList: true, subtree: true });
  }
  $('#modalBaslangicHarita').on('hidden.bs.modal', function(){ if (pacObserver) pacObserver.disconnect(); });

  // Ara butonu ve Enter - geocoder hazır olduktan sonra bağlanacak

  // Autocomplete sonuçları için ekstra listeyi kaldırdık; varsayılan Google dropdown yeterli

  function confirmBaslangicSelection() {
    var inputEl = document.getElementById('haritaAramaInput');
    var typed = (inputEl.value || '').trim();
    // 1) Marker seçiliyse onu kullan
    if (!secilenKonum && baslangicMarker && baslangicMarker.getPosition()) {
      secilenKonum = {
        lat: baslangicMarker.getPosition().lat(),
        lng: baslangicMarker.getPosition().lng(),
        ad: typed || document.getElementById('baslangic').value || ''
      };
    }
    // 2) Seçim yok ama metin varsa: geocode et, sonra onayla
    if (!secilenKonum && typed) {
      geocoder.geocode({ address: typed, region: 'TR' }, function(results, status){
        if (status === 'OK' && results && results[0]) {
          var loc = results[0].geometry.location;
          secilenKonum = { lat: loc.lat(), lng: loc.lng(), ad: results[0].formatted_address || typed };
          baslangicMarker.setPosition(loc);
          baslangicMarker.setVisible(true);
          // recursive finalize
          finalizeSelection();
        }
      });
      return;
    }
    finalizeSelection();
  }

  function finalizeSelection() {
    if (!secilenKonum) return;
    document.getElementById('baslangic_lat').value = secilenKonum.lat;
    document.getElementById('baslangic_lng').value = secilenKonum.lng;
    // Ad alanını her zaman seçilen adrese ayarla
    var adInput = document.getElementById('baslangic');
    if (secilenKonum.ad) {
      adInput.value = secilenKonum.ad;
    }
    var info = document.getElementById('baslangicKoordinatBilgi');
    info.style.display = 'block';
    info.textContent = 'Seçilen koordinatlar: ' + Number(secilenKonum.lat).toFixed(6) + ', ' + Number(secilenKonum.lng).toFixed(6);
    $('#modalBaslangicHarita').modal('hide');
  }

  // Tamam butonu - basit ve sağlam onay
  function writeAddressToBaslangicAndClose() {
    var txt = (document.getElementById('haritaAramaInput').value || '').trim();
    document.getElementById('baslangic').value = txt;
    $('#modalBaslangicHarita').modal('hide');
  }

  document.getElementById('btnHaritaTamam').addEventListener('click', function(e){
    e.preventDefault();
    writeAddressToBaslangicAndClose();
  });

  // Input'ta Enter ile doğrudan onay (seçim yapılmışsa)
  document.getElementById('haritaAramaInput').addEventListener('keydown', function(e){
    if (e.key === 'Enter') {
      e.preventDefault();
      writeAddressToBaslangicAndClose();
    }
  });
</script>

<!-- Google Maps API (Places ile) -->
<script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyDC76krSYzm6nRj3336EldWyWIJB4XHZ0w&libraries=places" async defer></script>
  