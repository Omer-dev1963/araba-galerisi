<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/galeri.php';

oturum_baslat();
$ayarlar = ayarları_yukle();
$pdo = pdo_baglan($ayarlar);
if (($ayarlar['driver'] ?? 'mysql') === 'sqlite') {
    sqlite_hazirla($pdo);
}

$hata = null;
$mesaj = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_gecerli($_POST['csrf_token'] ?? null)) {
        $hata = 'CSRF güvenlik doğrulaması başarısız.';
    } elseif (($_POST['islem'] ?? '') === 'cikis') {
        session_destroy();
        header('Location: index.php');
        exit;
    } elseif (($_POST['islem'] ?? '') === 'kayit') {
        $ad = trim((string) ($_POST['ad_soyad'] ?? ''));
        $eposta = mb_strtolower(trim((string) ($_POST['eposta'] ?? '')));
        $sifre = (string) ($_POST['sifre'] ?? '');
        if (mb_strlen($ad) < 3 || !filter_var($eposta, FILTER_VALIDATE_EMAIL) || strlen($sifre) < 6) {
            $hata = 'Geçerli ad soyad, e-posta ve en az 6 karakterli parola girin.';
        } else {
            try {
                $stmt = $pdo->prepare('INSERT INTO uyeler (ad_soyad, eposta, sifre_hash) VALUES (:a, :e, :s)');
                $stmt->execute([':a' => $ad, ':e' => $eposta, ':s' => password_hash($sifre, PASSWORD_BCRYPT)]);
                $mesaj = 'Kayıt başarılı! Şimdi giriş yapabilirsiniz.';
            } catch (PDOException) {
                $hata = 'Bu e-posta zaten kayıtlı.';
            }
        }
    } else {
        $eposta = mb_strtolower(trim((string) ($_POST['eposta'] ?? '')));
        $sifre = (string) ($_POST['sifre'] ?? '');
        $stmt = $pdo->prepare('SELECT * FROM uyeler WHERE eposta = :e');
        $stmt->execute([':e' => $eposta]);
        $u = $stmt->fetch();
        if ($u && password_verify($sifre, (string) $u['sifre_hash'])) {
            session_regenerate_id(true);
            $_SESSION['uye'] = ['id' => (int) $u['id'], 'ad_soyad' => (string) $u['ad_soyad']];
            header('Location: ekle.php');
            exit;
        }
        $hata = 'E-posta veya parola hatalı.';
    }
}
?>
<!doctype html>
<html lang="tr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Giriş &amp; Kayıt · Araba Galerisi</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<main class="container py-5" style="max-width:780px;">
  <?php if ($hata): ?><div class="alert alert-danger"><?= e($hata) ?></div><?php endif; ?>
  <?php if ($mesaj): ?><div class="alert alert-success"><?= e($mesaj) ?></div><?php endif; ?>
  <div class="row g-4">
    <div class="col-md-6">
      <div class="card border-0 shadow-sm p-4 h-100">
        <h1 class="h5 fw-bold mb-3">Giriş Yap</h1>
        <form method="post">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="islem" value="giris">
          <div class="mb-2"><label class="form-label small">E-posta</label><input type="email" name="eposta" class="form-control" required></div>
          <div class="mb-3"><label class="form-label small">Parola</label><input type="password" name="sifre" class="form-control" required></div>
          <button type="submit" class="btn btn-primary w-100">Giriş</button>
        </form>
        <div class="bg-light rounded p-2 mt-3 small text-muted">Demo: <code>galeri@ornek.com</code> / <code>Kent2026!</code></div>
      </div>
    </div>
    <div class="col-md-6">
      <div class="card border-0 shadow-sm p-4 h-100">
        <h2 class="h5 fw-bold mb-3">Yeni Üye Kaydı</h2>
        <form method="post">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="islem" value="kayit">
          <div class="mb-2"><label class="form-label small">Ad Soyad</label><input type="text" name="ad_soyad" class="form-control" required></div>
          <div class="mb-2"><label class="form-label small">E-posta</label><input type="email" name="eposta" class="form-control" required></div>
          <div class="mb-3"><label class="form-label small">Parola (min 6)</label><input type="password" name="sifre" class="form-control" required minlength="6"></div>
          <button type="submit" class="btn btn-success w-100">Kayıt Ol</button>
        </form>
      </div>
    </div>
  </div>
  <a href="index.php" class="btn btn-link mt-3">&larr; Vitrine Dön</a>
</main>
</body>
</html>
