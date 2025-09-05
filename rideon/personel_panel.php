<?php
session_start();

// Giriş kontrolü - sadece personel (yolcu) girebilir
if (!isset($_SESSION['kullanici_id']) || $_SESSION['rol'] !== 'yolcu') {
    header("Location: login_unified.php");
    exit;
}

require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

$user_id = $_SESSION['kullanici_id'];

// Personelin atandığı araç ve durak bilgilerini al
$query = "SELECT 
            p.id as passenger_id,
            p.durum as passenger_durum,
            v.id as vehicle_id,
            v.plaka,
            v.marka,
            v.model,
            v.kapasite,
            v.durum as vehicle_durum,
            u_sofor.id as sofor_id,
            u_sofor.ad_soyad as sofor_adi,
            u_sofor.telefon as sofor_telefon,
            r.id as route_id,
            r.ad as route_adi,
            r.baslangic,
            r.bitis,
            s.id as stop_id,
            s.durak_adi,
            s.lat,
            s.lng,
            s.sira
          FROM passengers p
          LEFT JOIN vehicles v ON p.vehicle_id = v.id
          LEFT JOIN users u_sofor ON v.sofor_id = u_sofor.id
          LEFT JOIN routes r ON p.route_id = r.id
          LEFT JOIN stops s ON p.stop_id = s.id
          WHERE p.user_id = :user_id AND p.durum = 'aktif'
          ORDER BY p.created_at DESC
          LIMIT 1";

$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$assignment = $stmt->fetch(PDO::FETCH_ASSOC);

// Personelin tüm geçmiş seyahatlerini al
$history_query = "SELECT 
                            p.durum,
                    v.plaka,
                    r.ad as route_adi,
                    s.durak_adi
                  FROM passengers p
                  LEFT JOIN vehicles v ON p.vehicle_id = v.id
                  LEFT JOIN routes r ON p.route_id = r.id
                  LEFT JOIN stops s ON p.stop_id = s.id
                  WHERE p.user_id = :user_id
                  ORDER BY p.created_at DESC
                  LIMIT 10";

$history_stmt = $db->prepare($history_query);
$history_stmt->bindParam(':user_id', $user_id);
$history_stmt->execute();
$history = $history_stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Personel Paneli";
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
                    <h1 class="m-0">Personel Paneli</h1>
                    <p class="text-muted">Hoş geldiniz, <?php echo htmlspecialchars($_SESSION['ad_soyad']); ?>!</p>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="#">Ana Sayfa</a></li>
                        <li class="breadcrumb-item active">Personel Paneli</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">
            <?php if ($assignment): ?>
                <!-- Aktif Atama Bilgileri -->
                <div class="row">
                    <div class="col-md-6">
                        <!-- Araç Bilgileri -->
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-bus"></i> Atanan Araç Bilgileri
                                </h3>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-sm-6">
                                        <p><strong>Plaka:</strong> <?php echo htmlspecialchars($assignment['plaka']); ?></p>
                                        <p><strong>Marka/Model:</strong> <?php echo htmlspecialchars($assignment['marka'] . ' ' . $assignment['model']); ?></p>
                                        <p><strong>Kapasite:</strong> <?php echo $assignment['kapasite']; ?> kişi</p>
                                    </div>
                                    <div class="col-sm-6">
                                        <p><strong>Durum:</strong> 
                                            <span class="badge badge-<?php echo $assignment['vehicle_durum'] == 'aktif' ? 'success' : 'warning'; ?>">
                                                <?php echo ucfirst($assignment['vehicle_durum']); ?>
                                            </span>
                                        </p>

                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <!-- Şoför Bilgileri -->
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-user-tie"></i> Şoför Bilgileri
                                </h3>
                            </div>
                            <div class="card-body">
                                <?php if ($assignment['sofor_id']): ?>
                                    <div class="text-center mb-3">
                                        <img src="dist/img/user2-160x160.jpg" class="img-circle elevation-2" alt="Şoför" style="width: 80px; height: 80px;">
                                    </div>
                                    <p><strong>Ad Soyad:</strong> <?php echo htmlspecialchars($assignment['sofor_adi']); ?></p>
                                    <p><strong>Telefon:</strong> <?php echo htmlspecialchars($assignment['sofor_telefon'] ?? 'Belirtilmemiş'); ?></p>
                                    <div class="mt-3">
                                        <a href="tel:<?php echo $assignment['sofor_telefon']; ?>" class="btn btn-success btn-sm">
                                            <i class="fas fa-phone"></i> Ara
                                        </a>
                                        <a href="https://wa.me/<?php echo str_replace([' ', '(', ')', '-'], '', $assignment['sofor_telefon']); ?>" 
                                           class="btn btn-success btn-sm" target="_blank">
                                            <i class="fab fa-whatsapp"></i> WhatsApp
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted">Bu araca henüz şoför atanmamış.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <!-- Güzergah Bilgileri -->
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-route"></i> Güzergah Bilgileri
                                </h3>
                            </div>
                            <div class="card-body">
                                <p><strong>Güzergah:</strong> <?php echo htmlspecialchars($assignment['route_adi']); ?></p>
                                <p><strong>Başlangıç:</strong> <?php echo htmlspecialchars($assignment['baslangic'] ?? 'Belirtilmemiş'); ?></p>
                                <p><strong>Bitiş:</strong> <?php echo htmlspecialchars($assignment['bitis'] ?? 'Belirtilmemiş'); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <!-- Durak Bilgileri -->
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-map-marker-alt"></i> Durak Bilgileri
                                </h3>
                            </div>
                            <div class="card-body">
                                <p><strong>Durak:</strong> <?php echo htmlspecialchars($assignment['durak_adi']); ?></p>
                                <p><strong>Sıra:</strong> <?php echo $assignment['sira']; ?></p>
                                <?php if ($assignment['lat'] && $assignment['lng']): ?>
                                    <p><strong>Koordinatlar:</strong> <?php echo $assignment['lat']; ?>, <?php echo $assignment['lng']; ?></p>
                                    <a href="https://maps.google.com/?q=<?php echo $assignment['lat']; ?>,<?php echo $assignment['lng']; ?>" 
                                       class="btn btn-info btn-sm" target="_blank">
                                        <i class="fas fa-map"></i> Haritada Göster
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Harita Görünümü -->
                <?php if ($assignment['lat'] && $assignment['lng']): ?>
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-map"></i> Durak Konumu
                                </h3>
                            </div>
                            <div class="card-body">
                                <div id="map" style="height: 400px; width: 100%;"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

            <?php else: ?>
                <!-- Atama Bulunamadı -->
                <div class="alert alert-info">
                    <h5><i class="icon fas fa-info"></i> Bilgi</h5>
                    Henüz size atanmış bir araç veya güzergah bulunmuyor. Lütfen yönetici ile iletişime geçin.
                </div>
            <?php endif; ?>

            <!-- Seyahat Geçmişi -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-history"></i> Geçmiş Atamalar
                            </h3>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Güzergah</th>
                                            <th>Araç</th>
                                            <th>Durak</th>
                                            <th>Durum</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($history)): ?>
                                        <tr>
                                            <td colspan="4" class="text-center text-muted">
                                                Henüz seyahat geçmişi bulunmuyor.
                                            </td>
                                        </tr>
                                        <?php else: ?>
                                            <?php foreach ($history as $trip): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($trip['route_adi'] ?? '-'); ?></td>
                                                <td><?php echo htmlspecialchars($trip['plaka'] ?? '-'); ?></td>
                                                <td><?php echo htmlspecialchars($trip['durak_adi'] ?? '-'); ?></td>
                                                <td>
                                                    <?php
                                                    $status_class = '';
                                                    $status_text = '';
                                                    switch($trip['durum']) {
                                                        case 'aktif':
                                                            $status_class = 'success';
                                                            $status_text = 'Aktif';
                                                            break;
                                                        case 'pasif':
                                                            $status_class = 'secondary';
                                                            $status_text = 'Pasif';
                                                            break;
                                                    }
                                                    ?>
                                                    <span class="badge badge-<?php echo $status_class; ?>">
                                                        <?php echo $status_text; ?>
                                                    </span>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<?php if ($assignment && $assignment['lat'] && $assignment['lng']): ?>
<!-- Google Maps API -->
<script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyDC76krSYzm6nRj3336EldWyWIJB4XHZ0w&callback=initMap" async defer></script>
<script>
function initMap() {
    const position = { 
        lat: parseFloat(<?php echo $assignment['lat']; ?>), 
        lng: parseFloat(<?php echo $assignment['lng']; ?>) 
    };
    
    const map = new google.maps.Map(document.getElementById('map'), {
        zoom: 15,
        center: position,
    });
    
    const marker = new google.maps.Marker({
        position: position,
        map: map,
        title: '<?php echo addslashes($assignment['durak_adi']); ?>',
        label: '<?php echo addslashes($assignment['durak_adi']); ?>'
    });
    
    const infowindow = new google.maps.InfoWindow({
        content: `<strong><?php echo addslashes($assignment['durak_adi']); ?></strong><br>Durak Sırası: <?php echo $assignment['sira']; ?>`
    });
    
    marker.addListener('click', () => {
        infowindow.open(map, marker);
    });
}
</script>
<?php endif; ?>

<?php include 'templates/footer1.php'; ?>
