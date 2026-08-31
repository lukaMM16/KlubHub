<?php
require_once 'db.php';

$perPage = 6;
$page = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;

$total = (int)$pdo->query("SELECT COUNT(*) FROM vijesti")->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));
if ($page > $totalPages) $page = $totalPages;

$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare("
    SELECT id, naslov, sadrzaj, slika, created_at
    FROM vijesti
    ORDER BY created_at DESC
    LIMIT :limit OFFSET :offset
");
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$vijesti = $stmt->fetchAll(PDO::FETCH_ASSOC);

function pageUrl(int $p): string {
    return 'vijesti.php?page=' . $p;
}
?>
<!DOCTYPE html>
<html lang="hr">
<head>
<meta charset="UTF-8">
<title>Vijesti | KlubHub</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<style>
body{
    margin:0;
    font-family: Inter, Segoe UI, Arial, sans-serif;
    background:#f4f6fb;
}
.wrap{
    max-width:1200px;
    margin:0 auto;
    padding:30px 20px;
}
h1{
    font-size:44px;
    margin-bottom:25px;
}
.grid{
    display:grid;
    grid-template-columns:repeat(auto-fill,minmax(320px,1fr));
    gap:24px;
}
.card{
    background:#fff;
    border-radius:18px;
    overflow:hidden;
    box-shadow:0 14px 35px rgba(0,0,0,.12);
    display:flex;
    flex-direction:column;
}
.card img{
    width:100%;
    height:200px;
    object-fit:cover;
    background:#e5e7eb;
}
.card-body{
    padding:18px;
    display:flex;
    flex-direction:column;
    gap:10px;
    flex:1;
}
.card h3{
    margin:0;
    font-size:20px;
}
.date{
    font-size:13px;
    color:#6b7280;
}
.excerpt{
    font-size:14.5px;
    color:#374151;
    flex:1;
}
.btn{
    align-self:flex-start;
    margin-top:10px;
    padding:10px 16px;
    border-radius:10px;
    background:#6c63ff;
    color:#fff;
    text-decoration:none;
    font-weight:700;
    font-size:14px;
}
.btn:hover{ background:#5b52f0; }

/* PAGINACIJA */
.pager{
    display:flex;
    gap:8px;
    justify-content:center;
    margin-top:35px;
    flex-wrap:wrap;
}
.pager a, .pager span{
    min-width:40px;
    height:38px;
    padding:0 12px;
    display:flex;
    align-items:center;
    justify-content:center;
    border-radius:12px;
    font-weight:700;
    font-size:14px;
    text-decoration:none;
    border:1px solid rgba(0,0,0,.08);
    background:#fff;
    color:#222;
}
.pager a:hover{ background:#eef2ff; }
.pager .current{
    background:#5b6ee1;
    color:#fff;
    border-color:transparent;
}
.pager .disabled{ opacity:.45; }
</style>
</head>

<body>

<?php require_once 'nav.php'; ?>

<div class="wrap">
    <h1>Vijesti</h1>

    <?php if (!$vijesti): ?>
        <p>Trenutno nema vijesti.</p>
    <?php else: ?>
        <div class="grid">
            <?php foreach ($vijesti as $v): ?>
                <article class="card">
                    <?php if (!empty($v['slika'])): ?>
                        <img src="/php-programiranje/uploads/vijesti/<?= htmlspecialchars($v['slika']) ?>"
                             alt="<?= htmlspecialchars($v['naslov']) ?>">
                    <?php else: ?>
                        <img src="/php-programiranje/uploads/placeholder.jpg" alt="Vijest">
                    <?php endif; ?>

                    <div class="card-body">
                        <h3><?= htmlspecialchars($v['naslov']) ?></h3>
                        <div class="date"><?= htmlspecialchars($v['created_at']) ?></div>
                        <div class="excerpt">
                            <?= htmlspecialchars(mb_strimwidth(strip_tags($v['sadrzaj']), 0, 120, '…')) ?>
                        </div>
                        <a class="btn" href="vijest.php?id=<?= (int)$v['id'] ?>">Pročitaj više</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1): ?>
            <div class="pager">
                <?php if ($page > 1): ?>
                    <a href="<?= pageUrl($page-1) ?>">‹</a>
                <?php else: ?>
                    <span class="disabled">‹</span>
                <?php endif; ?>

                <?php for ($p=1; $p<=$totalPages; $p++): ?>
                    <?php if ($p === $page): ?>
                        <span class="current"><?= $p ?></span>
                    <?php else: ?>
                        <a href="<?= pageUrl($p) ?>"><?= $p ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                    <a href="<?= pageUrl($page+1) ?>">›</a>
                <?php else: ?>
                    <span class="disabled">›</span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once 'footer.php'; ?>

</body>
</html>
