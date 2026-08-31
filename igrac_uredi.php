<?php
// igrac_uredi.php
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

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    flash_set('error', 'Neispravan ID igrača.');
    header('Location: admin_igraci.php');
    exit;
}

// Dohvati igrača
$stmt = $pdo->prepare("SELECT id, ime, pozicija, broj FROM igraci WHERE id = ?");
$stmt->execute([$id]);
$igrac = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$igrac) {
    flash_set('error', 'Igrač ne postoji.');
    header('Location: admin_igraci.php');
    exit;
}

$errors = [];
$ime = $igrac['ime'] ?? '';
$pozicija = $igrac['pozicija'] ?? '';
$broj = (string)($igrac['broj'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Neispravan sigurnosni token. Osvježi stranicu i pokušaj ponovno.';
    }

    $ime = trim($_POST['ime'] ?? '');
    $pozicija = trim($_POST['pozicija'] ?? '');
    $broj = trim($_POST['broj'] ?? '');

    // Validacija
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
            $upd = $pdo->prepare("UPDATE igraci SET ime = ?, pozicija = ?, broj = ? WHERE id = ?");
            $upd->execute([$ime, $pozicija, (int)$broj, $id]);

            unset($_SESSION['csrf_token']);
            flash_set('success', 'Igrač je uspješno ažuriran.');
            header('Location: admin_igraci.php');
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Greška pri spremanju.';
        }
    }
}

$successMsg = flash_get('success'); // (ne moraš imati ovdje, ali ostavljeno ako koristiš)
$errorMsg = flash_get('error');
?>
<!doctype html>
<html lang="hr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Uredi igrača | KlubHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<?php require_once __DIR__ . '/nav.php'; ?>

<div class="container py-4">
    <h1 class="mb-4">Uredi igrača</h1>

    <?php if ($errorMsg): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($errorMsg) ?></div>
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
            <form method="post" action="igrac_uredi.php?id=<?= (int)$id ?>" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">

                <div class="mb-3">
                    <label class="form-label">Ime</label>
                    <input type="text" name="ime" class="form-control" required maxlength="100"
                           value="<?= htmlspecialchars($ime) ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Pozicija</label>
                    <input type="text" name="pozicija" class="form-control" required maxlength="50"
                           value="<?= htmlspecialchars($pozicija) ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Broj</label>
                    <input type="number" name="broj" class="form-control" required min="0" max="99"
                           value="<?= htmlspecialchars($broj) ?>">
                </div>

                <button type="submit" class="btn btn-primary">Spremi</button>
                <a href="admin_igraci.php" class="btn btn-link">Odustani</a>
            </form>
        </div>
    </div>
</div>

</body>
</html>
