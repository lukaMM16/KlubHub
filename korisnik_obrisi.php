<?php
require_once __DIR__ . '/auth.php'; // admin-only
require_once __DIR__ . '/db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function flash_set(string $key, string $msg): void {
    $_SESSION['flash'][$key] = $msg;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: svi_korisnici.php');
    exit;
}

$posted = $_POST['csrf_token'] ?? '';
if (!$posted || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $posted)) {
    flash_set('error', 'CSRF token nije ispravan.');
    header('Location: svi_korisnici.php');
    exit;
}

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    flash_set('error', 'Neispravan ID korisnika.');
    header('Location: svi_korisnici.php');
    exit;
}

// sigurnost: ne brisi samog sebe
$myId = (int)($_SESSION['user_id'] ?? 0);
if ($id === $myId) {
    flash_set('error', 'Ne možete obrisati vlastiti račun dok ste prijavljeni.');
    header('Location: svi_korisnici.php');
    exit;
}

try {
    // (Opcionalno) Ako imaš povezane tablice s user_id, ovdje bi se radilo SET NULL / brisanje vezanih redova.
    $stmt = $pdo->prepare("DELETE FROM korisnici WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);

    if ($stmt->rowCount() === 1) {
        flash_set('success', 'Korisnik je obrisan.');
    } else {
        flash_set('error', 'Korisnik nije pronađen (možda je već obrisan).');
    }

    header('Location: svi_korisnici.php');
    exit;

} catch (PDOException $e) {
    // Ako DELETE pukne radi foreign key-a, dobit ćeš grešku ovdje
    flash_set('error', 'Ne mogu obrisati korisnika (moguća povezanost s drugim podacima).');
    header('Location: svi_korisnici.php');
    exit;
}
