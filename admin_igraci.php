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

$stmt = $pdo->query("SELECT id, ime, pozicija, broj FROM igraci ORDER BY broj ASC, ime ASC, id ASC");
$igraci = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="hr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin | Igrači</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<?php require_once __DIR__ . '/nav.php'; ?>

<div class="container py-4">
  <div class="d-flex align-items-center justify-content-between mb-3">
    <h1 class="mb-0">Igrači</h1>
    <a href="igrac_novi.php" class="btn btn-primary">+ Novi igrač</a>
  </div>

  <?php if ($successMsg): ?><div class="alert alert-success"><?= htmlspecialchars($successMsg) ?></div><?php endif; ?>
  <?php if ($errorMsg): ?><div class="alert alert-danger"><?= htmlspecialchars($errorMsg) ?></div><?php endif; ?>

  <div class="card shadow-sm">
    <div class="card-body">
      <?php if (!$igraci): ?>
        <p class="mb-0">Trenutno nema igrača.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table align-middle">
            <thead>
              <tr>
                <th style="width:120px;">Broj</th>
                <th>Ime</th>
                <th>Pozicija</th>
                <th style="width:210px;" class="text-end">Radnje</th>
              </tr>
            </thead>
            <tbody>
            <?php foreach ($igraci as $i): ?>
              <tr>
                <td class="fw-semibold"><?= htmlspecialchars($i['broj']) ?></td>
                <td><?= htmlspecialchars($i['ime']) ?></td>
                <td><?= htmlspecialchars($i['pozicija']) ?></td>
                <td class="text-end">
                  <a href="igrac_uredi.php?id=<?= (int)$i['id'] ?>" class="btn btn-sm btn-outline-secondary">Uredi</a>

                  <button type="button"
                          class="btn btn-sm btn-outline-danger"
                          data-bs-toggle="modal"
                          data-bs-target="#confirmDeleteModal"
                          data-id="<?= (int)$i['id'] ?>"
                          data-name="<?= htmlspecialchars($i['ime'], ENT_QUOTES) ?>">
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
        Jeste li sigurni da želite obrisati igrača: <strong id="delPlayerName"></strong>?
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Odustani</button>
        <form method="post" action="igrac_obrisi.php" class="d-inline">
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
    document.getElementById('delPlayerName').textContent = button.getAttribute('data-name') || '';
  });
</script>

</body>
</html>
