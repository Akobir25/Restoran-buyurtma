<?php
// layout.php — umumiy sahifa boshi va oxiri
function page_head(string $title): void {
    $u = current_user();
    $theme = (($_COOKIE['theme'] ?? '') === 'dark') ? 'dark' : 'light';
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    ?>
<!DOCTYPE html>
<html lang="uz" data-bs-theme="<?= e($theme) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf" content="<?= e(csrf_token()) ?>">
  <title><?= e($title) ?> — Samarqand Darvoza</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/style.css">
</head>
<body class="bg-body-tertiary">
<nav class="navbar navbar-expand-lg bg-body border-bottom sticky-top shadow-sm">
  <div class="container">
    <a class="navbar-brand fw-bold text-danger fs-4 d-flex align-items-center gap-2" href="index.php">
      <i class="bi bi-shop"></i> SAMARQAND DARVOZA
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#topNavbar" aria-label="Menyuni ochish">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="topNavbar">
      <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2 mt-2 mt-lg-0">
        <li class="nav-item">
          <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-2">
            <i class="bi bi-receipt"></i> Bugungi buyurtmalar: <b id="liveOrders">…</b>
          </span>
        </li>
        <li class="nav-item">
          <button class="btn btn-outline-secondary btn-sm" id="themeBtn" type="button" title="Tungi/kunduzgi rejim">
            <i class="bi bi-moon-stars"></i>
          </button>
        </li>
        <?php if ($u): ?>
          <li class="nav-item">
            <button class="btn btn-outline-danger btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#ordersModal">
              <i class="bi bi-clock-history"></i> Buyurtmalarim
            </button>
          </li>
          <?php if (is_admin()): ?>
            <li class="nav-item"><a class="btn btn-dark btn-sm" href="admin.php"><i class="bi bi-speedometer2"></i> Admin</a></li>
          <?php endif; ?>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle fw-semibold" href="#" data-bs-toggle="dropdown">
              <i class="bi bi-person-circle"></i> <?= e($u['full_name']) ?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><span class="dropdown-item-text small text-muted">@<?= e($u['username']) ?></span></li>
              <li><a class="dropdown-item" href="logout.php">Chiqish</a></li>
            </ul>
          </li>
        <?php else: ?>
          <li class="nav-item"><a class="btn btn-outline-danger btn-sm" href="login.php">Kirish</a></li>
          <li class="nav-item"><a class="btn btn-danger btn-sm" href="register.php">Ro'yxatdan o'tish</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<div class="container mt-3">
  <?php if ($flash): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <?= e($flash) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>
</div>
<?php
}

function page_foot(): void {
    ?>
<?php if (current_user()): ?>
<div class="modal fade" id="ordersModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-clock-history"></i> Mening buyurtmalarim</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="ordersBody"><div class="text-center text-muted py-4">Yuklanmoqda…</div></div>
    </div>
  </div>
</div>
<?php endif; ?>
<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastBox"></div>
<button type="button" id="toTop" class="btn btn-danger rounded-circle shadow d-none" title="Yuqoriga"><i class="bi bi-arrow-up"></i></button>
<footer class="bg-body border-top py-3 text-center text-muted small mt-5">
  © 2026 Samarqand Darvoza Restoran Buyurtma Veb-Tizimi • PHP + MySQL + JavaScript + AJAX
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/app.js"></script>
</body>
</html>
<?php
}
