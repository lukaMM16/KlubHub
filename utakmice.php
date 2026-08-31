<?php
require_once __DIR__ . '/db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/* PAGINACIJA */
$perPage = 8;
$page = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;

$total = (int)$pdo->query("SELECT COUNT(*) FROM utakmice")->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));
if ($page > $totalPages) $page = $totalPages;

$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare("
    SELECT id, datum, vrijeme, protivnik, lokacija, rezultat
    FROM utakmice
    ORDER BY datum DESC, vrijeme DESC
    LIMIT :limit OFFSET :offset
");
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();

$utakmice = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* SLJEDEĆA UTAKMICA (najbliža u budućnosti) */
$nextStmt = $pdo->prepare("
    SELECT id, datum, vrijeme, protivnik, lokacija, rezultat
    FROM utakmice
    WHERE CONCAT(datum,' ',vrijeme) >= NOW()
    ORDER BY datum ASC, vrijeme ASC
    LIMIT 1
");
$nextStmt->execute();
$next = $nextStmt->fetch(PDO::FETCH_ASSOC);

function pageUrl(int $p): string {
    return 'utakmice.php?page=' . $p;
}

function hrDate($d): string {
    
    return (string)$d;
}

function scoreBadgeClass(?string $rez): string {
    if (!$rez) return 'badge-soft';
    // samo estetika
    return 'badge-score';
}
?>
<!DOCTYPE html>
<html lang="hr">
<head>
<meta charset="UTF-8">
<title>Utakmice | KlubHub</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<style>
body{
    margin:0;
    font-family: Inter, Segoe UI, Arial, sans-serif;
    background: radial-gradient(1200px 600px at 20% 0%, #eef2ff 0%, #f4f6fb 45%, #f4f6fb 100%);
}

.wrap{
    max-width:1150px;
    margin:0 auto;
    padding:20px;
}

.hdr{
    display:flex;
    align-items:flex-end;
    justify-content:space-between;
    gap:14px;
    flex-wrap:wrap;
    margin:8px 0 18px;
}

h1{
    font-size:44px;
    margin:0;
    letter-spacing:-.02em;
}

.sub{
    opacity:.7;
    font-weight:600;
}


.grid{
    display:grid;
    grid-template-columns: 1.15fr .85fr;
    gap:16px;
    margin-bottom:16px;
}
@media (max-width: 980px){
    .grid{grid-template-columns:1fr;}
}

.card{
    background: rgba(255,255,255,.92);
    border:1px solid rgba(0,0,0,.06);
    border-radius:18px;
    box-shadow:0 18px 45px rgba(0,0,0,.12);
    padding:18px;
    backdrop-filter: blur(6px);
}

.card h2{
    margin:0 0 12px 0;
    font-size:18px;
    letter-spacing:-.01em;
}

.hero{
    background: linear-gradient(135deg, #0f172a, #111827);
    color:#fff;
    border:none;
    position:relative;
    overflow:hidden;
}
.hero:before{
    content:"";
    position:absolute;
    inset:-80px -120px auto auto;
    width:260px;height:260px;
    background: radial-gradient(circle, rgba(91,110,225,.7), transparent 60%);
    transform: rotate(10deg);
}
.hero h2{color:#fff; opacity:.9}
.hero .big{
    font-size:28px;
    font-weight:900;
    letter-spacing:-.02em;
}
.hero .meta{
    margin-top:6px;
    opacity:.85;
    display:flex;
    flex-wrap:wrap;
    gap:10px;
}
.pill{
    display:inline-flex;
    align-items:center;
    gap:8px;
    padding:8px 12px;
    border-radius:999px;
    background: rgba(255,255,255,.12);
    border:1px solid rgba(255,255,255,.16);
    font-weight:700;
    font-size:13.5px;
}
.pill strong{font-weight:900}

/* table */
.table-wrap{overflow-x:auto;}
table{width:100%;border-collapse:collapse;}
th, td{
    padding:14px 12px;
    border-bottom:1px solid rgba(0,0,0,.07);
    text-align:left;
    vertical-align:middle;
}
th{
    font-size:12px;
    text-transform:uppercase;
    opacity:.65;
    letter-spacing:.06em;
}
tr:hover td{ background: rgba(91,110,225,.06); }
td strong{font-weight:900}
.muted{opacity:.7}

/* badges */
.badge{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    padding:6px 12px;
    border-radius:999px;
    font-weight:900;
    font-size:13px;
    letter-spacing:.02em;
}
.badge-soft{
    background:#eef2ff;
    color:#334155;
}
.badge-score{
    background: linear-gradient(135deg, #5b6ee1, #6c63ff);
    color:#fff;
}

/* pagination */
.pager{
    display:flex;
    gap:8px;
    justify-content:center;
    margin-top:16px;
    flex-wrap:wrap;
}

.pager a,
.pager span{
    min-width:42px;
    height:40px;
    padding:0 13px;
    display:flex;
    align-items:center;
    justify-content:center;
    border-radius:12px;
    font-weight:900;
    font-size:14px;
    text-decoration:none;
    border:1px solid rgba(0,0,0,.08);
    background:#fff;
    color:#111827;
}

.pager a:hover{ background:#eef2ff; }
.pager .current{
    background: linear-gradient(135deg, #5b6ee1, #6c63ff);
    color:#fff;
    border-color:transparent;
}
.pager .disabled{ opacity:.45; }

/* empty */
.empty{
    padding:14px;
    border-radius:14px;
    background:#fff;
    border:1px solid rgba(0,0,0,.06);
}
</style>
</head>
<body>

<?php require_once __DIR__ . '/nav.php'; ?>

<div class="wrap">
    <div class="hdr">
        <div>
            <h1>Utakmice</h1>
            <div class="sub">Pregled rasporeda i rezultata</div>
        </div>
        <div class="sub">Ukupno: <strong><?= (int)$total ?></strong></div>
    </div>

    <div class="grid">
        <div class="card hero">
            <h2>Sljedeća utakmica</h2>

            <?php if ($next): ?>
                <div class="big"><?= htmlspecialchars($next['protivnik'] ?? '') ?></div>
                <div class="meta">
                    <span class="pill">📅 <strong><?= htmlspecialchars(hrDate($next['datum'] ?? '')) ?></strong></span>
                    <span class="pill">⏰ <strong><?= htmlspecialchars($next['vrijeme'] ?? '') ?></strong></span>
                    <span class="pill">📍 <strong><?= htmlspecialchars($next['lokacija'] ?? '') ?></strong></span>
                    <?php if (!empty($next['rezultat'])): ?>
                        <span class="pill">🏁 <strong><?= htmlspecialchars($next['rezultat']) ?></strong></span>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="muted" style="opacity:.85;">Trenutno nema budućih utakmica.</div>
            <?php endif; ?>
        </div>

        <div class="card">
            <h2>Info</h2>
            <div class="muted" style="line-height:1.6">
                Ovdje su prikazane utakmice iz baze. Rezultat je prikazan.
                <br><br>
                
            </div>
        </div>
    </div>

    <div class="card">
        <?php if (!$utakmice): ?>
            <div class="empty">Trenutno nema utakmica.</div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Datum</th>
                            <th>Vrijeme</th>
                            <th>Protivnik</th>
                            <th>Lokacija</th>
                            <th>Rezultat</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($utakmice as $u): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars(hrDate($u['datum'] ?? '')) ?></strong></td>
                                <td class="muted"><?= htmlspecialchars($u['vrijeme'] ?? '') ?></td>
                                <td><?= htmlspecialchars($u['protivnik'] ?? '') ?></td>
                                <td class="muted"><?= htmlspecialchars($u['lokacija'] ?? '') ?></td>
                                <td>
                                    <?php if (!empty($u['rezultat'])): ?>
                                        <span class="badge <?= scoreBadgeClass($u['rezultat']) ?>">
                                            <?= htmlspecialchars($u['rezultat']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-soft">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
                <div class="pager">
                    <?php if ($page > 1): ?>
                        <a href="<?= htmlspecialchars(pageUrl($page - 1)) ?>">‹</a>
                    <?php else: ?>
                        <span class="disabled">‹</span>
                    <?php endif; ?>

                    <?php
                    $pages = [1, $page - 1, $page, $page + 1, $totalPages];
                    $pages = array_unique(array_filter($pages, fn($p) => $p >= 1 && $p <= $totalPages));
                    sort($pages);

                    $prev = 0;
                    foreach ($pages as $p) {
                        if ($prev && $p > $prev + 1) {
                            echo '<span class="disabled">…</span>';
                        }
                        if ($p == $page) {
                            echo '<span class="current">'.$p.'</span>';
                        } else {
                            echo '<a href="'.htmlspecialchars(pageUrl($p)).'">'.$p.'</a>';
                        }
                        $prev = $p;
                    }
                    ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="<?= htmlspecialchars(pageUrl($page + 1)) ?>">›</a>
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
