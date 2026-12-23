<?php
declare(strict_types=1);

date_default_timezone_set('Europe/Istanbul');

const YAKIT_TIPLERI = ['Benzin', 'Dizel', 'Hibrit', 'Elektrik', 'LPG'];

function e(?string $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function oturum_baslat(): void
{
    if (!headers_sent()) {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'path' => '/']);
        session_start();
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_token'];
}

function csrf_gecerli(?string $gelen): bool
{
    $beklenen = (string) ($_SESSION['csrf_token'] ?? '');
    return $beklenen !== '' && $gelen !== null && hash_equals($beklenen, $gelen);
}

function ayarları_yukle(): array
{
    $yol = dirname(__DIR__) . '/ayarlar.php';
    if (!is_file($yol)) {
        http_response_code(503);
        exit('<h1>Kurulum Gerekli</h1><p>ayarlar.ornek.php dosyasını ayarlar.php olarak kopyalayıp MySQL bilgilerinizi girin.</p>');
    }
    return require $yol;
}

function pdo_baglan(array $ayarlar): PDO
{
    $opts = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    if (($ayarlar['driver'] ?? 'mysql') === 'sqlite') {
        $pdo = new PDO('sqlite:' . ($ayarlar['sqlite_path'] ?? ':memory:'), null, null, $opts);
        $pdo->exec('PRAGMA foreign_keys = ON;');
        return $pdo;
    }
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $ayarlar['host'] ?? 'localhost',
        $ayarlar['port'] ?? '3306',
        $ayarlar['dbname'] ?? 'araba_galerisi',
        $ayarlar['charset'] ?? 'utf8mb4'
    );
    return new PDO($dsn, (string) ($ayarlar['username'] ?? ''), (string) ($ayarlar['password'] ?? ''), $opts);
}

function sqlite_hazirla(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS uyeler (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            ad_soyad TEXT NOT NULL,
            eposta TEXT NOT NULL UNIQUE,
            sifre_hash TEXT NOT NULL,
            olusturma_tarihi TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS arabalar (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            marka TEXT NOT NULL,
            model TEXT NOT NULL,
            yil INTEGER NOT NULL,
            yakit TEXT NOT NULL DEFAULT 'Benzin',
            kilometre INTEGER NOT NULL DEFAULT 0,
            fiyat INTEGER NOT NULL,
            resim_yolu TEXT NOT NULL DEFAULT 'uploads/demo-araba.svg',
            aciklama TEXT NULL,
            uye_id INTEGER NOT NULL,
            eklenme_tarihi TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (uye_id) REFERENCES uyeler(id) ON DELETE CASCADE
        );
    ");
    if ((int) $pdo->query('SELECT COUNT(*) FROM arabalar')->fetchColumn() > 0) {
        return;
    }
    $pdo->exec("
        INSERT INTO uyeler (id, ad_soyad, eposta, sifre_hash) VALUES
        (1, 'Ömer Karatay (Galeri Yöneticisi)', 'galeri@ornek.com', '\$2y\$10\$tVr2oPzRhGjle/1GWQ.YjONT.y4PNuEU5KelrrL1xIPAhRwom0dpC');
        INSERT INTO arabalar (marka, model, yil, yakit, kilometre, fiyat, resim_yolu, aciklama, uye_id) VALUES
        ('Toyota', 'Corolla 1.8 Hybrid Dream', 2023, 'Hibrit', 28500, 1485000, 'uploads/demo-araba.svg', 'Yetkili servis bakımlı hibrit sedan.', 1),
        ('Renault', 'Clio 1.0 TCe Touch', 2022, 'Benzin', 41000, 965000, 'uploads/demo-araba.svg', 'Şehir içi ekonomik hatchback.', 1),
        ('Volkswagen', 'Passat 1.6 TDI Elegance', 2020, 'Dizel', 98000, 1690000, 'uploads/demo-araba.svg', 'Panoramik cam tavanlı dizel sedan.', 1),
        ('Togg', 'T10X V2 Uzun Menzil', 2024, 'Elektrik', 12000, 1890000, 'uploads/demo-araba.svg', 'Yerli elektrikli SUV, hızlı şarj.', 1),
        ('Fiat', 'Egea 1.4 Fire Urban', 2021, 'LPG', 64000, 815000, 'uploads/demo-araba.svg', 'Ekonomik LPG aile aracı.', 1),
        ('Honda', 'Civic 1.5 VTEC Executive', 2022, 'Benzin', 36000, 1520000, 'uploads/demo-araba.svg', 'Otomatik vites, geri görüş kameralı.', 1),
        ('Hyundai', 'Tucson 1.6 CRDi Prime', 2023, 'Dizel', 31000, 1980000, 'uploads/demo-araba.svg', 'Geniş SUV, boyasız ve tramersiz.', 1),
        ('Tesla', 'Model Y SR', 2024, 'Elektrik', 18500, 2150000, 'uploads/demo-araba.svg', 'Isı pompalı, otopilot destekli.', 1);
    ");
}

/**
 * 12. Hafta gereksinimi: yakıt filtresi, fiyata göre sıralama ve sayfa başı 6 araba sayfalama.
 */
function arabalari_getir(PDO $pdo, array $filtre = [], int $sayfa = 1, int $sayfaBasi = 6): array
{
    $q = trim((string) ($filtre['q'] ?? ''));
    $yakit = trim((string) ($filtre['yakit'] ?? ''));
    $sirala = (string) ($filtre['sirala'] ?? 'yeni');

    $where = [];
    $params = [];
    if ($q !== '') {
        $where[] = '(a.marka LIKE :q1 OR a.model LIKE :q2)';
        $params[':q1'] = '%' . $q . '%';
        $params[':q2'] = '%' . $q . '%';
    }
    if ($yakit !== '' && in_array($yakit, YAKIT_TIPLERI, true)) {
        $where[] = 'a.yakit = :yakit';
        $params[':yakit'] = $yakit;
    }

    $whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';
    $orderMap = [
        'yeni' => 'a.id DESC',
        'fiyat_asc' => 'a.fiyat ASC, a.id DESC',
        'fiyat_desc' => 'a.fiyat DESC, a.id DESC',
        'yil_desc' => 'a.yil DESC, a.fiyat ASC',
    ];
    $orderSql = $orderMap[$sirala] ?? $orderMap['yeni'];

    $cnt = $pdo->prepare("SELECT COUNT(*) FROM arabalar a {$whereSql}");
    $cnt->execute($params);
    $toplam = (int) $cnt->fetchColumn();

    $sayfaBasi = max(1, min(24, $sayfaBasi));
    $toplamSayfa = max(1, (int) ceil($toplam / $sayfaBasi));
    $sayfa = max(1, min($sayfa, $toplamSayfa));
    $offset = ($sayfa - 1) * $sayfaBasi;

    $stmt = $pdo->prepare(
        "SELECT a.*, u.ad_soyad AS satici_adi
         FROM arabalar a
         INNER JOIN uyeler u ON u.id = a.uye_id
         {$whereSql}
         ORDER BY {$orderSql}
         LIMIT :limit OFFSET :offset"
    );
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->bindValue(':limit', $sayfaBasi, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    return [
        'arabalar' => $stmt->fetchAll(),
        'toplam' => $toplam,
        'sayfa' => $sayfa,
        'toplam_sayfa' => $toplamSayfa,
    ];
}

/**
 * 11. Hafta gereksinimi: güvenli gerçek resim yükleme (MIME + boyut + rastgele dosya adı).
 */
function resim_yukle(array $dosya, string $hedefKlasor): array
{
    if (($dosya['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['basarili' => true, 'yol' => 'uploads/demo-araba.svg'];
    }
    if (($dosya['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['basarili' => false, 'mesaj' => 'Resim yükleme sırasında hata oluştu.'];
    }
    if (($dosya['size'] ?? 0) > 2 * 1024 * 1024) {
        return ['basarili' => false, 'mesaj' => 'Resim boyutu en fazla 2 MB olabilir.'];
    }

    $tmp = (string) ($dosya['tmp_name'] ?? '');
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp);
    $izinli = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($izinli[$mime])) {
        return ['basarili' => false, 'mesaj' => 'Yalnızca JPG, PNG veya WebP resimleri yüklenebilir.'];
    }

    if (!is_dir($hedefKlasor)) {
        mkdir($hedefKlasor, 0755, true);
    }
    $dosyaAdi = 'araba_' . bin2hex(random_bytes(8)) . '.' . $izinli[$mime];
    $hedef = rtrim($hedefKlasor, '/\\') . DIRECTORY_SEPARATOR . $dosyaAdi;

    if (!move_uploaded_file($tmp, $hedef)) {
        return ['basarili' => false, 'mesaj' => 'Yüklenen resim sunucuya kaydedilemedi.'];
    }
    return ['basarili' => true, 'yol' => 'uploads/' . $dosyaAdi];
}

function araba_ekle(PDO $pdo, array $veri, string $resimYolu, int $uyeId): array
{
    $marka = trim((string) ($veri['marka'] ?? ''));
    $model = trim((string) ($veri['model'] ?? ''));
    $yil = (int) ($veri['yil'] ?? 0);
    $yakit = (string) ($veri['yakit'] ?? 'Benzin');
    $km = max(0, (int) ($veri['kilometre'] ?? 0));
    $fiyat = (int) ($veri['fiyat'] ?? 0);
    $aciklama = trim((string) ($veri['aciklama'] ?? ''));

    if ($marka === '' || $model === '' || $fiyat <= 0) {
        return ['basarili' => false, 'mesaj' => 'Marka, model ve geçerli fiyat zorunludur.'];
    }
    if ($yil < 1970 || $yil > (int) date('Y') + 1) {
        return ['basarili' => false, 'mesaj' => 'Geçerli bir model yılı girin.'];
    }
    if (!in_array($yakit, YAKIT_TIPLERI, true)) {
        return ['basarili' => false, 'mesaj' => 'Geçersiz yakıt tipi.'];
    }

    $stmt = $pdo->prepare(
        'INSERT INTO arabalar (marka, model, yil, yakit, kilometre, fiyat, resim_yolu, aciklama, uye_id)
         VALUES (:ma, :mo, :yi, :ya, :km, :fi, :re, :ac, :uy)'
    );
    $stmt->execute([
        ':ma' => $marka,
        ':mo' => $model,
        ':yi' => $yil,
        ':ya' => $yakit,
        ':km' => $km,
        ':fi' => $fiyat,
        ':re' => $resimYolu,
        ':ac' => $aciklama,
        ':uy' => $uyeId,
    ]);
    return ['basarili' => true, 'mesaj' => 'Araç galeriye eklendi.', 'id' => (int) $pdo->lastInsertId()];
}
