-- RideOn DB değişiklikleri
-- 1) stops tablosuna geçiş saati/dakika alanları ekleme
ALTER TABLE stops
  ADD COLUMN IF NOT EXISTS gecis_saat TINYINT NULL AFTER sira,
  ADD COLUMN IF NOT EXISTS gecis_dakika TINYINT NULL AFTER gecis_saat;

-- 2) users tablosuna durum alanı ekleme
ALTER TABLE users
  ADD COLUMN IF NOT EXISTS durum ENUM('aktif','pasif') DEFAULT 'pasif' AFTER rol;

-- 2) örnek veri güncelleme (opsiyonel)
-- UPDATE stops SET gecis_saat = 8, gecis_dakika = 15 WHERE id IN (SELECT id FROM stops LIMIT 1);
-- Routes tablosuna vehicle_id sütunu ekleme
USE rideondb;

-- Routes tablosuna vehicle_id sütunu ekle
ALTER TABLE routes ADD COLUMN vehicle_id INT AFTER aciklama;

-- Foreign key constraint ekle
ALTER TABLE routes ADD CONSTRAINT fk_routes_vehicle 
FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE SET NULL;

-- Mevcut güzergahlara araç ataması yap (örnek)
UPDATE routes SET vehicle_id = 1 WHERE id = 1;
UPDATE routes SET vehicle_id = 2 WHERE id = 2;
