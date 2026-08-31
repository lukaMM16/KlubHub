<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/** CSRF **/
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
function csrf_verify(?string $token): bool {
    return isset($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}

/** Flash **/
function flash_set(string $key, string $msg): void {
    $_SESSION['flash'][$key] = $msg;
}
function flash_get(string $key): ?string {
    if (!isset($_SESSION['flash'][$key])) return null;
    $msg = $_SESSION['flash'][$key];
    unset($_SESSION['flash'][$key]);
    return $msg;
}

/* Brisanje poruke (POST) */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'Neispravan sigurnosni token. Pokušaj ponovno.');
        header('Location: admin_poruke.php');
        exit;
    }

    $id = (int)$_POST['delete_id'];
    if ($id > 0) {
        $stmt = $pdo->prepare("DELETE FROM poruke WHERE id = ?");
        $stmt->execute([$id]);

        flash_set('success', 'Poruka je obrisana.');
    } else {
        flash_set('error', 'Neispravan ID poruke.');
    }

    header('Location: admin_poruke.php');
    exit;
}

/* Pretraga + paginacija */
$q = trim($_GET['q'] ?? '');

$perPage = 8;
$page = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;

$params = [];
$where = "";
if ($q !== '') {
    $where = "WHERE ime LIKE :q OR email LIKE :q OR poruka LIKE :q";
    $params[':q'] = "%$q%";
}

/* count */
$countSql = "SELECT COUNT(*) FROM poruke $where";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();

$totalPages = max(1, (int)ceil($total / $perPage));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;

/* list */
$listSql = "
    SELECT id, ime, email, poruka, created_at
    FROM poruke
    $where
    ORDER BY created_at DESC, id DESC
    LIMIT :limit OFFSET :offset
";
$listStmt = $pdo->prepare($listSql);
foreach ($params as $k => $v) $listStmt->bindValue($k, $v, PDO::PARAM_STR);
$listStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$listStmt->execute();
$poruke = $listStmt->fetchAll(PDO::FETCH_ASSOC);

$successMsg = flash_get('success');
$errorMsg   = flash_get('error');

function pageUrl(int $p, string $q): string {
    $base = 'admin_poruke.php?page=' . $p;
    if ($q !== '') $base .= '&q=' . urlencode($q);
    return $base;
}
?>
<!doctype html>
<html lang="hr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin poruke | KlubHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<?php require_once __DIR__ . '/nav.php'; ?>

<div class="container py-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h1 class="mb-1">Poruke</h1>
            <div class="text-muted">Ukupno: <strong><?= (int)$total ?></strong></div>
        </div>

        <form class="d-flex gap-2" method="get" action="admin_poruke.php">
            <input type="text" name="q" class="form-control" style="min-width:260px"
                   placeholder="Pretraži ime, email ili poruku..."
                   value="<?= htmlspecialchars($q) ?>">
            <button class="btn btn-outline-primary" type="submit">Traži</button>
            <?php if ($q !== ''): ?>
                <a class="btn btn-outline-secondary" href="admin_poruke.php">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if ($successMsg): ?>
        <div class="alert alert-success"><?= htmlspecialchars($successMsg) ?></div>
    <?php endif; ?>
    <?php if ($errorMsg): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($errorMsg) ?></div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <?php if (!$poruke): ?>
                <div class="alert alert-light border mb-0">Trenutno nema poruka<?= $q !== '' ? ' za zadani upit.' : '.' ?></div>
            <?php else: ?>

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th style="width: 180px;">Pošiljatelj</th>
                                <th>Email</th>
                                <th>Poruka</th>
                                <th style="width: 170px;">Vrijeme</th>
                                <th style="width: 120px;" class="text-end">Radnje</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($poruke as $p): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($p['ime']) ?></strong><br>
                                    <small class="text-muted">#<?= (int)$p['id'] ?></small>
                                </td>
                                <td>
                                    <a href="mailto:<?= htmlspecialchars($p['email']) ?>">
                                        <?= htmlspecialchars($p['email']) ?>
                                    </a>
                                </td>
                                <td style="max-width: 520px;">
                                    <?php
                                        $msg = (string)$p['poruka'];
                                        $short = mb_strlen($msg) > 160 ? mb_substr($msg, 0, 160) . '…' : $msg;
                                    ?>
                                    <div><?= nl2br(htmlspecialchars($short)) ?></div>

                                    <?php if (mb_strlen($msg) > 160): ?>
                                        <button type="button"
                                                class="btn btn-link p-0 mt-1"
                                                data-bs-toggle="modal"
                                                data-bs-target="#msgModal<?= (int)$p['id'] ?>">
                                            Prikaži cijelu poruku
                                        </button>

                                        <!-- Modal -->
                                        <div class="modal fade" id="msgModal<?= (int)$p['id'] ?>" tabindex="-1" aria-hidden="true">
                                          <div class="modal-dialog modal-lg modal-dialog-centered">
                                            <div class="modal-content">
                                              <div class="modal-header">
                                                <h5 class="modal-title">Poruka od: <?= htmlspecialchars($p['ime']) ?></h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zatvori"></button>
                                              </div>
                                              <div class="modal-body">
                                                <div class="mb-2">
                                                    <strong>Email:</strong>
                                                    <a href="mailto:<?= htmlspecialchars($p['email']) ?>"><?= htmlspecialchars($p['email']) ?></a>
                                                </div>
                                                <div class="mb-2"><strong>Vrijeme:</strong> <?= htmlspecialchars($p['created_at']) ?></div>
                                                <hr>
                                                <div style="white-space: pre-wrap;"><?= htmlspecialchars($msg) ?></div>
                                              </div>
                                              <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Zatvori</button>
                                              </div>
                                            </div>
                                          </div>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-muted"><?= htmlspecialchars($p['created_at']) ?></td>
                                <td class="text-end">
                                    <button
                                        class="btn btn-sm btn-danger"
                                        type="button"
                                        data-bs-toggle="modal"
                                        data-bs-target="#delModal<?= (int)$p['id'] ?>">
                                        Obriši
                                    </button>

                                    <!-- Delete confirm modal -->
                                    <div class="modal fade" id="delModal<?= (int)$p['id'] ?>" tabindex="-1" aria-hidden="true">
                                      <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                          <div class="modal-header">
                                            <h5 class="modal-title">Potvrda brisanja</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zatvori"></button>
                                          </div>
                                          <div class="modal-body">
                                            Obriši poruku od <strong><?= htmlspecialchars($p['ime']) ?></strong>?
                                            <div class="text-muted small mt-1">Ova radnja se ne može poništiti.</div>
                                          </div>
                                          <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Odustani</button>
                                            <form method="post" action="admin_poruke.php" class="m-0">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                                <input type="hidden" name="delete_id" value="<?= (int)$p['id'] ?>">
                                                <button type="submit" class="btn btn-danger">Obriši</button>
                                            </form>
                                          </div>
                                        </div>
                                      </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($totalPages > 1): ?>
                    <nav class="mt-3">
                        <ul class="pagination justify-content-center mb-0">
                            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= htmlspecialchars(pageUrl($page - 1, $q)) ?>">‹</a>
                            </li>

                            <?php
                            $pages = [1, $page - 1, $page, $page + 1, $totalPages];
                            $pages = array_unique(array_filter($pages, fn($p) => $p >= 1 && $p <= $totalPages));
                            sort($pages);

                            $prev = 0;
                            foreach ($pages as $p) {
                                if ($prev && $p > $prev + 1) {
                                    echo '<li class="page-item disabled"><span class="page-link">…</span></li>';
                                }

                                if ($p == $page) {
                                    echo '<li class="page-item active"><span class="page-link">'.$p.'</span></li>';
                                } else {
                                    echo '<li class="page-item"><a class="page-link" href="'.htmlspecialchars(pageUrl($p, $q)).'">'.$p.'</a></li>';
                                }
                                $prev = $p;
                            }
                            ?>

                            <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= htmlspecialchars(pageUrl($page + 1, $q)) ?>">›</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>

            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
  // highlight admin -> poruke 
  document.getElementById('nav-korisnici')?.classList.add('active');
</script>

</body>
</html>
