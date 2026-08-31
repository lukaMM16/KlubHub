<?php
require_once 'auth.php';
require_once 'db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function getCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
$csrfToken = getCsrfToken();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: admin_utakmice.php?poruka=greska');
    exit;
}

$errors = [];

// dohvat postojeće utakmice
$stmt = $pdo->prepare("SELECT id, datum, vrijeme, protivnik, lokacija, rezultat FROM utakmice WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$u = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$u) {
    header('Location: admin_utakmice.php?poruka=greska');
    exit;
}

// početne vrijednosti
$datum = (string)$u['datum'];
$vrijeme = substr((string)$u['vrijeme'], 0, 5);
$protivnik = (string)$u['protivnik'];
$lokacija = (string)$u['lokacija'];
$rezultat = (string)($u['rezultat'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF
    $postedToken = $_POST['csrf_token'] ?? '';
    if (!$postedToken || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $postedToken)) {
        $errors[] = 'Sigurnosna pogreška. Pokušajte ponovno.';
    }

    $datum = trim($_POST['datum'] ?? '');
    $vrijeme = trim($_POST['vrijeme'] ?? '');
    $protivnik = trim($_POST['protivnik'] ?? '');
    $lokacija = trim($_POST['lokacija'] ?? '');
    $rezultat = trim($_POST['rezultat'] ?? '');

    // VALIDACIJA
    if ($datum === '') {
        $errors[] = 'Datum je obvezan.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $datum)) {
        $errors[] = 'Datum mora biti u formatu YYYY-MM-DD.';
    }

    if ($vrijeme === '') {
        $errors[] = 'Vrijeme je obvezno.';
    } elseif (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $vrijeme)) {
        $errors[] = 'Vrijeme mora biti u formatu HH:MM.';
    } else {
        $vrijeme = substr($vrijeme, 0, 5);
    }

    if ($protivnik === '') {
        $errors[] = 'Protivnik je obvezan.';
    } elseif (mb_strlen($protivnik) > 100) {
        $errors[] = 'Protivnik je predugačak (max 100 znakova).';
    }

    if ($lokacija === '') {
        $errors[] = 'Lokacija je obvezna.';
    } elseif (mb_strlen($lokacija) > 120) {
        $errors[] = 'Lokacija je predugačka (max 120 znakova).';
    }

    if ($rezultat !== '' && mb_strlen($rezultat) > 30) {
        $errors[] = 'Rezultat je predugačak (max 30 znakova).';
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                UPDATE utakmice
                SET datum = ?, vrijeme = ?, protivnik = ?, lokacija = ?, rezultat = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $datum,
                $vrijeme,
                $protivnik,
                $lokacija,
                $rezultat !== '' ? $rezultat : null,
                $id
            ]);

            header('Location: admin_utakmice.php?poruka=azurirano');
            exit;
        } catch (Exception $e) {
            $errors[] = 'Dogodila se pogreška pri spremanju. Pokušajte ponovno.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="hr">
<head>
  <meta charset="UTF-8">
  <title>Uredi utakmicu | Admin</title>
  <style>
    body{margin:0;font-family:Arial,sans-serif;background:#fff;}
    .wrap{margin:20px;max-width:720px;}
    h1{font-size:40px;margin:20px 0 18px;}
    .card{background:#fff;border-radius:14px;box-shadow:0 10px 25px rgba(0,0,0,.08);padding:18px 18px 14px;}
    label{display:block;margin-top:12px;font-weight:700;}
    input{width:100%;padding:10px;border:1px solid #d6d6d6;border-radius:10px;font-size:15px;}
    .row{display:flex;gap:12px;}
    .row>div{flex:1;}
    .actions{display:flex;gap:10px;margin-top:16px;flex-wrap:wrap;}
    .btn{
      padding:10px 14px;border:0;border-radius:10px;cursor:pointer;
      text-decoration:none;display:inline-block;font-weight:700;
    }
    .btn-primary{background:#6c63ff;color:#fff;}
    .btn-primary:hover{background:#5b52f0;color:#fff;}
    .btn-secondary{background:#eee;color:#111;border:1px solid #cfcfcf;}
    .btn-secondary:hover{background:#e0e0e0;color:#111;text-decoration:none;}
    .alert{padding:10px;border-radius:10px;margin-bottom:14px;}
    .alert-danger{background:#fdecea;border:1px solid #f5c2c7;color:#b02a37;}
  </style>
</head>
<body>

<?php require_once 'nav.php'; ?>

<div class="wrap">
  <h1>Uredi utakmicu</h1>

  <?php if ($errors): ?>
    <div class="alert alert-danger">
      <strong>Pogreške:</strong>
      <ul>
        <?php foreach ($errors as $e): ?>
          <li><?= htmlspecialchars($e) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <div class="card">
    <form method="post" novalidate>
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

      <div class="row">
        <div>
          <label for="datum">Datum</label>
          <input type="date" id="datum" name="datum" required value="<?= htmlspecialchars($datum) ?>">
        </div>
        <div>
          <label for="vrijeme">Vrijeme</label>
          <input type="time" id="vrijeme" name="vrijeme" required value="<?= htmlspecialchars($vrijeme) ?>">
        </div>
      </div>

      <label for="protivnik">Protivnik</label>
      <input type="text" id="protivnik" name="protivnik" required maxlength="100" value="<?= htmlspecialchars($protivnik) ?>">

      <label for="lokacija">Lokacija</label>
      <input type="text" id="lokacija" name="lokacija" required maxlength="120" value="<?= htmlspecialchars($lokacija) ?>">

      <label for="rezultat">Rezultat (opcionalno)</label>
      <input type="text" id="rezultat" name="rezultat" maxlength="30" placeholder="npr. 2:1" value="<?= htmlspecialchars($rezultat) ?>">

      <div class="actions">
        <button class="btn btn-primary" type="submit">Spremi promjene</button>
        <a class="btn btn-secondary" href="admin_utakmice.php">Odustani</a>
      </div>
    </form>
  </div>
</div>

<script>
  
</script>

</body>
</html>
