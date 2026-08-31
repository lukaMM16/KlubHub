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

$errors = [];
$ime = '';
$pozicija = '';
$broj = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Neispravan sigurnosni token. Osvježi stranicu i pokušaj ponovno.';
    }

    $ime = trim($_POST['ime'] ?? '');
    $pozicija = trim($_POST['pozicija'] ?? '');
    $broj = trim($_POST['broj'] ?? '');

    // PHP validacija
    if ($ime === '' || mb_strlen($ime) < 2 || mb_strlen($ime) > 100) {
        $errors[] = 'Ime je obavezno (2–100 znakova).';
    }
    if ($pozicija === '' || mb_strlen($pozicija) < 2 || mb_strlen($pozicija) > 50) {
        $errors[] = 'Pozicija je obavezna (2–50 znakova).';
    }
    if ($broj === '' || !ctype_digit($broj) || (int)$broj < 0 || (int)$broj > 99) {
        $errors[] = 'Broj mora biti između 0 i 99.';
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO igraci (ime, pozicija, broj) VALUES (?, ?, ?)");
            $stmt->execute([$ime, $pozicija, (int)$broj]);

            unset($_SESSION['csrf_token']);
            flash_set('success', 'Igrač je uspješno dodan.');
            header('Location: admin_igraci.php');
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Greška pri spremanju.';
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
    <title>Novi igrač | KlubHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<?php require_once __DIR__ . '/nav.php'; ?>

<div class="container py-4">
    <h1 class="mb-4">Novi igrač</h1>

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
            <form method="post" action="igrac_novi.php" id="igracForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">

                <div class="mb-3">
                    <label class="form-label">Ime</label>
                    <input type="text" name="ime" class="form-control" maxlength="100" required
                           value="<?= htmlspecialchars($ime) ?>">
                    <div class="form-text">2–100 znakova.</div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Pozicija</label>
                    <input type="text" name="pozicija" class="form-control" maxlength="50" required
                           value="<?= htmlspecialchars($pozicija) ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Broj</label>
                    <input type="number" name="broj" class="form-control" min="0" max="99" required
                           value="<?= htmlspecialchars($broj) ?>">
                </div>

                <button type="submit" class="btn btn-primary">Spremi</button>
                <a href="admin_igraci.php" class="btn btn-link">Odustani</a>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>

<!-- JS validacija -->
<script>
document.getElementById('igracForm')?.addEventListener('submit', function (e) {
    const ime = this.querySelector('[name="ime"]');
    const pozicija = this.querySelector('[name="pozicija"]');
    const broj = this.querySelector('[name="broj"]');

    let errors = [];

    if (!ime.value.trim() || ime.value.trim().length < 2) {
        errors.push('Ime mora imati najmanje 2 znaka.');
    }

    if (!pozicija.value.trim() || pozicija.value.trim().length < 2) {
        errors.push('Pozicija mora imati najmanje 2 znaka.');
    }

    const brojVal = broj.value.trim();
    const brojInt = parseInt(brojVal, 10);

    if (brojVal === '' || Number.isNaN(brojInt) || brojInt < 0 || brojInt > 99) {
        errors.push('Broj mora biti između 0 i 99.');
    }

    if (errors.length > 0) {
        e.preventDefault();
        alert(errors.join('\n'));
    }
});
</script>

</body>
</html>
