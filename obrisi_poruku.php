<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function csrf_verify(?string $token): bool {
    return isset($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}
function flash_set(string $key, string $msg): void {
    $_SESSION['flash'][$key] = $msg;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin_poruke.php');
    exit;
}

if (!csrf_verify($_POST['csrf_token'] ?? null)) {
    flash_set('error', 'Neispravan sigurnosni token.');
    header('Location: admin_poruke.php');
    exit;
}

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    flash_set('error', 'Neispravan ID poruke.');
    header('Location: admin_poruke.php');
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM poruke WHERE id = ?");
    $stmt->execute([$id]);

    if ($stmt->rowCount() > 0) {
        flash_set('success', 'Poruka je obrisana.');
    } else {
        flash_set('error', 'Poruka ne postoji ili je već obrisana.');
    }
} catch (PDOException $e) {
    flash_set('error', 'Greška pri brisanju poruke.');
}

header('Location: admin_poruke.php');
exit;
