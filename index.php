<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/galeri.php';

oturum_baslat();
$ayarlar = ayarları_yukle();
$pdo = pdo_baglan($ayarlar);
if (($ayarlar['driver'] ?? 'mysql') === 'sqlite') {
    sqlite_hazirla($pdo);
}

$filtre = [
    'q' => trim((string) ($_GET['q'] ?? '')),
    'yakit' => trim((string) ($_GET['yakit'] ?? '')),
    'sirala' => (string) ($_GET['sirala'] ?? 'yeni'),
];
$sayfa = max(1, (int) ($_GET['sayfa'] ?? 1));
$sonuc = arabalari_getir($pdo, $filtre, $sayfa, (int) ($ayarlar['sayfa_basi'] ?? 6));

function galeri_link(int $s, array $f): string
{
    $p = array_filter([
        'q' => $f['q'],
        'yakit' => $f['yakit'],
        'sirala' => $f['sirala'] !== 'yeni' ? $f['sirala'] : '',
        'sayfa' => $s,
    ], static fn ($v) => $v !== '' && $v !== null);
    return 'index.php?' . http_build_query($p);
}
?>
<!doctype html>
<html lang="tr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Araba Galerisi · İnternet Programcılığı I</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark shadow-sm mb-4">
  <div class="container">
    <a class="navbar-brand fw-bold" href="index.php">🚗 Bursa Oto Galeri</a>
    <div class="d-flex gap-2 align-items-center">
      <?php if (!empty($_SESSION['uye'])): ?>
        <a href="ekle.php" class="btn btn-warning btn-sm fw-semibold">+ Araç Ekle</a>
        <form method="post" action="giris.php" class="d-inline">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="islem" value="cikis">
          <button type="submit" class="btn btn-outline-light btn-sm">Çıkış</button>
        </form>
      <?php else: ?>
        <a href="giris.php" class="btn btn-outline-light btn-sm">Giriş / Kayıt</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<main class="container pb-5">
  <section class="card border-0 shadow-sm mb-4">
    <div class="card-body">
      <form method="get" action="index.php" class="row g-3 align-items-end">
        <div class="col-md-4">
          <label for="q" class="form-label fw-semibold">Marka / Model Ara</label>
          <input type="search" id="q" name="q" class="form-control" placeholder="Örn: Toyota, Togg, Clio..." value="<?= e($filtre['q']) ?>">
        </div>
        <div class="col-6 col-md-3">
          <label for="yakit" class="form-label fw-semibold">Yakıt Tipi</label>
          <select id="yakit" name="yakit" class="form-select">
            <option value="">Tüm Yakıt Tipleri</option>
            <?php foreach (YAKIT_TIPLERI as $y): ?>
              <option value="<?= e($y) ?>" <?= $filtre['yakit'] === $y ? 'selected' : '' ?>><?= e($y) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-6 col-md-3">
          <label for="sirala" class="form-label fw-semibold">Sıralama</label>
          <select id="sirala" name="sirala" class="form-select">
            <option value="yeni" <?= $filtre['sirala'] === 'yeni' ? 'selected' : '' ?>>En Yeni İlanlar</option>
            <option value="fiyat_asc" <?= $filtre['sirala'] === 'fiyat_asc' ? 'selected' : '' ?>>Fiyat: Düşükten Yükseğe</option>
            <option value="fiyat_desc" <?= $filtre['sirala'] === 'fiyat_desc' ? 'selected' : '' ?>>Fiyat: Yüksekten Düşüğe</option>
            <option value="yil_desc" <?= $filtre['sirala'] === 'yil_desc' ? 'selected' : '' ?>>Model Yılı (Yeni)</option>
          </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
          <button type="submit" class="btn btn-primary flex-grow-1">Filtrele</button>
          <a href="index.php" class="btn btn-outline-secondary">Sıfırla</a>
        </div>
      </form>
    </div>
  </section>

  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h5 fw-bold mb-0">Galeri Vitrini (<?= (int) $sonuc['toplam'] ?> araç)</h1>
    <span class="small text-muted">Sayfa <?= (int) $sonuc['sayfa'] ?> / <?= (int) $sonuc['toplam_sayfa'] ?> · Sayfa başı 6 araç</span>
  </div>

  <?php if ($sonuc['arabalar'] === []): ?>
    <div class="alert alert-warning">Seçilen filtrelere uygun araç bulunamadı.</div>
  <?php else: ?>
    <div class="row g-4 mb-4">
      <?php foreach ($sonuc['arabalar'] as $a): ?>
        <div class="col-md-6 col-lg-4">
          <article class="card border-0 shadow-sm h-100 overflow-hidden">
            <img src="<?= e($a['resim_yolu']) ?>" class="card-img-top" alt="<?= e($a['marka'] . ' ' . $a['model']) ?>" style="height:190px;object-fit:cover;">
            <div class="card-body d-flex flex-column justify-content-between">
              <div>
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <span class="badge text-bg-dark"><?= e($a['yakit']) ?></span>
                  <span class="small text-muted"><?= (int) $a['yil'] ?> · <?= number_format((int) $a['kilometre'], 0, ',', '.') ?> km</span>
                </div>
                <h2 class="h5 fw-bold mb-1"><?= e($a['marka'] . ' ' . $a['model']) ?></h2>
                <p class="small text-secondary mb-2"><?= e((string) ($a['aciklama'] ?? '')) ?></p>
              </div>
              <div class="border-top pt-2 d-flex justify-content-between align-items-center">
                <strong class="fs-5 text-success"><?= number_format((int) $a['fiyat'], 0, ',', '.') ?> ₺</strong>
                <span class="small text-muted"><?= e($a['satici_adi']) ?></span>
              </div>
            </div>
          </article>
        </div>
      <?php endforeach; ?>
    </div>

    <?php if ($sonuc['toplam_sayfa'] > 1): ?>
      <nav aria-label="Galeri sayfalama">
        <ul class="pagination justify-content-center">
          <li class="page-item <?= $sonuc['sayfa'] <= 1 ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= e(galeri_link(max(1, $sonuc['sayfa'] - 1), $filtre)) ?>">Önceki</a>
          </li>
          <?php for ($p = 1; $p <= $sonuc['toplam_sayfa']; $p++): ?>
            <li class="page-item <?= $p === $sonuc['sayfa'] ? 'active' : '' ?>">
              <a class="page-link" href="<?= e(galeri_link($p, $filtre)) ?>"><?= $p ?></a>
            </li>
          <?php endfor; ?>
          <li class="page-item <?= $sonuc['sayfa'] >= $sonuc['toplam_sayfa'] ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= e(galeri_link(min($sonuc['toplam_sayfa'], $sonuc['sayfa'] + 1), $filtre)) ?>">Sonraki</a>
          </li>
        </ul>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</main>
</body>
</html>
