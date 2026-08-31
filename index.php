<?php
require_once __DIR__ . '/db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$ulogiran = !empty($_SESSION['user']);
$isAdmin = $ulogiran && (($_SESSION['uloga'] ?? '') === 'admin');

// Zadnje vijesti (3)
$vijesti = [];
try {
    $stmt = $pdo->query("SELECT id, naslov, sadrzaj, created_at
                         FROM vijesti
                         ORDER BY created_at DESC, id DESC
                         LIMIT 3");
    $vijesti = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $vijesti = [];
}

// Sljedeća utakmica (najbliža buduća) – ako nema, uzmi zadnju odigranu
$sljedeca = null;
$zadnja = null;
try {
    $stmt = $pdo->prepare("SELECT id, datum, vrijeme, protivnik, lokacija, rezultat
                           FROM utakmice
                           WHERE datum >= CURDATE()
                           ORDER BY datum ASC, vrijeme ASC, id ASC
                           LIMIT 1");
    $stmt->execute();
    $sljedeca = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$sljedeca) {
        $stmt2 = $pdo->query("SELECT id, datum, vrijeme, protivnik, lokacija, rezultat
                              FROM utakmice
                              ORDER BY datum DESC, vrijeme DESC, id DESC
                              LIMIT 1");
        $zadnja = $stmt2->fetch(PDO::FETCH_ASSOC);
    }
} catch (Throwable $e) {
    $sljedeca = null;
    $zadnja = null;
}

// Statistika (opcionalno, izgleda)
$stats = ['vijesti' => 0, 'utakmice' => 0, 'igraci' => 0];
try {
    $stats['vijesti'] = (int)$pdo->query("SELECT COUNT(*) FROM vijesti")->fetchColumn();
    $stats['utakmice'] = (int)$pdo->query("SELECT COUNT(*) FROM utakmice")->fetchColumn();
    $stats['igraci'] = (int)$pdo->query("SELECT COUNT(*) FROM igraci")->fetchColumn();
} catch (Throwable $e) {
    // ostavi 0
}

function excerpt(string $text, int $len = 140): string {
    $t = trim(strip_tags($text));
    if (mb_strlen($t) <= $len) return $t;
    return mb_substr($t, 0, $len) . '…';
}
?>
<!doctype html>
<html lang="hr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Početna | KlubHub</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .hero {
      background: linear-gradient(135deg, #0f172a, #1f2937);
      color: #fff;
      border-radius: 16px;
      padding: 28px;
      box-shadow: 0 10px 30px rgba(0,0,0,.15);
    }
    .hero small { opacity:.85; }
    .stat {
      border-radius: 16px;
    }
    .k-card { border-radius: 16px; }
  </style>
</head>
<body>
<?php require_once __DIR__ . '/nav.php'; ?>

<div class="container py-4">

  <!-- HERO -->
  <div class="hero mb-4">
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
      <div>
        <h1 class="mb-2">KlubHub</h1>
        <small>
          Portal sportskog kluba — vijesti, utakmice, igrači i kontakt.
          <?php if ($ulogiran): ?>
            Prijavljeni ste kao <b><?= htmlspecialchars($_SESSION['user'] ?? '') ?></b>.
          <?php else: ?>
            Ako ste admin, prijavite se za CMS.
          <?php endif; ?>
        </small>
      </div>

      <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-light" href="vijesti.php">Vijesti</a>
        <a class="btn btn-light" href="utakmice.php">Utakmice</a>
        <a class="btn btn-light" href="igraci.php">Igrači</a>
        <a class="btn btn-outline-light" href="kontakt.php">Kontakt</a>
        <?php if (!$ulogiran): ?>
          <a class="btn btn-primary" href="login.php">Login</a>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- STATS -->
  <div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
      <div class="card stat shadow-sm">
        <div class="card-body">
          <div class="text-muted">Vijesti</div>
          <div class="fs-3 fw-semibold"><?= (int)$stats['vijesti'] ?></div>
        </div>
      </div>
    </div>
    <div class="col-12 col-md-4">
      <div class="card stat shadow-sm">
        <div class="card-body">
          <div class="text-muted">Utakmice</div>
          <div class="fs-3 fw-semibold"><?= (int)$stats['utakmice'] ?></div>
        </div>
      </div>
    </div>
    <div class="col-12 col-md-4">
      <div class="card stat shadow-sm">
        <div class="card-body">
          <div class="text-muted">Igrači</div>
          <div class="fs-3 fw-semibold"><?= (int)$stats['igraci'] ?></div>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-3">
    <!-- SLJEDEĆA / ZADNJA UTAKMICA -->
    <div class="col-12 col-lg-5">
      <div class="card k-card shadow-sm h-100">
        <div class="card-body">
          <h4 class="mb-3">Utakmica</h4>

          <?php if ($sljedeca): ?>
            <div class="mb-1 text-muted">Sljedeća utakmica</div>
            <div class="fs-5 fw-semibold"><?= htmlspecialchars($sljedeca['protivnik']) ?></div>
            <div class="text-muted">
              <?= htmlspecialchars($sljedeca['datum']) ?> u <?= htmlspecialchars($sljedeca['vrijeme']) ?> ·
              <?= htmlspecialchars($sljedeca['lokacija']) ?>
            </div>
            <?php if (!empty($sljedeca['rezultat'])): ?>
              <div class="mt-2"><span class="badge bg-dark">Rezultat: <?= htmlspecialchars($sljedeca['rezultat']) ?></span></div>
            <?php endif; ?>
            <div class="mt-3">
              <a href="utakmice.php" class="btn btn-outline-primary btn-sm">Sve utakmice</a>
            </div>

          <?php elseif ($zadnja): ?>
            <div class="mb-1 text-muted">Zadnja utakmica</div>
            <div class="fs-5 fw-semibold"><?= htmlspecialchars($zadnja['protivnik']) ?></div>
            <div class="text-muted">
              <?= htmlspecialchars($zadnja['datum']) ?> u <?= htmlspecialchars($zadnja['vrijeme']) ?> ·
              <?= htmlspecialchars($zadnja['lokacija']) ?>
            </div>
            <?php if (!empty($zadnja['rezultat'])): ?>
              <div class="mt-2"><span class="badge bg-success">Rezultat: <?= htmlspecialchars($zadnja['rezultat']) ?></span></div>
            <?php endif; ?>
            <div class="mt-3">
              <a href="utakmice.php" class="btn btn-outline-primary btn-sm">Sve utakmice</a>
            </div>

          <?php else: ?>
            <div class="text-muted">Trenutno nema utakmica za prikaz.</div>
            <div class="mt-3">
              <a href="utakmice.php" class="btn btn-outline-primary btn-sm">Otvori utakmice</a>
            </div>
          <?php endif; ?>

        </div>
      </div>
    </div>

    <!-- ZADNJE VIJESTI -->
    <div class="col-12 col-lg-7">
      <div class="card k-card shadow-sm">
        <div class="card-body">
          <div class="d-flex align-items-center justify-content-between mb-3">
            <h4 class="mb-0">Zadnje vijesti</h4>
            <a href="vijesti.php" class="btn btn-outline-primary btn-sm">Sve vijesti</a>
          </div>

          <?php if (!$vijesti): ?>
            <div class="text-muted">Trenutno nema vijesti.</div>
          <?php else: ?>
            <div class="list-group">
              <?php foreach ($vijesti as $v): ?>
                <a class="list-group-item list-group-item-action"
                   href="vijest.php?id=<?= (int)$v['id'] ?>">
                  <div class="d-flex w-100 justify-content-between">
                    <div class="fw-semibold"><?= htmlspecialchars($v['naslov']) ?></div>
                    <small class="text-muted"><?= htmlspecialchars($v['created_at'] ?? '') ?></small>
                  </div>
                  <div class="text-muted"><?= htmlspecialchars(excerpt($v['sadrzaj'] ?? '', 160)) ?></div>
                </a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

        </div>
      </div>
    </div>

    <!-- ADMIN PREČACI -->
    <?php if ($isAdmin): ?>
      <div class="col-12">
        <div class="card k-card shadow-sm">
          <div class="card-body">
            <h4 class="mb-3">Admin prečaci</h4>
            <div class="d-flex gap-2 flex-wrap">
              <a class="btn btn-outline-secondary" href="admin_vijesti.php">Admin vijesti</a>
              <a class="btn btn-outline-secondary" href="admin_utakmice.php">Admin utakmice</a>
              <a class="btn btn-outline-secondary" href="admin_igraci.php">Admin igrači</a>
              <a class="btn btn-outline-secondary" href="admin_poruke.php">Poruke</a>
              <a class="btn btn-outline-secondary" href="svi_korisnici.php">Korisnici</a>
            </div>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </div>

</div>
<?php require_once __DIR__ . '/footer.php'; ?>

</body>
</html>
