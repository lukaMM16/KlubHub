<?php
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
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

$errors = [];
$ime = '';
$email = '';
$poruka = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Neispravan sigurnosni token. Osvježi stranicu i pokušaj ponovno.';
    }

    $ime = trim($_POST['ime'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $poruka = trim($_POST['poruka'] ?? '');

    // PHP validacija (server-side)
    if ($ime === '' || mb_strlen($ime) < 2 || mb_strlen($ime) > 100) {
        $errors[] = 'Ime je obavezno (2–100 znakova).';
    }
    if ($email === '' || mb_strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Unesi ispravnu e-mail adresu.';
    }
    if ($poruka === '' || mb_strlen($poruka) < 10) {
        $errors[] = 'Poruka je obavezna (minimalno 10 znakova).';
    }

    if (empty($errors)) {
       try {
    $stmt = $pdo->prepare(
    "INSERT INTO poruke (ime, email, poruka)
     VALUES (?, ?, ?)"
    );
    $stmt->execute([$ime, $email, $poruka]);


    unset($_SESSION['csrf_token']); // opcionalno

    flash_set('success', 'Poruka je uspješno poslana. Hvala!');
    header('Location: kontakt.php');
    exit;
} catch (PDOException $e) {
    $errors[] = 'Došlo je do greške pri slanju poruke. Pokušaj ponovno.';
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
    <title>Kontakt | KlubHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<?php require_once __DIR__ . '/nav.php'; ?>

<div class="container py-4">
    <h1 class="mb-4">Kontakt</h1>

    <?php if ($successMsg): ?>
        <div class="alert alert-success"><?= htmlspecialchars($successMsg) ?></div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <strong>Provjeri unos:</strong>
            <ul class="mb-0">
                <?php foreach ($errors as $err): ?>
                    <li><?= htmlspecialchars($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="post" action="kontakt.php" id="kontaktForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">

                <div class="mb-3">
                    <label class="form-label">Ime i prezime</label>
                    <input type="text" name="ime" class="form-control" maxlength="100" required
                           value="<?= htmlspecialchars($ime) ?>">
                    <div class="form-text">Minimalno 2 znaka.</div>
                </div>

                <div class="mb-3">
                    <label class="form-label">E-mail</label>
                    <input type="email" name="email" class="form-control" maxlength="190" required
                           value="<?= htmlspecialchars($email) ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Poruka</label>
                    <textarea name="poruka" class="form-control" rows="6" required><?= htmlspecialchars($poruka) ?></textarea>
                    <div class="form-text">Minimalno 10 znakova.</div>
                </div>

                <button type="submit" class="btn btn-primary">Pošalji</button>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>

<!-- JS validacija (client-side) --> 
<script>
document.getElementById('kontaktForm')?.addEventListener('submit', function (e) {
    const ime = this.querySelector('[name="ime"]');
    const email = this.querySelector('[name="email"]');
    const poruka = this.querySelector('[name="poruka"]');

    let errors = [];

    if (!ime.value.trim() || ime.value.trim().length < 2) {
        errors.push('Ime mora imati najmanje 2 znaka.');
    }

    // jednostavna provjera e-maila
    if (!email.value.trim() || !email.value.includes('@')) {
        errors.push('Unesite ispravnu e-mail adresu.');
    }

    if (!poruka.value.trim() || poruka.value.trim().length < 10) {
        errors.push('Poruka mora imati najmanje 10 znakova.');
    }

    if (errors.length > 0) {
        e.preventDefault();
        alert(errors.join('\n'));
    }
});
</script>

</body>
</html>
