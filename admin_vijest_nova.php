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

    // Unique filename
    $name = 'news_' . ($_SESSION['user_id'] ?? '0') . '_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    $dest = $dir . '/' . $name;

    if (!move_uploaded_file($tmp, $dest)) {
        $errors[] = 'Ne mogu spremiti sliku.';
        return null;
    }

    return $name; // samo naziv ide u bazu
}

$errors = [];
$naslov = '';
$sadrzaj = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Neispravan sigurnosni token. Osvježi stranicu i pokušaj ponovno.';
    }

    $naslov  = trim($_POST['naslov'] ?? '');
    $sadrzaj = trim($_POST['sadrzaj'] ?? '');

    if ($naslov === '' || mb_strlen($naslov) < 3 || mb_strlen($naslov) > 150) {
        $errors[] = 'Naslov je obavezan (3–150 znakova).';
    }
    if ($sadrzaj === '' || mb_strlen($sadrzaj) < 10) {
        $errors[] = 'Sadržaj je obavezan (minimalno 10 znakova).';
    }

    $slikaNaziv = handle_news_image_upload('slika', $errors);

    if (empty($errors)) {
        try {
            // ako ti tablica ima created_at DEFAULT CURRENT_TIMESTAMP, ne treba ga slati
            $stmt = $pdo->prepare("INSERT INTO vijesti (naslov, sadrzaj, slika) VALUES (?, ?, ?)");
            $stmt->execute([$naslov, $sadrzaj, $slikaNaziv]);

            flash_set('success', 'Vijest je uspješno dodana.');
            header('Location: admin_vijesti.php');
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Došlo je do greške pri spremanju vijesti.';
            
            if (!empty($slikaNaziv)) {
                $p = __DIR__ . '/uploads/vijesti/' . $slikaNaziv;
                if (is_file($p)) @unlink($p);
            }
        }
    }
}

$successMsg = flash_get('success');
?>
<!doctype html>
<html lang="hr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Nova vijest | KlubHub</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<?php require_once __DIR__ . '/nav.php'; ?>

<div class="container py-4" style="max-width: 900px;">
  <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
    <div>
      <h1 class="mb-1">Nova vijest</h1>
      <div class="text-muted">Dodaj novu objavu na portal.</div>
    </div>
    <a class="btn btn-outline-secondary" href="admin_vijesti.php">← Povratak</a>
  </div>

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

  <div class="card shadow-sm">
    <div class="card-body">
      <form method="post" enctype="multipart/form-data" id="newsForm" novalidate>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">

        <div class="mb-3">
          <label class="form-label">Naslov</label>
          <input type="text" name="naslov" class="form-control" maxlength="150" required
                 value="<?= htmlspecialchars($naslov) ?>">
          <div class="form-text">3–150 znakova.</div>
        </div>

        <div class="mb-3">
          <label class="form-label">Sadržaj</label>
          <textarea name="sadrzaj" class="form-control" rows="8" required><?= htmlspecialchars($sadrzaj) ?></textarea>
          <div class="form-text">Minimalno 10 znakova.</div>
        </div>

        <div class="mb-3">
          <label class="form-label">Slika (opcionalno)</label>
          <input type="file" name="slika" class="form-control" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
          <div class="form-text">JPG/PNG/WEBP, max 2 MB.</div>
        </div>

        <div class="d-flex gap-2">
          <button class="btn btn-primary" type="submit">Spremi</button>
          <a class="btn btn-outline-secondary" href="admin_vijesti.php">Odustani</a>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
//  JS validacija (uz PHP)
document.getElementById('newsForm')?.addEventListener('submit', function(e){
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
