<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
?>
<footer class="mt-5">
  <div class="container py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
      <div class="text-muted">
        © <?= date('Y') ?> KlubHub · Portal sportskog kluba
      </div>
      <div class="d-flex gap-3">
        <a class="text-decoration-none" href="vijesti.php">Vijesti</a>
        <a class="text-decoration-none" href="utakmice.php">Utakmice</a>
        <a class="text-decoration-none" href="igraci.php">Igrači</a>
        <a class="text-decoration-none" href="kontakt.php">Kontakt</a>
      </div>
    </div>
  </div>

  <div style="height:6px;background:linear-gradient(90deg,#6c63ff,#42a5f5);"></div>
</footer>
