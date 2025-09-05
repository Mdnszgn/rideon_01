  <!-- Main Sidebar Container -->
  <aside class="main-sidebar sidebar-dark-primary elevation-4">
    <!-- Brand Logo -->
    <?php 
    $rol = isset($_SESSION['rol']) ? $_SESSION['rol'] : '';
    $ad_soyad = isset($_SESSION['ad_soyad']) ? $_SESSION['ad_soyad'] : 'Kullanıcı';
    ?>
    <a href="<?php
     if($rol === 'yolcu')
     echo 'personel_panel.php';
     elseif($rol === 'admin')
     echo 'index.php';
     elseif($rol === 'sofor')
     echo 'driver_panel.php';
     else echo 'login_unified.php'; ?>"
    class="brand-link">
      <img src="dist/img/AdminLTELogo.png" alt="AdminLTE Logo" class="brand-image img-circle elevation-3" style="opacity: .8">
      <span class="brand-text font-weight-light"><?php 
              if($rol === 'yolcu') 
                echo 'Personel';
              elseif($rol === 'admin')
                echo 'Yönetici';
              elseif($rol === 'sofor')
                echo 'Şoför';
              else
                echo 'RideOn'; ?></span>
    </a>

    <!-- Sidebar -->
    <div class="sidebar">
      <!-- Sidebar user panel (optional) -->
      <div class="user-panel mt-3 pb-3 mb-3 d-flex">
        <div class="image">
          <img src="dist/img/user2-160x160.jpg" class="img-circle elevation-2" alt="User Image">
        </div>
        <div class="info">
          <a href="#" class="d-block"><?php echo htmlspecialchars($ad_soyad); ?></a>
          <small class="text-muted"><?php 
            if($rol === 'yolcu') 
              echo 'Personel';
            elseif($rol === 'admin')
              echo 'Yönetici';
            elseif($rol === 'sofor')
              echo 'Şoför';
            else
              echo 'Kullanıcı'; ?></small>
        </div>
      </div>

      <!-- SidebarSearch Form -->
      <div class="form-inline">
        <div class="input-group" data-widget="sidebar-search">
          <input class="form-control form-control-sidebar" type="search" placeholder="Ara" aria-label="Search">
          <div class="input-group-append">
            <button class="btn btn-sidebar">
              <i class="fas fa-search fa-fw"></i>
            </button>
          </div>
        </div><div class="sidebar-search-results"><div class="list-group"><a href="#" class="list-group-item"><div class="search-title"><strong class="text-light"></strong>N<strong class="text-light"></strong>o<strong class="text-light"></strong> <strong class="text-light"></strong>e<strong class="text-light"></strong>l<strong class="text-light"></strong>e<strong class="text-light"></strong>m<strong class="text-light"></strong>e<strong class="text-light"></strong>n<strong class="text-light"></strong>t<strong class="text-light"></strong> <strong class="text-light"></strong>f<strong class="text-light"></strong>o<strong class="text-light"></strong>u<strong class="text-light"></strong>n<strong class="text-light"></strong>d<strong class="text-light"></strong>!<strong class="text-light"></strong></div><div class="search-path"></div></a></div></div>
      </div>

      <!-- Sidebar Menu -->
      <nav class="mt-2">
        <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
          <?php if ($rol === 'admin'): ?>
            <li class="nav-item">
              <a href="index.php" class="nav-link">
                <i class="nav-icon fas fa-home"></i>
                <p>Kontrol Paneli</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="nearest_stop.php" class="nav-link">
                <i class="nav-icon fas fa-map-pin"></i>
                <p>En Yakın Durak</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="users.php" class="nav-link">
                <i class="nav-icon fas fa-users"></i>
                <p>Kullanıcılar</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="vehicles.php" class="nav-link">
                <i class="nav-icon fas fa-bus"></i>
                <p>Araçlar</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="routes.php" class="nav-link">
                <i class="nav-icon fas fa-route"></i>
                <p>Güzergahlar</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="passenger_assign.php" class="nav-link">
                <i class="nav-icon fas fa-user-plus"></i>
                <p>Personel Atama</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="system_logs.php" class="nav-link">
                <i class="nav-icon fas fa-clipboard-list"></i>
                <p>Sistem Logları</p>
              </a>
            </li>

          <?php elseif ($rol === 'yolcu'): ?>
            <li class="nav-item">
              <a href="personel_panel.php" class="nav-link">
                <i class="nav-icon fas fa-home"></i>
                <p>Personel Paneli</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="nearest_stop.php" class="nav-link">
                <i class="nav-icon fas fa-map-pin"></i>
                <p>En Yakın Durak</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="profile.php" class="nav-link">
                <i class="nav-icon fas fa-info-circle"></i>
                <p>Bilgilerim</p>
              </a>
            </li>

          <?php elseif ($rol === 'sofor'): ?>
            <li class="nav-item">
              <a href="driver_panel.php" class="nav-link">
                <i class="nav-icon fas fa-home"></i>
                <p>Şoför Paneli</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="profile.php" class="nav-link">
                <i class="nav-icon fas fa-info-circle"></i>
                <p>Bilgilerim</p>
              </a>
            </li>
          <?php endif; ?>
          
          <li class="nav-item">
            <a href="logout.php" class="nav-link">
              <i class="nav-icon fas fa-sign-out-alt"></i>
              <p>Çıkış Yap</p>
            </a>
          </li>
        </ul>
      </nav>
      <!-- /.sidebar-menu -->
    </div>
    <!-- /.sidebar -->
  </aside>