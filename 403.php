<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
http_response_code(403);
?>
<!doctype html>
<html lang="hr">
<head>
    <meta charset="utf-8">
    <title>403 – Zabranjen pristup</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<?php require_once __DIR__ . '/nav.php'; ?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-6">
            <div class="card shadow-sm text-center">
                <div class="card-body py-5">
                    <h1 class="display-6 text-danger mb-3">⛔ 403</h1>
                    <h4 class="mb-3">Zabranjen pristup</h4>
                    <p class="text-muted mb-4">
                        Nemate ovlasti za pristup ovoj stranici.
                    </p>

                    <div class="d-flex justify-content-center gap-2">
                        <a href="index.php" class="btn btn-primary">Početna</a>
                        <?php if (empty($_SESSION['user'])): ?>
                            <a href="login.php" class="btn btn-outline-secondary">Login</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>

</body>
</html>
