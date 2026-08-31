<?php
require_once __DIR__ . '/auth_user.php';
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

$userId = (int)($_SESSION['user_id'] ?? 0);
if ($userId <= 0) {
    header('Location: logout.php');
    exit;
}

// Dohvati korisnika
$stmt = $pdo->prepare("SELECT id, korisnik, uloga, avatar, zadnja_prijava FROM korisnici WHERE id = ? LIMIT 1");
$stmt->execute([$userId]);
$u = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$u) {
    header('Location: logout.php');
    exit;
}

// Broj poslanih poruka
$msgCount = 0;
try {
    $st = $pdo->prepare("SELECT COUNT(*) FROM poruke WHERE user_id = ?");
    $st->execute([$userId]);
    $msgCount = (int)$st->fetchColumn();
} catch (Throwable $e) {
    $msgCount = 0;
}

$errors = [];

// Upload avatara
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'upload_avatar') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Neispravan sigurnosni token. Osvježi stranicu i pokušaj ponovno.';
    }

    if (empty($errors)) {
        if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Odaberi sliku za upload.';
        } else {
            $file = $_FILES['avatar'];

            // max 2MB
            if ($file['size'] > 2 * 1024 * 1024) {
                $errors[] = 'Slika je prevelika. Maksimalno 2 MB.';
            }

            // mora biti slika
            $imgInfo = @getimagesize($file['tmp_name']);
            if ($imgInfo === false) {
                $errors[] = 'Datoteka nije ispravna slika.';
            }

            // dopušteni MIME
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $mime = $imgInfo['mime'] ?? '';
            if (!isset($allowed[$mime])) {
                $errors[] = 'Dozvoljeni formati: JPG, PNG, WEBP.';
            }

            if (empty($errors)) {
                $ext = $allowed[$mime];

                $uploadDir = __DIR__ . '/uploads/avatars';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }

                $newName = 'avatar_' . $userId . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
                $destPath = $uploadDir . '/' . $newName;

                if (!move_uploaded_file($file['tmp_name'], $destPath)) {
                    $errors[] = 'Greška pri spremanju slike.';
                } else {
                    // obriši stari avatar (ako postoji)
                    if (!empty($u['avatar'])) {
                        $oldPath = $uploadDir . '/' . basename($u['avatar']);
                        if (is_file($oldPath)) @unlink($oldPath);
                    }

                    $pdo->prepare("UPDATE korisnici SET avatar = ? WHERE id = ?")
                        ->execute([$newName, $userId]);

                    unset($_SESSION['csrf_token']);
                    flash_set('success', 'Profilna slika je uspješno spremljena.');
                    header('Location: moj_profil.php');
                    exit;
                }
            }
        }
    }
}

$success = flash_get('success');

function fmt_dt(?string $dt): string {
    if (!$dt) return '—';
    return preg_replace('/:\d{2}\s*$/', '', $dt);
}

$loginTime = (int)($_SESSION['login_time'] ?? time());

// Avatar URL
$avatarUrl = '';
if (!empty($u['avatar'])) {
    $avatarUrl = 'uploads/avatars/' . rawurlencode($u['avatar']);
}
$initials = mb_strtoupper(mb_substr($u['korisnik'], 0, 1));
?>
<!doctype html>
<html lang="hr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Moj profil | KlubHub</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .k-card{ border-radius:16px; }
    .hero{
      border-radius:16px;
      background: linear-gradient(135deg, #0f172a, #1f2937);
      color:#fff;
      padding:22px;
      box-shadow: 0 10px 30px rgba(0,0,0,.12);
    }
    .avatar{
      width:96px;height:96px;border-radius:999px;
      object-fit:cover;border:3px solid rgba(255,255,255,.25);
    }
    .avatar-fallback{
      width:96px;height:96px;border-radius:999px;
      display:flex;align-items:center;justify-content:center;
      font-size:34px;font-weight:700;
      background:rgba(255,255,255,.12);
      border:3px solid rgba(255,255,255,.25);
    }
    .stat{
      border:1px solid rgba(0,0,0,.08);
      border-radius:14px;
      padding:14px;
      height:100%;
    }
    .stat .label{ color:#6b7280; font-size:13px; }
    .stat .value{ font-size:20px; font-weight:700; }
  </style>
</head>
<body>
<?php require_once __DIR__ . '/nav.php'; ?>

<div class="container py-4">

  <div class="hero mb-4">
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
      <div class="d-flex align-items-center gap-3">
        <?php if ($avatarUrl): ?>
          <img class="avatar" src="<?= htmlspecialchars($avatarUrl) ?>" alt="Avatar">
        <?php else: ?>
          <div class="avatar-fallback"><?= htmlspecialchars($initials) ?></div>
        <?php endif; ?>

        <div>
          <h1 class="mb-1">Moj profil</h1>
          <div style="opacity:.9">
            Prijavljen: <b><?= htmlspecialchars($u['korisnik']) ?></b>
            · Uloga: <b><?= htmlspecialchars($u['uloga']) ?></b>
          </div>
         <small style="opacity:.85">Zadnja prijava: <?= htmlspecialchars(fmt_dt($u['zadnja_prijava'] ?? null)) ?></small>
        </div>
      </div>

      <div class="d-flex gap-2 flex-wrap">
        <a href="index.php" class="btn btn-light">Početna</a>
        <a href="kontakt.php" class="btn btn-outline-light">Kontakt</a>
      </div>
    </div>
  </div>

  <?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
      <strong>Provjeri:</strong>
      <ul class="mb-0">
        <?php foreach ($errors as $e): ?>
          <li><?= htmlspecialchars($e) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <div class="row g-3 mb-3">
    <div class="col-12 col-md-4">
      <div class="stat">
        <div class="label">Vrijeme u ovoj sesiji</div>
        <div class="value" id="timeSpent">—</div>
        <div class="text-muted small">Računa se od prijave.</div>
      </div>
    </div>
    <div class="col-12 col-md-4">
      <div class="stat">
        <div class="label">Poslane poruke</div>
        <div class="value"><?= (int)$msgCount ?></div>
        <div class="text-muted small">Broj poruka poslanih preko kontakt forme.</div>
      </div>
    </div>
    <div class="col-12 col-md-4">
      <div class="stat">
        <div class="label">Status računa</div>
        <div class="value"><?= ($u['uloga'] === 'admin') ? 'Admin' : 'Korisnik' ?></div>
        <div class="text-muted small">Razina pristupa unutar CMS-a.</div>
      </div>
    </div>
  </div>

  <div class="card k-card shadow-sm">
    <div class="card-body">
      <h4 class="mb-3">Profilna slika</h4>
      <form method="post" enctype="multipart/form-data" class="row g-2 align-items-end" id="avatarForm" novalidate>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <input type="hidden" name="action" value="upload_avatar">

        <div class="col-12 col-md-8">
          <label class="form-label">Odaberi sliku (JPG/PNG/WEBP, max 2 MB)</label>
          <input class="form-control" type="file" name="avatar" accept="image/png,image/jpeg,image/webp" required>
        </div>
        <div class="col-12 col-md-4">
          <button class="btn btn-primary w-100" type="submit">Spremi sliku</button>
        </div>
      </form>
      <div class="form-text mt-2">Savjet: kvadratna slika izgleda najbolje.</div>
    </div>
  </div>

</div>

<?php require_once __DIR__ . '/footer.php'; ?>

<script>
// vrijeme provedeno u sesiji (live)
(function () {
  const start = <?= (int)$loginTime ?> * 1000;
  function pad(n){ return String(n).padStart(2,'0'); }
  function tick(){
    const diff = Math.max(0, Date.now() - start);
    const total = Math.floor(diff / 1000);
    const h = Math.floor(total / 3600);
    const m = Math.floor((total % 3600) / 60);
    const s = total % 60;
    document.getElementById('timeSpent').textContent = `${pad(h)}:${pad(m)}:${pad(s)}`;
  }
  tick();
  setInterval(tick, 1000);
})();

// JS validacija upload forme
document.getElementById('avatarForm')?.addEventListener('submit', function(e){
  const fileInput = this.querySelector('input[type="file"]');
  const f = fileInput.files[0];
  let errors = [];

  if (!f) errors.push('Odaberi sliku.');
  else {
    const ok = ['image/jpeg','image/png','image/webp'];
    if (!ok.includes(f.type)) errors.push('Dozvoljeni formati: JPG, PNG, WEBP.');
    if (f.size > 2 * 1024 * 1024) errors.push('Maksimalna veličina slike je 2 MB.');
  }

  if (errors.length) {
    e.preventDefault();
    alert(errors.join('\n'));
  }
});
</script>

</body>
</html>
