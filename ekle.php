<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/galeri.php';

oturum_baslat();
if (empty($_SESSION['uye'])) {
    header('Location: giris.php');
    exit;
}

$ayarlar = ayarları_yukle();
$pdo = pdo_baglan($ayarlar);
if (($ayarlar['driver'] ?? 'mysql') === 'sqlite') {
    sqlite_hazirla($pdo);
}

$hata = null;
$mesaj = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_gecerli($_POST['csrf_token'] ?? null)) {
        $hata = 'CSRF doğrulaması başarısız.';
    } else {
        $yukleme = resim_yukle($_FILES['resim'] ?? [], __DIR__ . '/uploads');
        if (!$yukleme['basarili']) {
            $hata = $yukleme['mesaj'];
        } else {
            $sonuc = araba_ekle($pdo, $_POST, (string) $yukleme['yol'], (int) $_SESSION['uye']['id']);
            if ($sonuc['basarili']) {
                $mesaj = $sonuc['mesaj'];
            } else {
                $hata = $sonuc['mesaj'];
            }
        }
    }
}
?>
<!doctype html>
<html lang="tr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Yeni Araç Ekle · Araba Galerisi</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<main class="container py-4" style="max-width:640px;">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 fw-bold mb-0">Yeni Araç İlanı Ekle</h1>
    <a href="index.php" class="btn btn-outline-secondary btn-sm">Vitrine Dön</a>
  </div>
  <?php if ($hata): ?><div class="alert alert-danger"><?= e($hata) ?></div><?php endif; ?>
  <?php if ($mesaj): ?><div class="alert alert-success"><?= e($mesaj) ?></div><?php endif; ?>

  <div class="card border-0 shadow-sm p-4">
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <div class="row g-3 mb-3">
        <div class="col-md-6"><label class="form-label small fw-semibold">Marka</label><input type="text" name="marka" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label small fw-semibold">Model</label><input type="text" name="model" class="form-control" required></div>
      </div>
      <div class="row g-3 mb-3">
        <div class="col-4"><label class="form-label small fw-semibold">Model Yılı</label><input type="number" name="yil" class="form-control" value="2023" min="1970" max="2027" required></div>
        <div class="col-4">
          <label class="form-label small fw-semibold">Yakıt Tipi</label>
          <select name="yakit" class="form-select">
            <?php foreach (YAKIT_TIPLERI as $y): ?><option value="<?= e($y) ?>"><?= e($y) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="col-4"><label class="form-label small fw-semibold">Kilometre</label><input type="number" name="kilometre" class="form-control" value="25000" min="0" required></div>
      </div>
      <div class="row g-3 mb-3">
        <div class="col-md-6"><label class="form-label small fw-semibold">Fiyat (₺)</label><input type="number" name="fiyat" class="form-control" min="50000" required></div>
        <div class="col-md-6"><label class="form-label small fw-semibold">Araç Resmi (JPG/PNG/WebP, maks 2 MB)</label><input type="file" name="resim" accept=".jpg,.jpeg,.png,.webp" class="form-control"></div>
      </div>
      <div class="mb-3"><label class="form-label small fw-semibold">Açıklama</label><textarea name="aciklama" rows="3" class="form-control"></textarea></div>
      <button type="submit" class="btn btn-primary w-100 fw-semibold">İlanı Yayımla</button>
    </form>
  </div>
</main>
</body>
</html>
