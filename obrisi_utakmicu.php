<?php
require_once 'auth.php';
require_once 'db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin_utakmice.php');
    exit;
}

// CSRF
$postedToken = $_POST['csrf_token'] ?? '';
if (!$postedToken || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $postedToken)) {
    header('Location: admin_utakmice.php?poruka=greska');
    exit;
}

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    header('Location: admin_utakmice.php?poruka=greska');
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM utakmice WHERE id = ?");
    $stmt->execute([$id]);

    header('Location: admin_utakmice.php?poruka=obrisano');
    exit;
} catch (Exception $e) {
    header('Location: admin_utakmice.php?poruka=greska');
    exit;
}
