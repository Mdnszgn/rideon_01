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

// Filtreleme parametreleri
$action_type = $_GET['action_type'] ?? '';
$table_name = $_GET['table_name'] ?? '';
$user_id = $_GET['user_id'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$limit = $_GET['limit'] ?? 100;

// Filtrelenmiş logları al
$logs = [];
try {
    $where_conditions = [];
    $params = [];
    
    if ($action_type) {
        $where_conditions[] = "sl.action_type = :action_type";
        $params[':action_type'] = $action_type;
    }
    
    if ($table_name) {
        $where_conditions[] = "sl.table_name = :table_name";
        $params[':table_name'] = $table_name;
    }
    
    if ($user_id) {
        $where_conditions[] = "sl.user_id = :user_id";
        $params[':user_id'] = $user_id;
    }
    
    if ($date_from) {
        $where_conditions[] = "DATE(sl.created_at) >= :date_from";
        $params[':date_from'] = $date_from;
    }
    
    if ($date_to) {
        $where_conditions[] = "DATE(sl.created_at) <= :date_to";
        $params[':date_to'] = $date_to;
    }
    
    $where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";
    
    $query = "SELECT sl.*, u.ad_soyad, u.email 
              FROM system_logs sl 
              LEFT JOIN users u ON sl.user_id = u.id 
              $where_clause
              ORDER BY sl.created_at DESC 
              LIMIT :limit";
    
    $stmt = $db->prepare($query);
    
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
    
    $stmt->execute();
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $error = "Log getirme hatası: " . $e->getMessage();
}

// Filtre seçenekleri için verileri al
$action_types = ['login', 'logout', 'create', 'update', 'delete', 'assign', 'unassign'];
$table_names = ['users', 'vehicles', 'routes', 'stops', 'passengers'];

// Kullanıcıları al (filtre için)
$users_query = "SELECT id, ad_soyad, email FROM users ORDER BY ad_soyad";
$users_stmt = $db->prepare($users_query);
$users_stmt->execute();
$users = $users_stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Sistem Logları";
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
                    <h1 class="m-0">Sistem Logları</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="index.php">Ana Sayfa</a></li>
                        <li class="breadcrumb-item active">Sistem Logları</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">
            <?php if (isset($error)): ?>
                <div class="alert alert-danger alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <!-- Filtreler -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-filter"></i> Filtreler
                    </h3>
                </div>
                <div class="card-body">
                    <form method="get" class="row">
                        <div class="col-md-2">
                            <div class="form-group">
                                <label for="action_type">İşlem Türü</label>
                                <select class="form-control" id="action_type" name="action_type">
                                    <option value="">Tümü</option>
                                    <?php foreach ($action_types as $type): ?>
                                        <option value="<?php echo $type; ?>" <?php echo $action_type === $type ? 'selected' : ''; ?>>
                                            <?php echo ucfirst($type); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label for="table_name">Tablo</label>
                                <select class="form-control" id="table_name" name="table_name">
                                    <option value="">Tümü</option>
                                    <?php foreach ($table_names as $table): ?>
                                        <option value="<?php echo $table; ?>" <?php echo $table_name === $table ? 'selected' : ''; ?>>
                                            <?php echo ucfirst($table); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label for="user_id">Kullanıcı</label>
                                <select class="form-control" id="user_id" name="user_id">
                                    <option value="">Tümü</option>
                                    <?php foreach ($users as $user): ?>
                                        <option value="<?php echo $user['id']; ?>" <?php echo $user_id == $user['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($user['ad_soyad']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label for="date_from">Başlangıç Tarihi</label>
                                <input type="date" class="form-control" id="date_from" name="date_from" value="<?php echo $date_from; ?>">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label for="date_to">Bitiş Tarihi</label>
                                <input type="date" class="form-control" id="date_to" name="date_to" value="<?php echo $date_to; ?>">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label for="limit">Kayıt Sayısı</label>
                                <select class="form-control" id="limit" name="limit">
                                    <option value="50" <?php echo $limit == 50 ? 'selected' : ''; ?>>50</option>
                                    <option value="100" <?php echo $limit == 100 ? 'selected' : ''; ?>>100</option>
                                    <option value="200" <?php echo $limit == 200 ? 'selected' : ''; ?>>200</option>
                                    <option value="500" <?php echo $limit == 500 ? 'selected' : ''; ?>>500</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search"></i> Filtrele
                            </button>
                            <a href="system_logs.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Filtreleri Temizle
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Log Listesi -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-clipboard-list"></i> Sistem Logları
                        <span class="badge badge-info ml-2"><?php echo count($logs); ?> Kayıt</span>
                    </h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-sm btn-success" onclick="exportLogs()">
                            <i class="fas fa-download"></i> Dışa Aktar
                        </button>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table id="logsTable" class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Tarih</th>
                                    <th>Kullanıcı</th>
                                    <th>Rol</th>
                                    <th>İşlem</th>
                                    <th>Tablo</th>
                                    <th>Kayıt ID</th>
                                    <th>Açıklama</th>
                                    <th>IP Adresi</th>
                                    <th>Detaylar</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($logs)): ?>
                                    <?php foreach ($logs as $log): ?>
                                    <tr>
                                        <td><?php echo $log['id']; ?></td>
                                        <td><?php echo date('d.m.Y H:i:s', strtotime($log['created_at'])); ?></td>
                                        <td>
                                            <?php if ($log['ad_soyad']): ?>
                                                <span class="badge badge-info"><?php echo htmlspecialchars($log['ad_soyad']); ?></span>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($log['email'] ?? ''); ?></small>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($log['user_role']): ?>
                                                <span class="badge badge-secondary"><?php echo ucfirst($log['user_role']); ?></span>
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
                                        <td>
                                            <?php if ($log['record_id']): ?>
                                                <span class="badge badge-light"><?php echo $log['record_id']; ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($log['description'] ?? '-'); ?></td>
                                        <td>
                                            <small class="text-muted"><?php echo htmlspecialchars($log['ip_address'] ?? '-'); ?></small>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-info" onclick="showLogDetails(<?php echo htmlspecialchars(json_encode($log)); ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="10" class="text-center text-muted">
                                            Filtrelere uygun log bulunamadı.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Log Detay Modal -->
<div class="modal fade" id="logDetailModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Log Detayları</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="logDetailContent"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Kapat</button>
            </div>
        </div>
    </div>
</div>

<?php include 'templates/footer1.php'; ?>

<script>
// DataTable'ı başlat
$(function () {
    $("#logsTable").DataTable({
        "responsive": true, 
        "lengthChange": true, 
        "autoWidth": false,
        "pageLength": 25,
        "order": [[1, "desc"]], // Tarihe göre sırala
        "buttons": ["copy", "csv", "excel", "pdf", "print", "colvis"]
    }).buttons().container().appendTo('#logsTable_wrapper .col-md-6:eq(0)');
});

// Log detaylarını göster
function showLogDetails(log) {
    let content = `
        <div class="row">
            <div class="col-md-6">
                <h6>Genel Bilgiler</h6>
                <table class="table table-sm">
                    <tr><td><strong>Log ID:</strong></td><td>${log.id}</td></tr>
                    <tr><td><strong>Tarih:</strong></td><td>${new Date(log.created_at).toLocaleString('tr-TR')}</td></tr>
                    <tr><td><strong>İşlem:</strong></td><td>${log.action_type}</td></tr>
                    <tr><td><strong>Tablo:</strong></td><td>${log.table_name || '-'}</td></tr>
                    <tr><td><strong>Kayıt ID:</strong></td><td>${log.record_id || '-'}</td></tr>
                </table>
            </div>
            <div class="col-md-6">
                <h6>Kullanıcı Bilgileri</h6>
                <table class="table table-sm">
                    <tr><td><strong>Kullanıcı:</strong></td><td>${log.ad_soyad || '-'}</td></tr>
                    <tr><td><strong>Email:</strong></td><td>${log.email || '-'}</td></tr>
                    <tr><td><strong>Rol:</strong></td><td>${log.user_role || '-'}</td></tr>
                    <tr><td><strong>IP Adresi:</strong></td><td>${log.ip_address || '-'}</td></tr>
                </table>
            </div>
        </div>
        <div class="row mt-3">
            <div class="col-12">
                <h6>Açıklama</h6>
                <p class="text-muted">${log.description || '-'}</p>
            </div>
        </div>`;
    
    if (log.old_values || log.new_values) {
        content += `
        <div class="row mt-3">
            <div class="col-md-6">
                <h6>Eski Değerler</h6>
                <pre class="bg-light p-2">${log.old_values ? JSON.stringify(JSON.parse(log.old_values), null, 2) : '-'}</pre>
            </div>
            <div class="col-md-6">
                <h6>Yeni Değerler</h6>
                <pre class="bg-light p-2">${log.new_values ? JSON.stringify(JSON.parse(log.new_values), null, 2) : '-'}</pre>
            </div>
        </div>`;
    }
    
    if (log.user_agent) {
        content += `
        <div class="row mt-3">
            <div class="col-12">
                <h6>User Agent</h6>
                <small class="text-muted">${log.user_agent}</small>
            </div>
        </div>`;
    }
    
    document.getElementById('logDetailContent').innerHTML = content;
    $('#logDetailModal').modal('show');
}

// Logları dışa aktar
function exportLogs() {
    const currentUrl = new URL(window.location.href);
    currentUrl.searchParams.set('export', 'csv');
    window.location.href = currentUrl.toString();
}
</script>
