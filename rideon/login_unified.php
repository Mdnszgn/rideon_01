<?php
session_start();

// Zaten giriş yapmışsa uygun panele yönlendir
if (isset($_SESSION['kullanici_id'])) {
    if ($_SESSION['rol'] === 'admin') {
        header("Location: index.php");
    } elseif ($_SESSION['rol'] === 'sofor') {
        header("Location: driver_panel.php");
    } else {
        header("Location: personel_panel.php");
    }
    exit;
}

require_once 'config/database.php';
require_once 'config/logger.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email'] ?? '');
    $sifre = $_POST['sifre'] ?? '';
    $user_type = $_POST['user_type']; // admin, personel, sofor, register
    
    if ($user_type === 'register') {
        // Kayıt akışı
        $ad_soyad = trim($_POST['ad_soyad'] ?? '');
        $rol = $_POST['rol'] ?? 'yolcu';
        if (empty($ad_soyad) || empty($email) || empty($sifre)) {
            $error = 'Lütfen tüm alanları doldurun.';
        } elseif (!preg_match('/@aselsannet\.com$/i', $email)) {
            $error = 'Sadece aselsannet.com uzantılı e-posta kabul edilir.';
        } elseif (strlen($sifre) < 8) {
            $error = 'Şifre en az 8 karakter olmalıdır.';
        } elseif (!in_array($rol, ['yolcu','sofor'])) {
            $error = 'Geçersiz rol seçimi.';
        } else {
            $database = new Database();
            $db = $database->getConnection();
            // E-posta benzersiz mi
            $chk = $db->prepare('SELECT id FROM users WHERE email = :email');
            $chk->bindParam(':email', $email);
            $chk->execute();
            if ($chk->rowCount() > 0) {
                $error = 'Bu e-posta zaten kayıtlı.';
            } else {
                $hash = password_hash($sifre, PASSWORD_BCRYPT);
                $ins = $db->prepare('INSERT INTO users (ad_soyad, email, sifre, rol, durum) VALUES (:ad_soyad, :email, :sifre, :rol, \'pasif\')');
                $ins->bindParam(':ad_soyad', $ad_soyad);
                $ins->bindParam(':email', $email);
                $ins->bindParam(':sifre', $hash);
                $ins->bindParam(':rol', $rol);
                if ($ins->execute()) {
                    $success = 'Kayıt başarılı! Hesabınız yönetici onayına gönderildi.';
                } else {
                    $error = 'Kayıt sırasında bir hata oluştu.';
                }
            }
        }
    } else if (empty($email) || empty($sifre)) {
        $error = 'Lütfen tüm alanları doldurun.';
    } else {
        $database = new Database();
        $db = $database->getConnection();
        
        // Kullanıcı tipine göre sorgu
        if ($user_type === 'admin') {
            $query = "SELECT id, ad_soyad, email, sifre, rol FROM users WHERE email = :email AND rol = 'admin'";
        } elseif ($user_type === 'sofor') {
            $query = "SELECT id, ad_soyad, email, sifre, rol, durum FROM users WHERE email = :email AND rol = 'sofor'";
        } else {
            $query = "SELECT id, ad_soyad, email, sifre, rol, durum FROM users WHERE email = :email AND rol = 'yolcu'";
        }
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            // var_dump($user);
            // die();
            if (password_verify($sifre, $user['sifre'])) {
                if ($user['rol'] !== 'admin' && ($user['durum'] ?? 'pasif') !== 'aktif') {
                    $error = 'Hesabınız henüz onaylanmadı. Lütfen yönetici onayını bekleyin.';
                } else {
                // Giriş başarılı
                $_SESSION['kullanici_id'] = $user['id'];
                $_SESSION['ad_soyad'] = $user['ad_soyad'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['rol'] = $user['rol'];
                
                // Giriş logu kaydet
                $logger = new Logger($db);
                $logger->logLogin($user['id'], $user['email']);
                
                if ($user['rol'] === 'admin') {
                    header("Location: index.php");
                } elseif ($user['rol'] === 'sofor') {
                    header("Location: driver_panel.php");
                } else {
                    header("Location: personel_panel.php");
                }
                exit;
                }
            } else {
                $error = 'Şifre hatalı.';
            }
        } else {
            $error = 'Bu email adresi ile kayıtlı ' . ($user_type === 'admin' ? 'yönetici' : ($user_type === 'sofor' ? 'şoför' : 'personel')) . ' bulunamadı.';
        }
    }
}

$page_title = "Giriş Yap";
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>RideOn - Giriş</title>

    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    <!-- icheck bootstrap -->
    <link rel="stylesheet" href="plugins/icheck-bootstrap/icheck-bootstrap.min.css">
    <!-- Theme style -->
    <link rel="stylesheet" href="dist/css/adminlte.min.css">
</head>

<body class="hold-transition login-page">
    <div class="login-box">
        <div class="card">
            <div class="card-header text-center">
                <h1 class="h1">AselsanNet Servis Yönetim Paneli</h1>
                <!-- <p class="login-box-msg">Araç Servisleri Yönetim Sistemi</p>
                 -->
                <!-- Nav tabs -->
                <ul class="nav nav-tabs nav-tabs-line justify-content-center" id="loginTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="admin-tab" data-toggle="tab" data-target="#admin" type="button" role="tab">
                            <i class="fas fa-user-shield mr-2"></i>Yönetici Girişi
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="personel-tab" data-toggle="tab" data-target="#personel" type="button" role="tab">
                            <i class="fas fa-user mr-2"></i>Personel Girişi
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="sofor-tab" data-toggle="tab" data-target="#sofor" type="button" role="tab">
                            <i class="fas fa-id-badge mr-2"></i>Şoför Girişi
                        </button>
                    </li>

                </ul>
            </div>
            
            <div class="card-body">
                <!-- Tab content -->
                <div class="tab-content" id="loginTabsContent">
                    
                    <!-- Admin Tab -->
                    <div class="tab-pane fade show active" id="admin" role="tabpanel">
                        <form method="post">
                            <input type="hidden" name="user_type" value="admin">
                            
                            <div class="form-group">
                                <div class="input-group">
                                    <input type="email" class="form-control" name="email" 
                                           placeholder="Email Adresi" required>
                                    <div class="input-group-append">
                                        <div class="input-group-text">
                                            <span class="fas fa-envelope"></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <div class="input-group">
                                    <input type="password" class="form-control" name="sifre" 
                                           placeholder="Şifre" required>
                                    <div class="input-group-append">
                                        <div class="input-group-text">
                                            <span class="fas fa-lock"></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary btn-block">
                                    <i class="fas fa-sign-in-alt mr-2"></i>Yönetici Olarak Giriş Yap
                                </button>
                            </div>
                            

                        </form>
                    </div>
                    
                    <!-- Personel Tab -->
                    <div class="tab-pane fade" id="personel" role="tabpanel">
                        <form method="post">
                            <input type="hidden" name="user_type" value="personel">
                            
                            <div class="form-group">
                                <div class="input-group">
                                    <input type="email" class="form-control" name="email" 
                                           placeholder="Email Adresi" required>
                                    <div class="input-group-append">
                                        <div class="input-group-text">
                                            <span class="fas fa-envelope"></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <div class="input-group">
                                    <input type="password" class="form-control" name="sifre" 
                                           placeholder="Şifre" required>
                                    <div class="input-group-append">
                                        <div class="input-group-text">
                                            <span class="fas fa-lock"></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary btn-block">
                                    <i class="fas fa-sign-in-alt mr-2"></i>Personel Olarak Giriş Yap
                                </button>
                            </div>
                            
                            <div class="form-group">
                            <button class="btn btn-primary btn-block" id="register-tab" data-toggle="tab" data-target="#register" type="button" role="tab">
                                    <i class="fas fa-user-plus mr-2"></i>Kayıt Ol
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Şoför Tab -->
                    <div class="tab-pane fade" id="sofor" role="tabpanel">
                        <form method="post">
                            <input type="hidden" name="user_type" value="sofor">
                            <div class="form-group">
                                <div class="input-group">
                                    <input type="email" class="form-control" name="email" placeholder="Email Adresi" required>
                                    <div class="input-group-append"><div class="input-group-text"><span class="fas fa-envelope"></span></div></div>
                                </div>
                            </div>
                            <div class="form-group">
                                <div class="input-group">
                                    <input type="password" class="form-control" name="sifre" placeholder="Şifre" required>
                                    <div class="input-group-append"><div class="input-group-text"><span class="fas fa-lock"></span></div></div>
                                </div>
                            </div>
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-sign-in-alt mr-2"></i>Şoför Olarak Giriş Yap</button>
                            </div>

                        </form>
                    </div>

                    <!-- Kayıt Ol Tab -->
                    <div class="tab-pane fade" id="register" role="tabpanel">
                        <form method="post">
                            <input type="hidden" name="user_type" value="register">
                            <div class="form-group">
                                <input type="text" class="form-control" name="ad_soyad" placeholder="Ad Soyad" required>
                            </div>
                            <div class="form-group">
                                <input type="email" class="form-control" name="email" placeholder="Email (aselsannet.com )" required>
                                <small class="text-muted">Sadece aselsannet.com uzantılı e-posta kabul edilir.</small>
                            </div>
                            <div class="form-group">
                                <input type="password" class="form-control" name="sifre" placeholder="Şifre (min 8 karakter)" minlength="8" required>
                            </div>
                            <div class="form-group">
                                <select class="form-control" name="rol" required>
                                    <option value="yolcu">Personel</option>
                                    <option value="sofor">Şoför</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-success btn-block"><i class="fas fa-user-plus mr-2"></i>Kayıt Ol</button>
                            <small class="text-muted d-block mt-2">Kayıt sonrası hesabınız yönetici onayına gönderilir. Onaylanana kadar giriş yapamazsınız.</small>
                        </form>
                    </div>
                </div>
                
                <!-- Error/Success Messages -->
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger alert-dismissible mt-3">
                        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
                        <i class="fas fa-exclamation-triangle mr-2"></i><?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success alert-dismissible mt-3">
                        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
                        <i class="fas fa-check-circle mr-2"></i><?php echo htmlspecialchars($success); ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- jQuery -->
    <script src="plugins/jquery/jquery.min.js"></script>
    <!-- Bootstrap 4 -->
    <script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
    <!-- AdminLTE App -->
    <script src="dist/js/adminlte.min.js"></script>
    
    <script>
        // Tab değiştiğinde form alanlarını temizle
        $('button[data-toggle="tab"]').on('shown.bs.tab', function (e) {
            $('form').trigger('reset');
            $('.alert').remove();
        });
        
        // Tab değiştiğinde input focus
        $('#admin-tab').on('shown.bs.tab', function (e) {
            $('#admin input[name="email"]').focus();
        });
        
        $('#personel-tab').on('shown.bs.tab', function (e) {
            $('#personel input[name="email"]').focus();
        });

        $('#sofor-tab').on('shown.bs.tab', function (e) {
            $('#sofor input[name="email"]').focus();
        });

        $('#register-tab').on('shown.bs.tab', function (e) {
            $('#register input[name="ad_soyad"]').focus();
        });
    </script>
</body>
</html>
