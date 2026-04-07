<?php
// includes/header.php
if (session_status() === PHP_SESSION_NONE) session_start();
$current = basename($_SERVER['PHP_SELF']);

// Base path — works for both root and subfolders (seller/, admin/)
$base = '/marketplace';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>SecondLife Marketplace</title>
  <!-- Bootstrap CSS — installed locally via npm -->
  <link href="<?= $base ?>/assets/css/bootstrap.min.css" rel="stylesheet" />
  <!-- Bootstrap Icons CSS — installed locally via npm -->
  <link href="<?= $base ?>/assets/css/bootstrap-icons.css" rel="stylesheet" />
  <!-- Your custom compiled CSS from style.scss -->
  <link href="<?= $base ?>/assets/css/style.css" rel="stylesheet" />
</head>
<body>

<!-- ── Navbar ── -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
  <div class="container">
    <a class="navbar-brand fw-bold" href="<?= $base ?>/index.php">
      <i class="bi bi-recycle me-1"></i>SecondLife
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navMenu">
      <!-- Search bar -->
      <form class="d-flex mx-auto w-50" action="<?= $base ?>/products.php" method="GET">
        <input class="form-control me-2" type="search" name="q"
               placeholder="Search listings…" value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
        <button class="btn btn-warning" type="submit"><i class="bi bi-search"></i></button>
      </form>

      <!-- Nav links -->
      <ul class="navbar-nav ms-auto align-items-center gap-1">
        <li class="nav-item">
          <a class="nav-link <?= $current==='products.php'?'active':'' ?>" href="<?= $base ?>/products.php">Browse</a>
        </li>

        <?php if (isset($_SESSION['user_id'])): ?>
          <li class="nav-item">
            <a class="nav-link <?= $current==='cart.php'?'active':'' ?>" href="<?= $base ?>/cart.php">
              <i class="bi bi-cart3"></i>
              <?php if (!empty($_SESSION['cart_count'])): ?>
                <span class="badge bg-warning text-dark"><?= $_SESSION['cart_count'] ?></span>
              <?php endif; ?>
            </a>
          </li>
          <?php if (!empty($_SESSION['is_admin'])): ?>
          <li class="nav-item">
            <a class="nav-link" href="<?= $base ?>/admin/index.php"><i class="bi bi-speedometer2"></i> Admin</a>
          </li>
          <?php else: ?>
          <li class="nav-item">
            <a class="nav-link" href="<?= $base ?>/seller/index.php"><i class="bi bi-shop"></i> My Listings</a>
          </li>
          <?php endif; ?>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
              <i class="bi bi-person-circle"></i> <?= htmlspecialchars($_SESSION['user_name']) ?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><a class="dropdown-item" href="<?= $base ?>/orders.php"><i class="bi bi-bag me-2"></i>My Orders</a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item text-danger" href="<?= $base ?>/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
            </ul>
          </li>
        <?php else: ?>
          <li class="nav-item">
            <a class="btn btn-outline-light btn-sm" href="<?= $base ?>/login.php">Login</a>
          </li>
          <li class="nav-item">
            <a class="btn btn-warning btn-sm" href="<?= $base ?>/register.php">Register</a>
          </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<!-- Flash messages -->
<?php if (!empty($_SESSION['flash'])): ?>
<div class="container mt-3">
  <div class="alert alert-<?= $_SESSION['flash']['type'] ?> alert-dismissible fade show">
    <?= htmlspecialchars($_SESSION['flash']['msg']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
</div>
<?php unset($_SESSION['flash']); endif; ?>