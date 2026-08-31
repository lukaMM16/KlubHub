<?php
require_once 'auth.php';
require_once 'db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$errors = [];
$validPassword = false;
$validPasswordRepeat = false;

/* CSRF */
function getCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
$csrfToken = getCsrfToken();

$korisnik = '';
$lozinka = '';
$lozinka2 = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $postedToken = $_POST['csrf_token'] ?? '';
    if (!$postedToken || !hash_equals($_SESSION['csrf_token'], $postedToken)) {
        $errors[] = 'Sigurnosna pogreška. Pokušajte ponovno.';
    }

    $korisnik = trim($_POST['korisnik'] ?? '');
    $lozinka  = $_POST['lozinka'] ?? '';
    $lozinka2 = $_POST['lozinka2'] ?? '';

    /* korisničko ime */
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
            $errors[] = 'Korisničko ime ne smije sadržavati više od 4 brojke.';
        }
    }

    /* lozinka */
    if ($lozinka === '') {
        $errors[] = 'Lozinka je obvezna.';
    } else {
        if (!preg_match('/^[A-Za-z0-9_]+$/', $lozinka)) {
            $errors[] = 'Lozinka smije sadržavati samo slova, brojke te znak _.';
        } elseif (strlen($lozinka) < 6) {
            $errors[] = 'Lozinka mora sadržavati najmanje 6 znakova.';
        } elseif (strlen($lozinka) > 128) {
            $errors[] = 'Lozinka je preduga.';
        } else {
            $validPassword = true;
        }
    }

    /* potvrda lozinke */
    if ($lozinka2 === '') {
        $errors[] = 'Potvrda lozinke je obvezna.';
    } elseif ($lozinka !== $lozinka2) {
        $errors[] = 'Lozinke se ne podudaraju.';
    } else {
        $validPasswordRepeat = true;
    }

    /* spremanje */
    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM korisnici WHERE korisnik = ?');
        $stmt->execute([$korisnik]);

        if ($stmt->fetchColumn() > 0) {
            $errors[] = 'Korisnik već postoji u bazi.';
        } else {
            $hash = password_hash($lozinka, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare(
                'INSERT INTO korisnici (korisnik, lozinka, uloga) VALUES (:korisnik, :lozinka, "user")'
            );
            $stmt->execute([
                ':korisnik' => $korisnik,
                ':lozinka'  => $hash
            ]);

            header('Location: novi_korisnik.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="hr">
<head>
<meta charset="UTF-8">
<title>Novi korisnik | KlubHub</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<style>
body{
    margin:0;
    font-family: Inter, Segoe UI, Arial, sans-serif;
    background:#f4f6fb;
}

/* centriranje */
.page-center{
    min-height: calc(100vh - 120px);
    display:flex;
    align-items:center;
    justify-content:center;
    padding:20px;
}

.card{
    background:#fff;
    width:100%;
    max-width:440px;
    padding:28px 30px;
    border-radius:18px;
    box-shadow:0 18px 45px rgba(0,0,0,.18);
}

.card h2{
    margin-top:0;
    margin-bottom:18px;
    font-size:24px;
}

label{
    display:block;
    margin-top:14px;
    font-weight:700;
    font-size:13.5px;
}

input{
    width:100%;
    padding:11px 12px;
    margin-top:6px;
    border:1px solid #d1d5db;
    border-radius:10px;
    font-size:14.5px;
}

input:focus{
    outline:none;
    border-color:#6c63ff;
    box-shadow:0 0 0 4px rgba(108,99,255,.18);
}

.card button{

    margin-top:20px;
    width:100%;
    padding:12px;
    background:#6c63ff;
    color:#fff;
    border:0;
    border-radius:12px;
    cursor:pointer;
    font-size:15px;
    font-weight:800;
}

button:hover{ background:#5b52f0; }

.alert{
    padding:12px 14px;
    margin-bottom:14px;
    border-radius:12px;
    font-size:14px;
}

.alert-danger{
    background:#fdecea;
    border:1px solid #f5c2c7;
    color:#b02a37;
}
</style>
</head>

<body>

<?php require_once 'nav.php'; ?>

<div class="page-center">
  <div class="card">
    <h2>Novi korisnik</h2>

    <div id="jsErrors" class="alert alert-danger" style="display:none;"></div>

    <?php if ($errors): ?>
      <div id="phpErrors" class="alert alert-danger">
        <strong>Pogreške:</strong>
        <ul>
          <?php foreach ($errors as $e): ?>
            <li><?= htmlspecialchars($e) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="post" id="registerForm" novalidate>
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

      <label for="korisnik">Korisničko ime</label>
      <input type="text" id="korisnik" name="korisnik"
             value="<?= htmlspecialchars($korisnik) ?>"
             required minlength="5" maxlength="15"
             pattern="[A-Za-z0-9_.-]+">

      <label for="lozinka">Lozinka</label>
      <input type="password" id="lozinka" name="lozinka"
             required minlength="6" maxlength="128"
             pattern="[A-Za-z0-9_]+"
             value="<?= $validPassword ? htmlspecialchars($lozinka) : '' ?>">

      <label for="lozinka2">Ponovite lozinku</label>
      <input type="password" id="lozinka2" name="lozinka2"
             required minlength="6" maxlength="128"
             value="<?= $validPasswordRepeat ? htmlspecialchars($lozinka2) : '' ?>">

      <button type="submit">Kreiraj korisnika</button>
    </form>
  </div>
</div>

<script>
document.getElementById('registerForm').addEventListener('submit', function (e) {
  const korisnik = document.getElementById('korisnik').value.trim();
  const lozinka  = document.getElementById('lozinka').value;
  const lozinka2 = document.getElementById('lozinka2').value;

  const errors = [];

  if (!/^[A-Za-z0-9_.-]+$/.test(korisnik)) {
    errors.push('Korisničko ime smije sadržavati samo slova, brojke te znakove _, - i .');
  }
  if (korisnik.length < 5) errors.push('Korisničko ime mora sadržavati najmanje 5 znakova.');
  if (korisnik.length > 15) errors.push('Korisničko ime smije imati najviše 15 znakova.');

  const digits = korisnik.match(/[0-9]/g);
  if (digits && digits.length >= 5) {
    errors.push('Korisničko ime ne smije sadržavati više od 4 brojke.');
  }

  if (!/^[A-Za-z0-9_]+$/.test(lozinka)) errors.push('Lozinka smije sadržavati samo slova, brojke te znak _.');
  if (lozinka.length < 6) errors.push('Lozinka mora imati najmanje 6 znakova.');
  if (lozinka !== lozinka2) errors.push('Lozinke se ne podudaraju.');

  const jsBox = document.getElementById('jsErrors');
  const phpBox = document.getElementById('phpErrors');

  if (errors.length > 0) {
    e.preventDefault();
    if (phpBox) phpBox.style.display = 'none';
    jsBox.style.display = 'block';
    jsBox.innerHTML = '<strong>Pogreške:</strong><ul>' +
      errors.map(m => '<li>' + m + '</li>').join('') + '</ul>';
  }
});
</script>

</body>
</html> 