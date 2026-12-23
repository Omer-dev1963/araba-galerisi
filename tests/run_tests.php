<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/galeri.php';

$pdo = pdo_baglan(['driver' => 'sqlite', 'sqlite_path' => ':memory:']);
sqlite_hazirla($pdo);

$passed = 0;
function ok(bool $c, string $m): void {
    global $passed;
    if (!$c) { fwrite(STDERR, "[FAIL] {$m}\n"); exit(1); }
    echo "[OK] {$m}\n";
    $passed++;
}

$p1 = arabalari_getir($pdo, [], 1, 6);
ok($p1['toplam'] === 8 && count($p1['arabalar']) === 6 && $p1['toplam_sayfa'] === 2, '6 araclik sayfalama (8 kayit, 2 sayfa)');

$elek = arabalari_getir($pdo, ['yakit' => 'Elektrik'], 1, 6);
ok($elek['toplam'] === 2, 'Yakit filtresi (Elektrik = 2)');

$ucuz = arabalari_getir($pdo, ['sirala' => 'fiyat_asc'], 1, 6);
ok((int) $ucuz['arabalar'][0]['fiyat'] <= (int) $ucuz['arabalar'][1]['fiyat'], 'Fiyata gore artan siralama');

$sqli = arabalari_getir($pdo, ['q' => "' OR '1'='1"], 1, 6);
ok($sqli['toplam'] === 0, 'SQL Injection korumasi');

$ekle = araba_ekle($pdo, ['marka' => 'Opel', 'model' => 'Corsa', 'yil' => 2023, 'yakit' => 'Benzin', 'kilometre' => 15000, 'fiyat' => 990000], 'uploads/demo-araba.svg', 1);
ok($ekle['basarili'] === true, 'Yeni araba ekleme');

echo "Sonuc: {$passed} test gecti.\n";
