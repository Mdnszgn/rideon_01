# RideOn Araç Servisleri Yönetim Paneli

Bu proje, araç servisleri için geliştirilmiş kapsamlı bir yönetim panelidir. Admin LTE teması kullanılarak modern ve kullanıcı dostu bir arayüz oluşturulmuştur.

## Özellikler

### 🔐 Kullanıcı Yönetimi
- Admin, şoför ve yolcu rolleri
- Güvenli giriş sistemi
- Kullanıcı ekleme, düzenleme, silme

### 🚌 Araç Yönetimi
- Araç kayıt sistemi
- Şoför atama
- Araç durumu takibi (aktif, pasif, bakım)

### 🛣️ Güzergah Yönetimi
- Güzergah oluşturma ve düzenleme
- Durak ekleme ve sıralama
- Harita entegrasyonu

### 📊 Dashboard
- İstatistiksel veriler
- Son eklenen kayıtlar
- Genel sistem durumu

## Kurulum

### Gereksinimler
- PHP 7.4 veya üzeri
- MySQL 5.7 veya üzeri
- Apache/Nginx web sunucusu
- XAMPP/WAMP/MAMP (geliştirme için)

### Adımlar

1. **Veritabanı Kurulumu**
   ```sql
   -- database/schema.sql dosyasını MySQL'de çalıştırın
   ```

2. **Dosya Yapısı**
   ```
   rideon/
   ├── config/
   │   └── database.php
   ├── database/
   │   └── schema.sql
   ├── templates/
   │   ├── header1.php
   │   ├── sidebar1.php
   │   └── footer1.php
   ├── plugins/          # Admin LTE eklentileri
   ├── dist/            # Admin LTE ana dosyaları
   ├── index.php        # Ana dashboard
   ├── login.php        # Giriş sayfası
   ├── users.php        # Kullanıcı yönetimi
   ├── vehicles.php     # Araç yönetimi
   ├── routes.php       # Güzergah yönetimi
   ├── stops.php        # Durak yönetimi
   └── logout.php       # Çıkış
   ```

3. **Veritabanı Bağlantısı**
   - `config/database.php` dosyasında veritabanı bilgilerini güncelleyin

4. **Demo Giriş Bilgileri**
   - E-posta: `admin@rideon.com`
   - Şifre: `admin123`

## Kullanım

### Admin Paneli
1. `login.php` sayfasından giriş yapın
2. Dashboard'da genel istatistikleri görüntüleyin
3. Sol menüden istediğiniz modülü seçin

### Kullanıcı Yönetimi
- Yeni kullanıcı ekleyin (şoför/yolcu)
- Mevcut kullanıcıları düzenleyin
- Kullanıcıları silin

### Araç Yönetimi
- Yeni araç kaydı oluşturun
- Şoför atayın
- Araç durumunu güncelleyin

### Güzergah Yönetimi
- Yeni güzergah oluşturun
- Durakları ekleyin ve sıralayın
- Harita üzerinde görüntüleyin

## Güvenlik

- SQL Injection koruması (PDO prepared statements)
- XSS koruması (htmlspecialchars)
- Session güvenliği
- Şifre hashleme (password_hash)

## Teknolojiler

- **Backend**: PHP 7.4+
- **Veritabanı**: MySQL
- **Frontend**: HTML5, CSS3, JavaScript
- **UI Framework**: Admin LTE 3.x
- **Maps**: Google Maps API (opsiyonel)

## Lisans

Bu proje MIT lisansı altında lisanslanmıştır.

## Destek

Herhangi bir sorun veya öneri için lütfen iletişime geçin.

---

**Not**: Google Maps entegrasyonu için geçerli bir API anahtarı gereklidir. `stops.php` dosyasında `YOUR_API_KEY` yerine gerçek API anahtarınızı ekleyin.
