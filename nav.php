<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$current = basename(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
function active($file, $current) { return $current === $file ? 'active' : ''; }
function activeAny(array $files, $current) { return in_array($current, $files, true) ? 'active' : ''; }

$ulogiran = !empty($_SESSION['user']);
$admin = $ulogiran && (($_SESSION['uloga'] ?? '') === 'admin');

// Badge poruka (broj poruka) – samo admin
$porukeCount = 0;
if ($admin) {
    try {
        require_once __DIR__ . '/db.php';
        $porukeCount = (int)$pdo->query("SELECT COUNT(*) FROM poruke")->fetchColumn();
    } catch (Throwable $e) {
        $porukeCount = 0;
    }
}
?>
<style>
* {
  box-sizing: border-box;
}

body {
  margin: 0;
  font-family: Inter, Segoe UI, Arial, sans-serif;
}

/* ===== NAVBAR ===== */
.topnav{
  height: 64px;
  min-height: 64px;
  max-height: 64px;

  background: linear-gradient(135deg, #1c1c1c, #2a2a2a);
  padding: 0 24px;

  display:flex;
  align-items:center;
  gap:14px;

  color:#fff;
  border-radius:14px;
  margin:20px;
  box-shadow: 0 10px 30px rgba(0,0,0,.25);
}

/* ===== SVE STAVKE ISTE VISINE — ZAKLJUČANO ===== */
.topnav a,
.topnav button{
  height: 40px;
  min-height: 40px;
  max-height: 40px;

  display: flex;
  align-items: center;
  justify-content: center;
  align-self: center;

  gap: 6px;

  color:#fff;
  text-decoration:none;
  background:transparent;

  border: 1px solid transparent;
  box-sizing: border-box;

  font: inherit;
  font-size: 15px;
  font-weight: 500;

  cursor:pointer;
  padding: 0 14px;
  border-radius:10px;

  transition: background .2s ease, color .2s ease, border-color .2s ease;

  white-space: nowrap;
  line-height: 1;
}

.topnav a:focus,
.topnav button:focus{ outline: none; }

/* BRAND */
.brand{
  font-weight: 700;
  font-size: 18px;
  margin-right: 10px;
}

/* HOVER */
.topnav a:hover,
.topnav button:hover{
  background: rgba(255,255,255,0.08);
}

/* ACTIVE */
.topnav a.active,
.topnav button.active{
  background: linear-gradient(135deg, #000, #222);
  box-shadow: inset 0 0 0 1px rgba(255,255,255,.08);
}


.spacer{flex:1;}

.userbadge{
  opacity:.85;
  font-size:14px;
}

/* ===== DROPDOWN ===== */
.dropdown{ position: relative; }

.dropdown-menu{
  position:absolute;
  top: 56px;
  left: 0;

  min-width: 230px;
  background:#fff;
  color:#222;
  border-radius:14px;

  box-shadow:0 15px 35px rgba(0,0,0,.25);
  padding: 8px;

  display: block !important; /* Bootstrap fix */

  opacity: 0;
  transform: translateY(-5px);
  pointer-events: none;

  transition: all .2s ease;
  z-index: 1000;
}

.dropdown.open .dropdown-menu{
  opacity: 1;
  transform: translateY(0);
  pointer-events: auto;
}

.dropdown-menu a{
  display:flex;
  align-items:center;

  height: 42px;
  min-height: 42px;
  max-height: 42px;

  padding: 0 14px;
  border-radius:10px;

  color:#222;
  text-decoration:none;
  font-size: 14.5px;

  transition: background .15s ease, color .15s ease;
}

.dropdown-menu a:hover{ background:#eef2ff; }

.dropdown-menu a.active{
  background:#5b6ee1;
  color:#fff;
}

/* Badge */
.badge-pill{
  margin-left: 8px;
  background:#5b6ee1;
  color:#fff;
  padding:2px 8px;
  border-radius:999px;
  font-size:12px;
  line-height: 1.4;
}

/* LOGOUT */
.logout{ opacity:.85; }
.logout:hover{
  background: rgba(255,80,80,.15);
  color:#ffb3b3;
}
</style>

<nav class="topnav">
  <div class="brand">KlubHub</div>

  <!-- JAVNO -->
  <a href="index.php" class="<?= active('index.php', $current) ?>">Početna</a>
  <a href="vijesti.php" class="<?= active('vijesti.php', $current) ?>">Vijesti</a>
  <a href="utakmice.php" class="<?= active('utakmice.php', $current) ?>">Utakmice</a>
  <a href="igraci.php" class="<?= active('igraci.php', $current) ?>">Igrači</a>
  <?php if ($ulogiran): ?>
  <a href="moj_profil.php" class="<?= active('moj_profil.php', $current) ?>">
    Moj profil
  </a>
<?php endif; ?>

  <a href="kontakt.php" class="<?= active('kontakt.php', $current) ?>">Kontakt</a>

  <?php if ($admin): ?>
    <!-- ADMIN dropdown (samo admin) -->
    <div class="dropdown" id="korisniciDrop">
      <button type="button" id="nav-korisnici"
        class="<?= activeAny([
          'admin_vijesti.php','admin_utakmice.php','admin_igraci.php',
          'novi_korisnik.php','svi_korisnici.php','admin_poruke.php',
          'igrac_novi.php','igrac_uredi.php','igrac_obrisi.php',
          'nova_utakmica.php','uredi_utakmicu.php','obrisi_utakmicu.php'
        ], $current) ?>">
        Admin ▾
      </button>

      <div class="dropdown-menu">
        <a href="admin_vijesti.php" class="<?= active('admin_vijesti.php', $current) ?>">📰 Admin vijesti</a>
        <a href="admin_utakmice.php" class="<?= active('admin_utakmice.php', $current) ?>">🏟️ Admin utakmice</a>
        <a href="admin_igraci.php" class="<?= active('admin_igraci.php', $current) ?>">⚽ Admin igrači</a>

        <hr style="margin:8px 0;">

        <a href="novi_korisnik.php" class="<?= active('novi_korisnik.php', $current) ?>">➕ Novi korisnik</a>
        <a href="svi_korisnici.php" class="<?= active('svi_korisnici.php', $current) ?>">👥 Svi korisnici</a>

        <hr style="margin:8px 0;">

        <a href="admin_poruke.php" class="<?= active('admin_poruke.php', $current) ?>">
          ✉️ Poruke
          <?php if ($porukeCount > 0): ?>
            <span class="badge-pill"><?= (int)$porukeCount ?></span>
          <?php endif; ?>
        </a>
      </div>
    </div>
  <?php endif; ?>

  <div class="spacer"></div>

  <?php if ($ulogiran): ?>
    <span class="userbadge">Prijavljen: <?= htmlspecialchars($_SESSION['user'] ?? '') ?></span>
    <a href="logout.php" class="logout">Logout</a>
  <?php else: ?>
    <a href="login.php" class="<?= active('login.php', $current) ?>">Login</a>
  <?php endif; ?>
</nav>

<?php if ($admin): ?>
<script>
(() => {
  const d = document.getElementById('korisniciDrop');
  if (!d) return;

  const btn = d.querySelector('button');

  btn.addEventListener('click', (e) => {
    e.stopPropagation();
    d.classList.toggle('open');
  });

  document.addEventListener('click', () => {
    d.classList.remove('open');
  });
})();
</script>
<?php endif; ?>
