<?php
require_once 'auth.php';
require_once 'db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: svi_korisnici.php');
    exit;
}

$postedToken = $_POST['csrf_token'] ?? '';
if (!$postedToken || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $postedToken)) {
    header('Location: svi_korisnici.php?poruka=greska');
    exit;
}

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    header('Location: svi_korisnici.php?poruka=greska');
    exit;
}

if (!empty($_SESSION['user_id']) && (int)$_SESSION['user_id'] === $id) {
    header('Location: svi_korisnici.php?poruka=zabranjeno');
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM korisnici WHERE id = ?");
    $stmt->execute([$id]);

    header('Location: svi_korisnici.php?poruka=obrisan');
    exit;
} catch (Exception $e) {
    header('Location: svi_korisnici.php?poruka=greska');
    exit;
}
