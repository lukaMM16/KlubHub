<?php
require_once 'db.php';

$id = (int)($_GET['id'] ?? 0);
if ($id < 1) {
    http_response_code(404);
    $vijest = null;
} else {
    $stmt = $pdo->prepare("
        SELECT id, naslov, sadrzaj, slika, created_at
        FROM vijesti
        WHERE id = ?
        LIMIT 1
    ");
    $stmt->execute([$id]);
    $vijest = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$vijest) {
        http_response_code(404);
    }
}
?>
<!DOCTYPE html>
<html lang="hr">
<head>
<meta charset="UTF-8">
<title><?= $vijest ? htmlspecialchars($vijest['naslov']) . ' | KlubHub' : 'Vijest nije pronađena | KlubHub' ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<style>
body{
    margin:0;
    font-family: Inter, Segoe UI, Arial, sans-serif;
    background:#f4f6fb;
}
.wrap{
    max-width:980px;
    margin:0 auto;
    padding:30px 20px;
}
.card{
    background:#fff;
    border-radius:18px;
    box-shadow:0 14px 35px rgba(0,0,0,.12);
    overflow:hidden;
}
.hero{
    width:100%;
    height:320px;
    object-fit:cover;
    background:#e5e7eb;
    display:block;
}
.content{
    padding:26px 26px 22px 26px;
}
h1{
    margin:0 0 10px 0;
    font-size:34px;
    line-height:1.2;
}
.meta{
    color:#6b7280;
    font-size:14px;
    margin-bottom:18px;
}
.text{
    font-size:16px;
    line-height:1.65;
    color:#111827;
    white-space:pre-wrap;
}
.actions{
    display:flex;
    gap:10px;
    margin-top:22px;
    flex-wrap:wrap;
}
.btn{
    padding:10px 16px;
    border-radius:12px;
    text-decoration:none;
    font-weight:800;
    font-size:14px;
    border:1px solid rgba(0,0,0,.08);
    background:#fff;
    color:#111;
}
.btn.primary{
    background:#6c63ff;
    color:#fff;
    border-color:transparent;
}
.btn.primary:hover{ background:#5b52f0; }
.btn:hover{ background:#eef2ff; }
.notfound{
    text-align:center;
    padding:60px 20px;
}
.notfound h1{ font-size:42px; margin-bottom:10px; }
.notfound p{ color:#6b7280; margin-top:0; }
</style>
</head>

<body>

<?php require_once 'nav.php'; ?>

<div class="wrap">

<?php if (!$vijest): ?>
    <div class="card">
        <div class="notfound">
            <h1>404</h1>
            <p>Vijest ne postoji ili je obrisana.</p>
            <div class="actions" style="justify-content:center;">
                <a class="btn primary" href="vijesti.php">← Povratak na vijesti</a>
                <a class="btn" href="index.php">Početna</a>
            </div>
        </div>
    </div>

<?php else: ?>
    <div class="card">

        <?php if (!empty($vijest['slika'])): ?>
            <img class="hero"
                 src="/php-programiranje/uploads/vijesti/<?= htmlspecialchars($vijest['slika']) ?>"
                 alt="<?= htmlspecialchars($vijest['naslov']) ?>">
        <?php else: ?>
            <img class="hero"
                 src="/php-programiranje/uploads/placeholder.jpg"
                 alt="Vijest">
        <?php endif; ?>

        <div class="content">
            <h1><?= htmlspecialchars($vijest['naslov']) ?></h1>
            <div class="meta">Objavljeno: <?= htmlspecialchars($vijest['created_at']) ?></div>

            <div class="text"><?= htmlspecialchars($vijest['sadrzaj']) ?></div>

            <div class="actions">
                <a class="btn primary" href="vijesti.php">← Sve vijesti</a>
                <a class="btn" href="index.php">Početna</a>
            </div>
        </div>
    </div>
<?php endif; ?>

</div>

<?php require_once 'footer.php'; ?>

</body>
</html>
