<?php
require_once __DIR__ . '/db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$q = trim($_GET['q'] ?? '');
$poz = trim($_GET['poz'] ?? '');
$sort = $_GET['sort'] ?? 'broj'; // broj | ime

$where = [];
$params = [];

// pretraga po imenu
if ($q !== '') {
    $where[] = "ime LIKE ?";
    $params[] = '%' . $q . '%';
}

// filter po poziciji
if ($poz !== '') {
    $where[] = "pozicija = ?";
    $params[] = $poz;
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$orderSql = "ORDER BY broj ASC, ime ASC";
if ($sort === 'ime') {
    $orderSql = "ORDER BY ime ASC, broj ASC";
}

// Dohvati jedinstvene pozicije za dropdown
$pozicije = [];
try {
    $stmt = $pdo->query("SELECT DISTINCT pozicija FROM igraci WHERE pozicija IS NOT NULL AND pozicija <> '' ORDER BY pozicija ASC");
    $pozicije = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Throwable $e) {
    $pozicije = [];
}

// Dohvati igrače
$igraci = [];
try {
    $stmt = $pdo->prepare("SELECT id, ime, pozicija, broj FROM igraci $whereSql $orderSql");
    $stmt->execute($params);
    $igraci = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $igraci = [];
}
?>
<!doctype html>
<html lang="hr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Igrači | KlubHub</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .k-card{ border-radius:16px; }
    .hero{
      border-radius:16px;
      background: linear-gradient(135deg, #0f172a, #1f2937);
      color:#fff;
      padding:22px;
      box-shadow: 0 10px 30px rgba(0,0,0,.12);
    }
    .hero small{opacity:.85;}
  </style>
</head>
<body>
<?php require_once __DIR__ . '/nav.php'; ?>

<div class="container py-4">
  <div class="hero mb-4">
    <h1 class="mb-1">Igrači</h1>
    <small>Popis igrača kluba s osnovnim informacijama.</small>
  </div>

  <!-- Filteri -->
  <div class="card k-card shadow-sm mb-3">
    <div class="card-body">
      <form method="get" class="row g-2 align-items-end">
        <div class="col-12 col-md-5">
          <label class="form-label">Pretraga (ime)</label>
          <input type="text" name="q" class="form-control" value="<?= htmlspecialchars($q) ?>" placeholder="Npr. Ivan">
        </div>

        <div class="col-12 col-md-4">
          <label class="form-label">Pozicija</label>
          <select name="poz" class="form-select">
            <option value="">Sve pozicije</option>
            <?php foreach ($pozicije as $p): ?>
              <option value="<?= htmlspecialchars($p) ?>" <?= $poz === $p ? 'selected' : '' ?>>
                <?= htmlspecialchars($p) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-12 col-md-3">
          <label class="form-label">Sortiranje</label>
          <select name="sort" class="form-select">
            <option value="broj" <?= $sort==='broj' ? 'selected' : '' ?>>Po broju</option>
            <option value="ime"  <?= $sort==='ime'  ? 'selected' : '' ?>>Po imenu</option>
          </select>
        </div>

        <div class="col-12 d-flex gap-2 mt-2">
          <button class="btn btn-primary">Primijeni</button>
          <a class="btn btn-outline-secondary" href="igraci.php">Reset</a>
        </div>
      </form>
    </div>
  </div>

  <!-- Lista -->
  <?php if (!$igraci): ?>
    <div class="alert alert-info mb-0">Trenutno nema igrača za prikaz.</div>
  <?php else: ?>
    <div class="row g-3">
      <?php foreach ($igraci as $i): ?>
        <div class="col-12 col-md-6 col-lg-4">
          <div class="card k-card shadow-sm h-100">
            <div class="card-body">
              <div class="d-flex align-items-start justify-content-between">
                <div>
                  <div class="fs-5 fw-semibold"><?= htmlspecialchars($i['ime']) ?></div>
                  <div class="text-muted"><?= htmlspecialchars($i['pozicija']) ?></div>
                </div>
                <span class="badge bg-dark">#<?= htmlspecialchars($i['broj']) ?></span>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

</div>
<?php require_once __DIR__ . '/footer.php'; ?>

</body>
</html>
