<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/**
 * 1️ Ako korisnik NIJE ulogiran → login
 */
if (empty($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

/**
 * 2️ Ako je ulogiran, ali NIJE admin → 403 stranica
 */
if (($_SESSION['uloga'] ?? '') !== 'admin') {
    header('Location: 403.php');
    exit;
}
