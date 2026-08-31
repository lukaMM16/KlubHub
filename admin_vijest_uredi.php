<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/** CSRF **/
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
function csrf_verify(?string $token): bool {
    return isset($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}

/** Flash **/
function flash_set(string $key, string $msg): void {
    $_SESSION['flash'][$key] = $msg;
}
function flash_get(string $key): ?string {
    if (!isset($_SESSION['flash'][$key])) return null;
    $msg = $_SESSION['flash'][$key];
    unset($_SESSION['flash'][$key]);
    return $msg;
}

/** Upload helper **/
function handle_news_image_upload(string $field, array &$errors): ?string {
    if (empty($_FILES[$field]) || !isset($_FILES[$field]['error'])) {
        return null;
    }

    if ($_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null; // slika nije obavezna
    }

    if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Greška pri učitavanju slike.';
        return null;
    }

    $maxBytes = 2 * 1024 * 1024; // 2 MB
    if ((int)$_FILES[$field]['size'] > $maxBytes) {
        $errors[] = 'Slika je prevelika. Maksimalno 2 MB.';
        return null;
    }

    $tmp = $_FILES[$field]['tmp_name'];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp);

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowed[$mime])) {
        $errors[] = 'Dopuštene su samo slike: JPG, PNG, WEBP.';
        return null;
    }

    $ext = $allowed[$mime];

    $dir = __DIR__ . '/uploads/vijesti';
    if (!is_dir($dir)) {
        if (!mkdir($dir, 0775, true)) {
            $errors[] = 'Ne mogu stvoriti direktorij za upload.';
            return null;
        }
    }

    $name = 'news_' . ($_SESSION['user_id'] ?? '0') . '_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    $dest = $dir . '/' . $name;

    if (!move_uploaded_file($tmp, $dest)) {
        $errors[] = 'Ne mogu spremiti sliku.';
        return null;
    }

    return $name;
}

/** Helper: obriši sliku s diska **/
function delete_news_image_file(?string $filename): void {
    if (!$filename) return;
    $path = __DIR__ . '/uploads/vijesti/' . $filename;
    if (is_file($path)) {
        @unlink($path);
    }
}

/** ID **/
$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: admin_vijesti.php');
    exit;
}

/** Dohvati vijest **/
$stmt = $pdo->prepare("SELECT id, naslov, sadrzaj, slika, created_at FROM vijesti WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$vijest = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$vijest) {
    flash_set('error', 'Vijest ne postoji.');
    header('Location: admin_vijesti.php');
    exit;
}

$errors = [];
$naslov  = $vijest['naslov'];
$sadrzaj = $vijest['sadrzaj'];
$slikaTrenutna = $vijest['slika'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Neispravan sigurnosni token. Osvježi stranicu i pokušaj ponovno.';
    } else {

        // 1) Brisanje slike (poseban POST)
        if (isset($_POST['delete_image']) && $_POST['delete_image'] === '1') {
            try {
                // obriši iz baze
                $stmt = $pdo->prepare("UPDATE vijesti SET slika = NULL WHERE id = ?");
                $stmt->execute([$id]);

                // obriši s diska
                delete_news_image_file($slikaTrenutna);

                flash_set('success', 'Slika je obrisana.');
                header('Location: admin_vijest_uredi.php?id=' . $id);
                exit;
            } catch (PDOException $e) {
                $errors[] = 'Greška pri brisanju slike.';
            }
        }

        // 2) Uređivanje vijesti + opcionalna zamjena slike
        $naslov  = trim($_POST['naslov'] ?? '');
        $sadrzaj = trim($_POST['sadrzaj'] ?? '');

        if ($naslov === '' || mb_strlen($naslov) < 3 || mb_strlen($naslov) > 150) {
            $errors[] = 'Naslov je obavezan (3–150 znakova).';
        }
        if ($sadrzaj === '' || mb_strlen($sadrzaj) < 10) {
            $errors[] = 'Sadržaj je obavezan (minimalno 10 znakova).';
        }

        // upload ako korisnik odabere novu sliku
        $novaSlika = handle_news_image_upload('slika', $errors);

        if (empty($errors)) {
            try {
                // ako je uploadana nova slika, spremi novi naziv; inače ostavi staru
                $slikaZaBazu = $slikaTrenutna;
                if (!empty($novaSlika)) {
                    $slikaZaBazu = $novaSlika;
                }

                $stmt = $pdo->prepare("UPDATE vijesti SET naslov = ?, sadrzaj = ?, slika = ? WHERE id = ?");
                $stmt->execute([$naslov, $sadrzaj, $slikaZaBazu, $id]);

                // ako je uploadana nova slika -> obriši staru s diska
                if (!empty($novaSlika) && !empty($slikaTrenutna) && $slikaTrenutna !== $novaSlika) {
                    delete_news_image_file($slikaTrenutna);
                }

                flash_set('success', 'Vijest je uspješno spremljena.');
                header('Location: admin_vijest_uredi.php?id=' . $id);
                exit;
            } catch (PDOException $e) {
                $errors[] = 'Došlo je do greške pri spremanju.';
                // ako update pukne, a nova slika je uploadana -> obriši novu da ne ostane višak
                if (!empty($novaSlika)) {
                    delete_news_image_file($novaSlika);
                }
            }
        }
    }
}

$successMsg = flash_get('success');
$errorMsg   = flash_get('error');

// refresh trenutne slike iz baze (da nakon brisanja odmah pokaže stanje)
$stmt = $pdo->prepare("SELECT slika FROM vijesti WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$slikaTrenutna = $stmt->fetchColumn();
?>
<!doctype html>
<html lang="hr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Uredi vijest | KlubHub</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<?php require_once __DIR__ . '/nav.php'; ?>

<div class="container py-4" style="max-width: 1000px;">
  <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
    <div>
      <h1 class="mb-1">Uredi vijest</h1>
      <div class="text-muted">ID: <?= (int)$id ?> · Datum: <?= htmlspecialchars($vijest['created_at'] ?? '') ?></div>
    </div>
    <div class="d-flex gap-2">
      <a class="btn btn-outline-secondary" href="admin_vijesti.php">← Povratak</a>
      <a class="btn btn-outline-primary" target="_blank" href="vijest.php?id=<?= (int)$id ?>">Pregled</a>
    </div>
  </div>

  <?php if ($errorMsg): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($errorMsg) ?></div>
  <?php endif; ?>

  <?php if ($successMsg): ?>
    <div class="alert alert-success"><?= htmlspecialchars($successMsg) ?></div>
  <?php endif; ?>

  <?php if ($errors): ?>
    <div class="alert alert-danger">
      <strong>Provjeri unos:</strong>
      <ul class="mb-0">
        <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <div class="row g-3">
    <div class="col-lg-8">
      <div class="card shadow-sm">
        <div class="card-body">
          <form method="post" enctype="multipart/form-data" id="newsEditForm" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">

            <div class="mb-3">
              <label class="form-label">Naslov</label>
              <input type="text" name="naslov" class="form-control" maxlength="150" required
                     value="<?= htmlspecialchars($naslov) ?>">
              <div class="form-text">3–150 znakova.</div>
            </div>

            <div class="mb-3">
              <label class="form-label">Sadržaj</label>
              <textarea name="sadrzaj" class="form-control" rows="10" required><?= htmlspecialchars($sadrzaj) ?></textarea>
              <div class="form-text">Minimalno 10 znakova.</div>
            </div>

            <div class="mb-3">
              <label class="form-label">Nova slika (opcionalno)</label>
              <input type="file" name="slika" class="form-control"
                     accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
              <div class="form-text">JPG/PNG/WEBP, max 2 MB. Ako odabereš novu sliku, stara će se obrisati.</div>
            </div>

            <div class="d-flex gap-2">
              <button class="btn btn-primary" type="submit">Spremi promjene</button>
              <a class="btn btn-outline-secondary" href="admin_vijesti.php">Odustani</a>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card shadow-sm">
        <div class="card-body">
          <h5 class="mb-3">Slika</h5>

          <?php if (!empty($slikaTrenutna)): ?>
            <div class="mb-3">
              <img src="uploads/vijesti/<?= htmlspecialchars($slikaTrenutna) ?>"
                   alt="Slika vijesti"
                   class="img-fluid rounded border"
                   style="max-height: 260px; width: 100%; object-fit: cover;">
            </div>

            <form method="post" onsubmit="return confirm('Obrisati sliku?');">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
              <input type="hidden" name="delete_image" value="1">
              <button type="submit" class="btn btn-outline-danger w-100">Obriši sliku</button>
            </form>
          <?php else: ?>
            <div class="text-muted">Nema dodane slike.</div>
          <?php endif; ?>

        </div>
      </div>
    </div>
  </div>
</div>

<script>
// mala JS validacija (uz PHP)
document.getElementById('newsEditForm')?.addEventListener('submit', function(e){
  const naslov = (this.querySelector('[name="naslov"]')?.value || '').trim();
  const sadrzaj = (this.querySelector('[name="sadrzaj"]')?.value || '').trim();
  const errors = [];
  if (naslov.length < 3 || naslov.length > 150) errors.push('Naslov mora imati 3–150 znakova.');
  if (sadrzaj.length < 10) errors.push('Sadržaj mora imati minimalno 10 znakova.');
  if (errors.length) {
    e.preventDefault();
    alert(errors.join("\\n"));
  }
});
</script>

</body>
</html>
