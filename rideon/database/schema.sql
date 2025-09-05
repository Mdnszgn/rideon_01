-- RideOn Araç Servisleri Veritabanı Şeması

-- Kullanıcılar (admin, şoför, yolcu)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ad_soyad VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    sifre VARCHAR(255) NOT NULL,
    rol ENUM('admin','sofor','yolcu') NOT NULL,
    durum ENUM('aktif','pasif') DEFAULT 'pasif',
    telefon VARCHAR(20),
    adres TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Araçlar
CREATE TABLE vehicles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    plaka VARCHAR(20) NOT NULL UNIQUE,
    marka VARCHAR(50),
    model VARCHAR(50),
    kapasite INT NOT NULL,
    sofor_id INT,
    durum ENUM('aktif','pasif','bakim') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (sofor_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Güzergahlar
CREATE TABLE routes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ad VARCHAR(100) NOT NULL,
    baslangic VARCHAR(100),
    bitis VARCHAR(100),
    aciklama TEXT,
    vehicle_id INT,
    durum ENUM('aktif','pasif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE SET NULL
);

-- Duraklar
CREATE TABLE stops (
    id INT AUTO_INCREMENT PRIMARY KEY,
    route_id INT,
    durak_adi VARCHAR(100) NOT NULL,
    lat DECIMAL(10,8),
    lng DECIMAL(11,8),
    sira INT,
    gecis_saat TINYINT NULL,
    gecis_dakika TINYINT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (route_id) REFERENCES routes(id) ON DELETE CASCADE
);

-- Yolcu - Araç - Durak ilişkisi
CREATE TABLE passengers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    vehicle_id INT,
    route_id INT,
    stop_id INT,
      durum ENUM('aktif','pasif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE SET NULL,
    FOREIGN KEY (route_id) REFERENCES routes(id) ON DELETE SET NULL,
    FOREIGN KEY (stop_id) REFERENCES stops(id) ON DELETE SET NULL
);

-- Sistem Logları
CREATE TABLE system_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    user_role VARCHAR(20),
    action_type ENUM('login', 'logout', 'create', 'update', 'delete', 'assign', 'unassign') NOT NULL,
    table_name VARCHAR(50),
    record_id INT,
    old_values TEXT,
    new_values TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Loglama için index'ler
CREATE INDEX idx_system_logs_user_id ON system_logs(user_id);
CREATE INDEX idx_system_logs_action_type ON system_logs(action_type);
CREATE INDEX idx_system_logs_created_at ON system_logs(created_at);
CREATE INDEX idx_system_logs_table_name ON system_logs(table_name);

-- Log temizleme için event (her ayın 1'inde çalışır)
-- Bu event MySQL'de otomatik olarak çalışacak
DELIMITER $$
CREATE EVENT IF NOT EXISTS cleanup_old_logs
ON SCHEDULE EVERY 1 MONTH
STARTS CURRENT_TIMESTAMP
DO
BEGIN
    -- 2 ay öncesinden eski logları sil
    DELETE FROM system_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 2 MONTH);
END$$
DELIMITER ;

-- Örnek admin kullanıcısı oluştur (şifre: admin123)
INSERT INTO users (ad_soyad, email, sifre, rol, durum) VALUES 
('Admin Kullanıcı', 'admin@rideon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'aktif');

-- Örnek şoförler
INSERT INTO users (ad_soyad, email, sifre, rol, durum, telefon) VALUES 
('Ahmet Yılmaz', 'ahmet@rideon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'sofor', 'aktif', '0555 123 4567'),
('Mehmet Demir', 'mehmet@rideon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'sofor', 'aktif', '0555 234 5678');

-- Örnek araçlar
INSERT INTO vehicles (plaka, marka, model, kapasite, sofor_id) VALUES 
('34 ABC 123', 'Mercedes', 'Sprinter', 16, 2),
('34 DEF 456', 'Ford', 'Transit', 12, 3);

-- Örnek güzergahlar
INSERT INTO routes (ad, baslangic, bitis, aciklama, vehicle_id) VALUES 
('Kadıköy - Beşiktaş', 'Kadıköy', 'Beşiktaş', 'Kadıköy\'den Beşiktaş\'a giden servis', 1),
('Üsküdar - Şişli', 'Üsküdar', 'Şişli', 'Üsküdar\'dan Şişli\'ye giden servis', 2);

-- Örnek duraklar
INSERT INTO stops (route_id, durak_adi, lat, lng, sira) VALUES 
(1, 'Kadıköy İskele', 40.9909, 29.0303, 1),
(1, 'Fenerbahçe', 40.9877, 29.0355, 2),
(1, 'Beşiktaş İskele', 41.0422, 29.0083, 3),
(2, 'Üsküdar İskele', 41.0277, 29.0153, 1),
(2, 'Altunizade', 41.0167, 29.0617, 2),
(2, 'Şişli', 41.0602, 28.9877, 3);
