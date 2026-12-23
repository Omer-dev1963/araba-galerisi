-- Araba Galerisi (9, 11 ve 12. Hafta) — MySQL / MariaDB Şema ve Örnek İlanlar
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS uyeler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ad_soyad VARCHAR(120) NOT NULL,
    eposta VARCHAR(160) NOT NULL UNIQUE,
    sifre_hash VARCHAR(255) NOT NULL,
    olusturma_tarihi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS arabalar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    marka VARCHAR(80) NOT NULL,
    model VARCHAR(100) NOT NULL,
    yil SMALLINT NOT NULL,
    yakit ENUM('Benzin', 'Dizel', 'Hibrit', 'Elektrik', 'LPG') NOT NULL DEFAULT 'Benzin',
    kilometre INT UNSIGNED NOT NULL DEFAULT 0,
    fiyat INT UNSIGNED NOT NULL,
    resim_yolu VARCHAR(255) NOT NULL DEFAULT 'uploads/demo-araba.svg',
    aciklama TEXT NULL,
    uye_id INT NOT NULL,
    eklenme_tarihi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_araba_yakit (yakit),
    INDEX idx_araba_fiyat (fiyat),
    CONSTRAINT fk_araba_uye FOREIGN KEY (uye_id) REFERENCES uyeler(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Demo üye: galeri@ornek.com / Kent2026!
INSERT IGNORE INTO uyeler (id, ad_soyad, eposta, sifre_hash) VALUES
(1, 'Ömer Karatay (Galeri Yöneticisi)', 'galeri@ornek.com', '$2y$10$tVr2oPzRhGjle/1GWQ.YjONT.y4PNuEU5KelrrL1xIPAhRwom0dpC');

INSERT IGNORE INTO arabalar (id, marka, model, yil, yakit, kilometre, fiyat, resim_yolu, aciklama, uye_id) VALUES
(1, 'Toyota', 'Corolla 1.8 Hybrid Dream', 2023, 'Hibrit', 28500, 1485000, 'uploads/demo-araba.svg', 'İlk sahibinden, yetkili servis bakımlı, hatasız hibrit sedan.', 1),
(2, 'Renault', 'Clio 1.0 TCe Touch', 2022, 'Benzin', 41000, 965000, 'uploads/demo-araba.svg', 'Şehir içi ekonomik kullanım, düşük yakıt tüketimli hatchback.', 1),
(3, 'Volkswagen', 'Passat 1.6 TDI Elegance', 2020, 'Dizel', 98000, 1690000, 'uploads/demo-araba.svg', 'Uzun yol konforu, panoramik cam tavanlı, tüm bakımları yeni.', 1),
(4, 'Togg', 'T10X V2 Uzun Menzil', 2024, 'Elektrik', 12000, 1890000, 'uploads/demo-araba.svg', 'Yerli elektrikli SUV, hızlı şarj destekli, garantisi devam ediyor.', 1),
(5, 'Fiat', 'Egea 1.4 Fire Urban', 2021, 'LPG', 64000, 815000, 'uploads/demo-araba.svg', 'Fabrika çıkışı LPG sistemli, geniş bagajlı aile aracı.', 1),
(6, 'Honda', 'Civic 1.5 VTEC Executive', 2022, 'Benzin', 36000, 1520000, 'uploads/demo-araba.svg', 'Otomatik vites, geri görüş kamerası ve şerit takip sistemi.', 1),
(7, 'Hyundai', 'Tucson 1.6 CRDi Prime', 2023, 'Dizel', 31000, 1980000, 'uploads/demo-araba.svg', 'Geniş SUV, 4x2 otomatik, boyasız ve tramersiz.', 1),
(8, 'Tesla', 'Model Y SR', 2024, 'Elektrik', 18500, 2150000, 'uploads/demo-araba.svg', 'Isı pompalı, otopilot destekli, sıfıra yakın kondisyon.', 1);
