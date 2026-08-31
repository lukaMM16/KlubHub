<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

if (session_status() !== PHP_SESSION_ACTIVE) session_start();

/** CSRF **/
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
/** Flash **/
function flash_get(string $key): ?string {
    if (!isset($_SESSION['flash'][$key])) return null;
    $msg = $_SESSION['flash'][$key];
    unset($_SESSION['flash'][$key]);
    return $msg;
}

$successMsg = flash_get('success');
$errorMsg   = flash_get('error');

$stmt = $pdo->query("SELECT id, datum, vrijeme, protivnik, lokacija, rezultat
                     FROM utakmice
                     ORDER BY datum DESC, vrijeme DESC, id DESC");
$utakmice = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="hr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin | Utakmice</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<?php require_once __DIR__ . '/nav.php'; ?>

<div class="container py-4">
  <div class="d-flex align-items-center justify-content-between mb-3">
    <h1 class="mb-0">Utakmice</h1>
    <a href="nova_utakmica.php" class="btn btn-primary">+ Nova utakmica</a>
  </div>

  <?php if ($successMsg): ?><div class="alert alert-success"><?= htmlspecialchars($successMsg) ?></div><?php endif; ?>
  <?php if ($errorMsg): ?><div class="alert alert-danger"><?= htmlspecialchars($errorMsg) ?></div><?php endif; ?>

  <div class="card shadow-sm">
    <div class="card-body">
      <?php if (!$utakmice): ?>
        <p class="mb-0">Trenutno nema utakmica.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table align-middle">
            <thead>
              <tr>
                <th>Datum</th>
                <th>Vrijeme</th>
                <th>Protivnik</th>
                <th>Lokacija</th>
                <th>Rezultat</th>
                <th style="width:220px;" class="text-end">Radnje</th>
              </tr>
            </thead>
            <tbody>
            <?php foreach ($utakmice as $u): ?>
              <tr>
                <td><?= htmlspecialchars($u['datum']) ?></td>
                <td><?= htmlspecialchars($u['vrijeme']) ?></td>
                <td class="fw-semibold"><?= htmlspecialchars($u['protivnik']) ?></td>
                <td><?= htmlspecialchars($u['lokacija']) ?></td>
                <td><?= htmlspecialchars($u['rezultat'] ?? '') ?></td>
                <td class="text-end">
                  <a href="uredi_utakmicu.php?id=<?= (int)$u['id'] ?>" class="btn btn-sm btn-outline-secondary">Uredi</a>

                  <button type="button"
                          class="btn btn-sm btn-outline-danger"
                          data-bs-toggle="modal"
                          data-bs-target="#confirmDeleteModal"
                          data-id="<?= (int)$u['id'] ?>"
                          data-name="<?= htmlspecialchars($u['protivnik'], ENT_QUOTES) ?>">
                    Obriši
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Modal -->
<div class="modal fade" id="confirmDeleteModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Potvrda brisanja</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zatvori"></button>
      </div>
      <div class="modal-body">
        Jeste li sigurni da želite obrisati utakmicu protiv: <strong id="delMatchName"></strong>?
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Odustani</button>
        <form method="post" action="obrisi_utakmicu.php" class="d-inline">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
          <input type="hidden" name="id" id="deleteIdInput" value="">
          <button type="submit" class="btn btn-danger">Obriši</button>
        </form>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  const modal = document.getElementById('confirmDeleteModal');
  modal.addEventListener('show.bs.modal', (event) => {
    const button = event.relatedTarget;
    document.getElementById('deleteIdInput').value = button.getAttribute('data-id');
    document.getElementById('delMatchName').textContent = button.getAttribute('data-name') || '';
  });
</script>

</body>
</html>
