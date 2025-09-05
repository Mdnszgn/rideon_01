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

// İstatistikleri al
$stats = [];

// Toplam kullanıcı sayısı
$query = "SELECT COUNT(*) as total FROM users WHERE rol != 'admin'";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['users'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Toplam araç sayısı
$query = "SELECT COUNT(*) as total FROM vehicles";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['vehicles'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Toplam güzergah sayısı
$query = "SELECT COUNT(*) as total FROM routes";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['routes'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Aktif yolcu sayısı
$query = "SELECT COUNT(*) as total FROM passengers WHERE durum = 'aktif'";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['passengers'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Son eklenen kullanıcılar
$query = "SELECT id, ad_soyad, email, rol, created_at FROM users WHERE rol != 'admin' ORDER BY created_at DESC LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute();
$recent_users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Son eklenen araçlar
$query = "SELECT v.id, v.plaka, v.marka, v.model, u.ad_soyad as sofor_adi FROM vehicles v 
          LEFT JOIN users u ON v.sofor_id = u.id 
          ORDER BY v.created_at DESC LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute();
$recent_vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Log istatistikleri
$log_stats = $logger->getLogStats();

// Son sistem logları
$recent_logs = $logger->getRecentLogs(10);

$page_title = "Kontrol Paneli";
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
                    <h1 class="m-0">Kontrol Paneli</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="#">Ana Sayfa</a></li>
                        <li class="breadcrumb-item active">Kontrol Paneli</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">
            <!-- Info boxes -->
            <div class="row">
                <?php
                // Yeni kayıt sayısı (pasif kullanıcılar)
                $pending_stmt = $db->prepare("SELECT COUNT(*) as c FROM users WHERE rol != 'admin' AND (durum IS NULL OR durum = 'pasif')");
                $pending_stmt->execute();
                $pending_count = $pending_stmt->fetch(PDO::FETCH_ASSOC)['c'] ?? 0;
                ?>
                <div class="col-12 col-sm-6 col-md-3">
                    <div class="info-box">
                        <span class="info-box-icon bg-primary elevation-1"><i class="fas fa-user-clock"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Onay Bekleyen</span>
                            <span class="info-box-number"><?php echo (int)$pending_count; ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-md-3">
                    <div class="info-box">
                        <span class="info-box-icon bg-info elevation-1"><i class="fas fa-users"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Toplam Kullanıcı</span>
                            <span class="info-box-number"><?php echo $stats['users']; ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-md-3">
                    <div class="info-box">
                        <span class="info-box-icon bg-success elevation-1"><i class="fas fa-bus"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Toplam Araç</span>
                            <span class="info-box-number"><?php echo $stats['vehicles']; ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-md-3">
                    <div class="info-box">
                        <span class="info-box-icon bg-warning elevation-1"><i class="fas fa-route"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Toplam Güzergah</span>
                            <span class="info-box-number"><?php echo $stats['routes']; ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-md-3">
                    <div class="info-box">
                        <span class="info-box-icon bg-danger elevation-1"><i class="fas fa-user-friends"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Aktif Yolcu</span>
                            <span class="info-box-number"><?php echo $stats['passengers']; ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Log İstatistikleri -->
            <div class="row">
                <div class="col-12 col-sm-6 col-md-3">
                    <div class="info-box">
                        <span class="info-box-icon bg-info elevation-1"><i class="fas fa-clipboard-list"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Toplam Log</span>
                            <span class="info-box-number"><?php echo $log_stats['total'] ?? 0; ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-md-3">
                    <div class="info-box">
                        <span class="info-box-icon bg-success elevation-1"><i class="fas fa-calendar-day"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Bugünkü Log</span>
                            <span class="info-box-number"><?php echo $log_stats['today'] ?? 0; ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-md-3">
                    <div class="info-box">
                        <span class="info-box-icon bg-warning elevation-1"><i class="fas fa-calendar-week"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Bu Haftaki Log</span>
                            <span class="info-box-number"><?php echo $log_stats['week'] ?? 0; ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-md-3">
                    <div class="info-box">
                        <span class="info-box-icon bg-danger elevation-1"><i class="fas fa-calendar-alt"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Bu Ayki Log</span>
                            <span class="info-box-number"><?php echo $log_stats['month'] ?? 0; ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Son Eklenen Kullanıcılar -->
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Son Eklenen Kullanıcılar</h3>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table m-0">
                                    <thead>
                                        <tr>
                                            <th>Ad Soyad</th>
                                            <th>E-posta</th>
                                            <th>Rol</th>
                                            <th>Tarih</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_users as $user): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($user['ad_soyad']); ?></td>
                                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                                            <td>
                                                <span class="badge badge-<?php echo $user['rol'] == 'sofor' ? 'success' : 'info'; ?>">
                                                    <?php echo ucfirst($user['rol']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('d.m.Y', strtotime($user['created_at'])); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Son Eklenen Araçlar -->
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Son Eklenen Araçlar</h3>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table m-0">
                                    <thead>
                                        <tr>
                                            <th>Plaka</th>
                                            <th>Marka/Model</th>
                                            <th>Şoför</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_vehicles as $vehicle): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($vehicle['plaka']); ?></td>
                                            <td><?php echo htmlspecialchars($vehicle['marka'] . ' ' . $vehicle['model']); ?></td>
                                            <td><?php echo htmlspecialchars($vehicle['sofor_adi'] ?? 'Atanmamış'); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Son Sistem Logları -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-clipboard-list"></i> Son Sistem Logları
                            </h3>
                            <div class="card-tools">
                                <a href="system_logs.php" class="btn btn-sm btn-info">
                                    <i class="fas fa-eye"></i> Tümünü Gör
                                </a>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table m-0">
                                    <thead>
                                        <tr>
                                            <th>Tarih</th>
                                            <th>Kullanıcı</th>
                                            <th>İşlem</th>
                                            <th>Tablo</th>
                                            <th>Açıklama</th>
                                            <th>IP Adresi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($recent_logs)): ?>
                                            <?php foreach ($recent_logs as $log): ?>
                                            <tr>
                                                <td><?php echo date('d.m.Y H:i:s', strtotime($log['created_at'])); ?></td>
                                                <td>
                                                    <?php if ($log['ad_soyad']): ?>
                                                        <span class="badge badge-info"><?php echo htmlspecialchars($log['ad_soyad']); ?></span>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php
                                                    $action_class = '';
                                                    $action_text = '';
                                                    switch($log['action_type']) {
                                                        case 'login':
                                                            $action_class = 'success';
                                                            $action_text = 'Giriş';
                                                            break;
                                                        case 'logout':
                                                            $action_class = 'warning';
                                                            $action_text = 'Çıkış';
                                                            break;
                                                        case 'create':
                                                            $action_class = 'info';
                                                            $action_text = 'Oluştur';
                                                            break;
                                                        case 'update':
                                                            $action_class = 'primary';
                                                            $action_text = 'Güncelle';
                                                            break;
                                                        case 'delete':
                                                            $action_class = 'danger';
                                                            $action_text = 'Sil';
                                                            break;
                                                        case 'assign':
                                                            $action_class = 'success';
                                                            $action_text = 'Ata';
                                                            break;
                                                        case 'unassign':
                                                            $action_class = 'warning';
                                                            $action_text = 'Kaldır';
                                                            break;
                                                        default:
                                                            $action_class = 'secondary';
                                                            $action_text = ucfirst($log['action_type']);
                                                    }
                                                    ?>
                                                    <span class="badge badge-<?php echo $action_class; ?>">
                                                        <?php echo $action_text; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($log['table_name']): ?>
                                                        <span class="badge badge-secondary"><?php echo ucfirst($log['table_name']); ?></span>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($log['description'] ?? '-'); ?></td>
                                                <td>
                                                    <small class="text-muted"><?php echo htmlspecialchars($log['ip_address'] ?? '-'); ?></small>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="6" class="text-center text-muted">
                                                    Henüz sistem logu bulunmuyor.
                                                </td>
                                            </tr>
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

<?php include 'templates/footer1.php'; ?>
