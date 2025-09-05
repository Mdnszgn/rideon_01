-- Geçiş saati/dakikası için örnek doldurma (eğer kolonlar varsa)
UPDATE stops SET gecis_saat = 8, gecis_dakika = 0 WHERE gecis_saat IS NULL AND sira = 1;
UPDATE stops SET gecis_saat = 8, gecis_dakika = 30 WHERE gecis_saat IS NULL AND sira = 2;
UPDATE stops SET gecis_saat = 9, gecis_dakika = 0 WHERE gecis_saat IS NULL AND sira = 3;

-- 20 Yeni Personel (Yolcu) Ekle
INSERT INTO users (ad_soyad, email, sifre, rol, telefon, adres) VALUES 
('Mehmet Özkan', 'mehmet.ozkan@rideon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'yolcu', '0532 111 2233', 'Şişli, İstanbul'),
('Elif Yıldız', 'elif.yildiz@rideon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'yolcu', '0533 222 3344', 'Bakırköy, İstanbul'),
('Ahmet Korkmaz', 'ahmet.korkmaz@rideon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'yolcu', '0534 333 4455', 'Maltepe, İstanbul'),
('Selin Arslan', 'selin.arslan@rideon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'yolcu', '0535 444 5566', 'Pendik, İstanbul'),
('Burak Çelik', 'burak.celik@rideon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'yolcu', '0536 555 6677', 'Kartal, İstanbul'),
('Deniz Öztürk', 'deniz.ozturk@rideon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'yolcu', '0537 666 7788', 'Ataşehir, İstanbul'),
('Gizem Şahin', 'gizem.sahin@rideon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'yolcu', '0538 777 8899', 'Sarıyer, İstanbul'),
('Emre Koç', 'emre.koc@rideon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'yolcu', '0539 888 9900', 'Beykoz, İstanbul'),
('Merve Aydın', 'merve.aydin@rideon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'yolcu', '0540 999 0011', 'Çekmeköy, İstanbul'),
('Can Demir', 'can.demir@rideon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'yolcu', '0541 000 1122', 'Sultanbeyli, İstanbul'),
('Aslı Kaya', 'asli.kaya@rideon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'yolcu', '0542 111 2233', 'Tuzla, İstanbul'),
('Ozan Yılmaz', 'ozan.yilmaz@rideon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'yolcu', '0543 222 3344', 'Gebze, Kocaeli'),
('İrem Özkan', 'irem.ozkan@rideon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'yolcu', '0544 333 4455', 'Darıca, Kocaeli'),
('Kaan Arslan', 'kaan.arslan@rideon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'yolcu', '0545 444 5566', 'Dilovası, Kocaeli'),
('Zara Çelik', 'zara.celik@rideon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'yolcu', '0546 555 6677', 'Körfez, Kocaeli'),
('Ege Öztürk', 'ege.ozturk@rideon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'yolcu', '0547 666 7788', 'İzmit, Kocaeli'),
('Defne Şahin', 'defne.sahin@rideon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'yolcu', '0548 777 8899', 'Gölcük, Kocaeli'),
('Arda Koç', 'arda.koc@rideon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'yolcu', '0549 888 9900', 'Değirmendere, Kocaeli'),
('Ada Aydın', 'ada.aydin@rideon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'yolcu', '0550 999 0011', 'Karamürsel, Kocaeli'),
('Mert Demir', 'mert.demir@rideon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'yolcu', '0551 000 1122', 'Kandıra, Kocaeli');

-- 10 Yeni Şoför Ekle
INSERT INTO users (ad_soyad, email, sifre, rol, telefon, adres) VALUES 
('Hasan Yıldırım', 'hasan.yildirim@rideon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'sofor', '0532 123 4567', 'Kadıköy, İstanbul'),
('Mustafa Özkan', 'mustafa.ozkan@rideon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'sofor', '0533 234 5678', 'Beşiktaş, İstanbul'),
('Ali Korkmaz', 'ali.korkmaz@rideon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'sofor', '0534 345 6789', 'Üsküdar, İstanbul'),
('Veli Arslan', 'veli.arslan@rideon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'sofor', '0535 456 7890', 'Şişli, İstanbul'),
('Mehmet Çelik', 'mehmet.celik@rideon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'sofor', '0536 567 8901', 'Bakırköy, İstanbul'),
('Ahmet Öztürk', 'ahmet.ozturk@rideon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'sofor', '0537 678 9012', 'Maltepe, İstanbul'),
('Hüseyin Şahin', 'huseyin.sahin@rideon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'sofor', '0538 789 0123', 'Pendik, İstanbul'),
('İbrahim Koç', 'ibrahim.koc@rideon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'sofor', '0539 890 1234', 'Kartal, İstanbul'),
('Osman Aydın', 'osman.aydin@rideon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'sofor', '0540 901 2345', 'Ataşehir, İstanbul'),
('Murat Demir', 'murat.demir@rideon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'sofor', '0541 012 3456', 'Sarıyer, İstanbul');

-- Örnek personel atamaları
INSERT INTO passengers (user_id, vehicle_id, route_id, stop_id, durum) VALUES 
(4, 1, 1, 1, 'aktif'),  -- Ayşe Kaya - Kadıköy-Beşiktaş güzergahı
(5, 2, 2, 4, 'aktif'),  -- Fatma Demir - Üsküdar-Şişli güzergahı
(6, 1, 1, 2, 'aktif');  -- Zeynep Yılmaz - Fenerbahçe durağı
