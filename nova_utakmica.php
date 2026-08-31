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

$errors = [];
$datum = '';
$vrijeme = '';
$protivnik = '';
$lokacija = '';
$rezultat = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Neispravan sigurnosni token. Osvježi stranicu i pokušaj ponovno.';
    }

    $datum = trim($_POST['datum'] ?? '');
    $vrijeme = trim($_POST['vrijeme'] ?? '');
    $protivnik = trim($_POST['protivnik'] ?? '');
    $lokacija = trim($_POST['lokacija'] ?? '');
    $rezultat = trim($_POST['rezultat'] ?? '');

    // PHP validacija
    if ($datum === '') {
        $errors[] = 'Datum je obavezan.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $datum)) {
        $errors[] = 'Datum mora biti u formatu YYYY-MM-DD.';
    }

    if ($vrijeme === '') {
        $errors[] = 'Vrijeme je obavezno.';
    } elseif (!preg_match('/^\d{2}:\d{2}$/', $vrijeme)) {
        $errors[] = 'Vrijeme mora biti u formatu HH:MM.';
    }

    if ($protivnik === '' || mb_strlen($protivnik) < 2 || mb_strlen($protivnik) > 120) {
        $errors[] = 'Protivnik je obavezan (2–120 znakova).';
    }

    if ($lokacija === '' || mb_strlen($lokacija) < 2 || mb_strlen($lokacija) > 120) {
        $errors[] = 'Lokacija je obavezna (2–120 znakova).';
    }

    if ($rezultat !== '' && mb_strlen($rezultat) > 30) {
        $errors[] = 'Rezultat može imati najviše 30 znakova.';
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO utakmice (datum, vrijeme, protivnik, lokacija, rezultat) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$datum, $vrijeme, $protivnik, $lokacija, $rezultat !== '' ? $rezultat : null]);

            unset($_SESSION['csrf_token']);
            flash_set('success', 'Utakmica je uspješno dodana.');
            header('Location: admin_utakmice.php');
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Greška pri spremanju.';
        }
    }
}
?>
<!doctype html>
<html lang="hr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nova utakmica | KlubHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<?php require_once __DIR__ . '/nav.php'; ?>

<div class="container py-4">
    <h1 class="mb-4">Nova utakmica</h1>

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
            <form method="post" action="nova_utakmica.php" id="utakmicaForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">

                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label">Datum</label>
                        <input type="date" name="datum" class="form-control" required
                               value="<?= htmlspecialchars($datum) ?>">
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label">Vrijeme</label>
                        <input type="time" name="vrijeme" class="form-control" required
                               value="<?= htmlspecialchars($vrijeme) ?>">
                    </div>

                    <div class="col-12">
                        <label class="form-label">Protivnik</label>
                        <input type="text" name="protivnik" class="form-control" maxlength="120" required
                               value="<?= htmlspecialchars($protivnik) ?>">
                    </div>

                    <div class="col-12">
                        <label class="form-label">Lokacija</label>
                        <input type="text" name="lokacija" class="form-control" maxlength="120" required
                               value="<?= htmlspecialchars($lokacija) ?>">
                    </div>

                    <div class="col-12">
                        <label class="form-label">Rezultat (opcionalno)</label>
                        <input type="text" name="rezultat" class="form-control" maxlength="30"
                               placeholder="npr. 3:1"
                               value="<?= htmlspecialchars($rezultat) ?>">
                    </div>
                </div>

                <div class="mt-3">
                    <button type="submit" class="btn btn-primary">Spremi</button>
                    <a href="admin_utakmice.php" class="btn btn-link">Odustani</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>

<!-- JS validacija -->
<script>
document.getElementById('utakmicaForm')?.addEventListener('submit', function (e) {
    const datum = this.querySelector('[name="datum"]');
    const vrijeme = this.querySelector('[name="vrijeme"]');
    const protivnik = this.querySelector('[name="protivnik"]');
    const lokacija = this.querySelector('[name="lokacija"]');
    const rezultat = this.querySelector('[name="rezultat"]');

    let errors = [];

    if (!datum.value) errors.push('Datum je obavezan.');
    if (!vrijeme.value) errors.push('Vrijeme je obavezno.');

    if (!protivnik.value.trim() || protivnik.value.trim().length < 2) {
        errors.push('Protivnik mora imati najmanje 2 znaka.');
    }

    if (!lokacija.value.trim() || lokacija.value.trim().length < 2) {
        errors.push('Lokacija mora imati najmanje 2 znaka.');
    }

    if (rezultat.value.trim().length > 30) {
        errors.push('Rezultat može imati najviše 30 znakova.');
    }

    if (errors.length > 0) {
        e.preventDefault();
        alert(errors.join('\n'));
    }
});
</script>

</body>
</html>
