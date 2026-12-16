<?php
session_start();
require_once __DIR__ . '/db.php';

$errors = [];
$korisnik = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $korisnik = trim($_POST['korisnik'] ?? '');
    $lozinka  = $_POST['lozinka'] ?? '';

    if ($korisnik === '' || $lozinka === '') {
        $errors[] = 'Unesite korisničko ime i lozinku.';
    } else {
        $stmt = $pdo->prepare('SELECT id, korisnik, lozinka, uloga FROM korisnici WHERE korisnik = ? LIMIT 1');
        $stmt->execute([$korisnik]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row || !password_verify($lozinka, $row['lozinka'])) {
            $errors[] = 'Neispravno korisničko ime ili lozinka.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user'] = $row['korisnik'];
            $_SESSION['user_id'] = (int)$row['id'];
            $_SESSION['uloga'] = $row['uloga'];
            $_SESSION['login_time'] = time();

            // last_login (ako postoji stupac)
            try {
                $pdo->prepare("UPDATE korisnici SET zadnja_prijava = NOW() WHERE id = ?")
                  ->execute([(int)$row['id']]);

            } catch (Throwable $e) {}

            header('Location: index.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="hr">
<head>
<meta charset="UTF-8">
<title>Prijava | KlubHub</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<style>
body{
    min-height:100vh;
    margin:0;
    font-family: Inter, Segoe UI, Arial, sans-serif;
    background: linear-gradient(135deg,#5b6ee1,#3f51b5);
    display:flex;
    align-items:center;
    justify-content:center;
}

.login-wrap{
    width:100%;
    max-width:460px;
    padding:20px;
}

.login-card{
    background:#fff;
    border-radius:18px;
    padding:30px;
    box-shadow:0 18px 45px rgba(0,0,0,.25);
}

.brand{
    text-align:center;
    font-size:28px;
    font-weight:900;
    margin:0;
}

.subtitle{
    text-align:center;
    color:#6b7280;
    font-size:14px;
    margin-top:6px;
    margin-bottom:22px;
}

label{
    font-weight:700;
    font-size:13.5px;
    margin-top:12px;
    display:block;
    color:#111827;
}

input{
    width:100%;
    padding:12px;
    margin-top:6px;
    border-radius:12px;
    border:1px solid #d1d5db;
    font-size:15px;
}

input:focus{
    outline:none;
    border-color:#5b6ee1;
    box-shadow:0 0 0 4px rgba(91,110,225,.18);
}

button{
    width:100%;
    margin-top:18px;
    padding:12px;
    background:#5b6ee1;
    color:#fff;
    border:0;
    border-radius:12px;
    font-size:15px;
    font-weight:800;
    cursor:pointer;
}

button:hover{
    background:#4a5bd6;
}

.alert{
    background:#fff5f5;
    border:1px solid #fecaca;
    color:#b91c1c;
    border-radius:12px;
    padding:12px 14px;
    font-size:14px;
    margin-bottom:16px;
}

.alert ul{
    margin:0;
    padding-left:18px;
}

.small-note{
    text-align:center;
    font-size:12.5px;
    color:#6b7280;
    margin-top:14px;
}
</style>
</head>

<body>
<div class="login-wrap">
    <div class="login-card">
        <h1 class="brand">KlubHub</h1>
        <div class="subtitle">Portal sportskog kluba</div>

        <?php if (!empty($errors)): ?>
            <div class="alert">
                <ul>
                <?php foreach ($errors as $e): ?>
                    <li><?= htmlspecialchars($e) ?></li>
                <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" novalidate>
            <label>Korisničko ime</label>
            <input type="text" name="korisnik" required value="<?= htmlspecialchars($korisnik) ?>">

            <label>Lozinka</label>
            <input type="password" name="lozinka" required>

            <button type="submit">Prijavi se</button>
        </form>

        <div class="small-note">
            Ako nemaš račun, obrati se administratoru.
        </div>
    </div>
</div>
</body>
</html>
