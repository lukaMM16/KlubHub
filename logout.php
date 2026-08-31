<?php session_start();

// Obriši sve varijable
$_SESSION = [];

// Ako se session koristi preko cookie-ja, obriši i cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Uništi session
session_destroy();

header('Location: login.php');
exit;
