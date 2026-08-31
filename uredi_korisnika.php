<?php
require_once 'auth.php';
require_once 'db.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: svi_korisnici.php');
    exit;
}

// Dohvati korisnika
$stmt = $pdo->prepare("SELECT id, korisnik FROM korisnici WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header('Location: svi_korisnici.php');
    exit;
}

$errors = [];
$success = '';

$korisnik = $user['korisnik'];
$lozinka = '';
$lozinka2 = '';

// Ako je submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $korisnik = trim($_POST['korisnik'] ?? '');
    $lozinka  = $_POST['lozinka'] ?? '';
    $lozinka2 = $_POST['lozinka2'] ?? '';

    // --- VALIDACIJA KORISNIČKOG IMENA ---
    if ($korisnik === '') {
        $errors[] = 'Korisničko ime je obvezno.';
    } else {
        if (!preg_match('/^[A-Za-z0-9_.-]+$/', $korisnik)) {
            $errors[] = 'Korisničko ime smije sadržavati samo slova, brojke te znakove _, - i .';
        }

        $duljina = strlen($korisnik);
        if ($duljina < 5) $errors[] = 'Korisničko ime mora sadržavati najmanje 5 znakova.';
        if ($duljina > 15) $errors[] = 'Korisničko ime smije imati najviše 15 znakova.';

        $brojCifri = preg_match_all('/[0-9]/', $korisnik);
        if ($brojCifri >= 5) {
            $errors[] = 'Korisničko ime ne smije sadržavati više od 4 brojke. Morate kombinirati slova i brojke.';
        }
    }

    // --- PROVJERA DA KORISNIK NE POSTOJI (osim ovog ID-a) ---
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM korisnici WHERE korisnik = ? AND id <> ?");
        $stmt->execute([$korisnik, $id]);
        if ($stmt->fetchColumn() > 0) {
            $errors[] = 'Korisnik već postoji u bazi. Odaberite drugo korisničko ime.';
        }
    }

    // --- LOZINKE (AKO SU UNESENE, MIJENJAJU SE) ---
    $mijenjaLozinku = false;

    if ($lozinka !== '' || $lozinka2 !== '') {
        // Ako je jedno uneseno, drugo mora također
        if ($lozinka === '' || $lozinka2 === '') {
            $errors[] = 'Ako mijenjate lozinku, morate unijeti lozinku i potvrdu lozinke.';
        } else {
            // Validacija lozinke
            if (!preg_match('/^[A-Za-z0-9_]+$/', $lozinka)) {
                $errors[] = 'Lozinka smije sadržavati samo slova, brojke te znak _.';
            } elseif (strlen($lozinka) < 6) {
                $errors[] = 'Lozinka mora sadržavati najmanje 6 znakova.';
            } elseif (strlen($lozinka) > 128) {
                $errors[] = 'Lozinka je preduga (najviše 128 znakova).';
            } elseif ($lozinka !== $lozinka2) {
                $errors[] = 'Lozinke se ne podudaraju.';
            } else {
                $mijenjaLozinku = true;
            }
        }
    }
    

    // --- SPREMANJE ---
    if (empty($errors)) {
        if ($mijenjaLozinku) {
            $hash = password_hash($lozinka, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE korisnici SET korisnik = ?, lozinka = ? WHERE id = ?");
            $stmt->execute([$korisnik, $hash, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE korisnici SET korisnik = ? WHERE id = ?");
            $stmt->execute([$korisnik, $id]);
        }

        header('Location: svi_korisnici.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="hr">
<head>
  <meta charset="UTF-8">
  <title>Uredi postojećeg korisnika</title>
  <style>
    body{margin:0;font-family:Arial,sans-serif;background:#fff;}
    .wrap{margin:20px;max-width:720px;}
    h1{margin:15px 0 25px;font-size:34px;font-weight:700;}
    .formrow{display:flex;align-items:center;gap:14px;margin:12px 0;}
    .formrow label{width:140px;font-weight:700;}
    .formrow input{flex:1;padding:9px;border:1px solid #ccc;border-radius:6px;}
    .actions{margin-top:18px;display:flex;gap:10px;}
    .btn{
      padding:8px 14px;border-radius:6px;border:0;cursor:pointer;
      background:#4c78d0;color:#fff;font-weight:700;
    }
    .btn2{
      padding:8px 14px;border-radius:6px;border:1px solid #999;
      background:#eee;color:#111;text-decoration:none;display:inline-block;
    }
    .alert{padding:10px;margin:12px 0;border-radius:8px;font-size:14px;background:#fdecea;border:1px solid #f5c2c7;color:#b02a37;}
  </style>
</head>
<body>

<?php require_once 'nav.php'; ?>

<div class="wrap">
  <h1>Uredi postojećeg korisnika</h1>

  <?php if ($errors): ?>
    <div class="alert">
      <strong>Pogreške:</strong>
      <ul>
        <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form method="post" novalidate>
    <div class="formrow">
      <label for="korisnik">* Korisnik:</label>
      <input
        type="text"
        id="korisnik"
        name="korisnik"
        value="<?= htmlspecialchars($korisnik) ?>"
        required
        minlength="5"
        maxlength="15"
        pattern="[A-Za-z0-9_.-]+"
        title="Samo slova, brojke te znakovi _, - i . (5–15 znakova)."
      >
    </div>

    <div class="formrow">
      <label for="lozinka">Lozinka:</label>
      <input type="password" id="lozinka" name="lozinka" autocomplete="new-password">
    </div>

    <div class="formrow">
      <label for="lozinka2">Ponovite lozinku:</label>
      <input type="password" id="lozinka2" name="lozinka2" autocomplete="new-password">
    </div>

    <div class="actions">
      <button class="btn" type="submit">Izmijeni</button>
      <a class="btn2" href="svi_korisnici.php">Odustani</a>
    </div>
  </form>
</div>
<script>
  document.getElementById('nav-korisnici')?.classList.add('active');
  document.getElementById('nav-svi')?.classList.add('active');
</script>

</body>
</html>
