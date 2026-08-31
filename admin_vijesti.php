<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/** CSRF */
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Flash poruke */
function flash_set(string $key, string $msg): void {
    $_SESSION['flash'][$key] = $msg;
}
function flash_get(string $key): ?string {
    if (!isset($_SESSION['flash'][$key])) return null;
    $msg = $_SESSION['flash'][$key];
    unset($_SESSION['flash'][$key]);
    return $msg;
}

$success = flash_get('success');
$error   = flash_get('error');

/** Paginacija */
$perPage = 1;
$page = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;

$total = (int)$pdo->query("SELECT COUNT(*) FROM vijesti")->fetchColumn();
$totalPages = (int)ceil(max(1, $total) / $perPage);
if ($page > $totalPages) $page = $totalPages;

$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare("
    SELECT id, naslov, slika, created_at
    FROM vijesti
    ORDER BY created_at DESC
    LIMIT :limit OFFSET :offset
");
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$vijesti = $stmt->fetchAll(PDO::FETCH_ASSOC);

function pageUrl(int $p): string {
    return 'admin_vijesti.php?page=' . $p;
}
?>
<!doctype html>
<html lang="hr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin vijesti | KlubHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body{background:#f4f6fb;}
        .wrap{max-width:1100px;margin:0 auto;padding:20px;}
        .head{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;}
        h1{margin:10px 0 18px 0;font-size:44px;}
        .cardx{background:#fff;border-radius:18px;box-shadow:0 14px 35px rgba(0,0,0,.12);padding:18px;}
        .pager{display:flex;gap:8px;flex-wrap:wrap;align-items:center;justify-content:center;margin:18px 0 6px;}
        .pager a, .pager span{
            display:inline-flex;align-items:center;justify-content:center;
            min-width:40px;height:38px;padding:0 12px;border-radius:12px;
            text-decoration:none;font-weight:700;font-size:14px;
            border:1px solid rgba(0,0,0,.08); background:#fff; color:#222;
        }
        .pager a:hover{background:#eef2ff;}
        .pager .current{background:#5b6ee1;color:#fff;border-color:transparent;}
        .pager .disabled{opacity:.45;}
        .btn-soft{border-radius:12px;font-weight:700;}
        .table td, .table th{vertical-align:middle;}
        .actions{display:flex;gap:8px;justify-content:flex-end;flex-wrap:wrap;}
        .badge-date{opacity:.7;font-weight:500;}

        /* Thumbnail */
        .thumb{
            width:68px;
            height:44px;
            border-radius:10px;
            object-fit:cover;
            border:1px solid rgba(0,0,0,.08);
            background:#f1f3f7;
            display:block;
        }
        .noimg{
            display:inline-flex;
            align-items:center;
            justify-content:center;
            width:68px;
            height:44px;
            border-radius:10px;
            border:1px dashed rgba(0,0,0,.18);
            color:#6b7280;
            font-size:12px;
            font-weight:700;
            background:#fafbff;
        }
        .title-wrap{
            display:flex;
            flex-direction:column;
            gap:3px;
        }
        .title-actions{
            display:flex;
            gap:10px;
            flex-wrap:wrap;
            font-size:13px;
        }
        .title-actions a{
            text-decoration:none;
        }
    </style>
</head>
<body>

<?php require_once __DIR__ . '/nav.php'; ?>

<div class="wrap">
    <div class="head">
        <h1>Vijesti</h1>
        <a class="btn btn-primary btn-soft" href="admin_vijest_nova.php">+ Nova vijest</a>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="cardx">
        <?php if (!$vijesti): ?>
            <div class="alert alert-info mb-0">Trenutno nema vijesti.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width:110px;">Slika</th>
                            <th>Naslov</th>
                            <th style="width:210px;">Datum</th>
                            <th style="width:310px;" class="text-end">Radnje</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php foreach ($vijesti as $v): ?>
                        <tr>
                            <td>
                                <?php if (!empty($v['slika'])): ?>
                                    <img
                                        class="thumb"
                                        src="/php-programiranje/uploads/vijesti/<?= htmlspecialchars($v['slika']) ?>"
                                        alt="<?= htmlspecialchars($v['naslov']) ?>"
                                    >
                                <?php else: ?>
                                    <span class="noimg">Nema</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <div class="title-wrap">
                                    <strong><?= htmlspecialchars($v['naslov']) ?></strong>
                                    <div class="title-actions">
                                        <a href="vijest.php?id=<?= (int)$v['id'] ?>" target="_blank">👁️ Pregled</a>
                                        <a href="admin_vijest_uredi.php?id=<?= (int)$v['id'] ?>">✏️ Uredi</a>
                                    </div>
                                </div>
                            </td>

                            <td class="badge-date">
                                <?= htmlspecialchars($v['created_at'] ?? '') ?>
                            </td>

                            <td class="text-end">
                                <div class="actions">
                                    <a class="btn btn-outline-secondary btn-sm btn-soft"
                                       href="admin_vijest_uredi.php?id=<?= (int)$v['id'] ?>">Uredi</a>

                                    <form method="post" action="admin_vijest_obrisi.php" class="m-0"
                                          onsubmit="return confirm('Obrisati ovu vijest?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                                        <input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm btn-soft">Obriši</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
                <div class="pager">
                    <?php if ($page > 1): ?>
                        <a href="<?= htmlspecialchars(pageUrl($page-1)) ?>">‹</a>
                    <?php else: ?>
                        <span class="disabled">‹</span>
                    <?php endif; ?>

                    <?php
                    $show = [];
                    $show[] = 1;
                    if ($page - 1 > 1) $show[] = $page - 1;
                    $show[] = $page;
                    if ($page + 1 < $totalPages) $show[] = $page + 1;
                    $show[] = $totalPages;

                    $show = array_values(array_unique(array_filter($show, fn($x) => $x >= 1 && $x <= $totalPages)));
                    sort($show);

                    $prev = 0;
                    foreach ($show as $p) {
                        if ($prev && $p > $prev + 1) echo '<span class="disabled">…</span>';
                        if ($p === $page) {
                            echo '<span class="current">' . $p . '</span>';
                        } else {
                            echo '<a href="' . htmlspecialchars(pageUrl($p)) . '">' . $p . '</a>';
                        }
                        $prev = $p;
                    }
                    ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="<?= htmlspecialchars(pageUrl($page+1)) ?>">›</a>
                    <?php else: ?>
                        <span class="disabled">›</span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        <?php endif; ?>
    </div>
</div>

</body>
</html>
