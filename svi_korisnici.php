<?php
require_once 'auth.php';
require_once 'db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/** CSRF */
function getCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
$csrfToken = getCsrfToken();

// Trenutno prijavljeni korisnik
$myId = (int)($_SESSION['user_id'] ?? 0);

// Dohvat svih korisnika
$stmt = $pdo->query("SELECT id, korisnik FROM korisnici ORDER BY korisnik ASC");
$korisnici = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Poruke
$poruka = $_GET['poruka'] ?? '';
?>
<!DOCTYPE html>
<html lang="hr">
<head>
  <meta charset="UTF-8">
  <title>Svi korisnici sustava</title>

  <!-- Bootstrap 3 (zbog confirmation plugina) -->
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">

  <style>
    body{margin:0;font-family:Arial,sans-serif;background:#fff;}
    .wrap{margin:20px;}
    h1{font-size:44px;margin:20px 0 25px;}
    .list{max-width:560px;}
    .roww{display:flex;align-items:center;gap:10px;margin:10px 0;}
    .name{width:170px;font-size:18px;}

    .btn-custom{
      padding:8px 14px;border:1px solid #999;background:#eee;color:#111;
      text-decoration:none;border-radius:4px;display:inline-block;
    }
    .btn-custom:hover{background:#e0e0e0;}

    .btn-del{
      padding:8px 14px;border:1px solid #b52b27;background:#d9534f;color:#fff;
      text-decoration:none;border-radius:4px;display:inline-block;
    }
    .btn-del:hover{background:#c9302c;}
    .btn-del[disabled]{
      background:#ccc;border-color:#aaa;cursor:not-allowed;
    }

    .msg{
      max-width:560px;margin:10px 0 18px;padding:10px;border-radius:8px;
      background:#e7f6ec;border:1px solid #b7e1c3;color:#15693b;
    }
    .msg.err{
      background:#fdecea;border-color:#f5c2c7;color:#b02a37;
    }
  </style>
</head>
<body>

<?php require_once 'nav.php'; ?>

<div class="wrap">
  <h1>Svi korisnici sustava</h1>

  <?php if ($poruka === 'obrisan'): ?>
    <div class="msg">Korisnik je uspješno obrisan.</div>
  <?php elseif ($poruka === 'zabranjeno'): ?>
    <div class="msg err">Ne možete obrisati trenutno prijavljenog korisnika.</div>
  <?php elseif ($poruka === 'greska'): ?>
    <div class="msg err">Dogodila se pogreška. Pokušajte ponovno.</div>
  <?php endif; ?>

  <div class="list">
    <?php foreach ($korisnici as $k): ?>
      <div class="roww">
        <div class="name"><?= htmlspecialchars($k['korisnik']) ?></div>

        <a class="btn-custom" href="uredi_korisnika.php?id=<?= (int)$k['id'] ?>">Uredi</a>

        <?php if ((int)$k['id'] === $myId): ?>
          <!-- Ne možeš obrisati samog sebe -->
          <button class="btn-del" disabled title="Ne možete obrisati vlastiti račun">
            Obriši
          </button>
        <?php else: ?>
          <!-- Obriši s confirmation popupom -->
          <button
            type="button"
            class="btn-del js-obrisi"
            data-id="<?= (int)$k['id'] ?>"
            data-toggle="confirmation"
            data-title="Želite li obrisati korisnika?"
            data-btn-ok-label="Da"
            data-btn-cancel-label="Ne"
            data-btn-ok-class="btn btn-primary"
            data-btn-cancel-class="btn btn-default"
            data-placement="top"
          >Obriši</button>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- Skrivena forma za POST brisanje -->
<form id="deleteForm" method="post" action="obrisi_korisnika.php" style="display:none;">
  <input type="hidden" name="id" id="deleteId">
  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
</form>

<!-- jQuery + Bootstrap + confirmation plugin -->
<script src="https://ajax.googleapis.com/ajax/libs/jquery/1.12.4/jquery.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-confirmation/1.0.7/bootstrap-confirmation.min.js"></script>

<script>
  // Aktivna navigacija
  document.getElementById('nav-korisnici')?.classList.add('active');

  // Confirmation popup
  $(function () {
    $('[data-toggle=confirmation]').confirmation({
      singleton: true,
      popout: true,
      onConfirm: function () {
        const id = $(this).data('id');
        document.getElementById('deleteId').value = id;
        document.getElementById('deleteForm').submit();
      }
    });
  });
</script>

</body>
</html>
