<?php
require 'includes/db.php';
require 'includes/header.php';

// --- Featured products (8 newest active listings) ---
$featured = $pdo->query("
    SELECT p.*, c.name AS category_name
    FROM products p
    JOIN categories c ON p.category_id = c.id
    WHERE p.status = 'active' AND p.stock > 0
    ORDER BY p.created_at DESC
    LIMIT 8
")->fetchAll();

// --- All categories for the browse strip ---
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
?>

<!-- ── Hero ── -->
<section class="bg-warning py-5">
  <div class="container text-center">
    <h1 class="display-5 fw-bold">Give things a second life.</h1>
    <p class="lead mb-4">Buy and sell second-hand electronics, books, vinyl, clothing &amp; more.</p>
    <a href="/marketplace/products.php" class="btn btn-dark btn-lg me-2">
      <i class="bi bi-grid me-1"></i>Browse Listings
    </a>
    <?php if (isset($_SESSION['user_id'])): ?>
      <a href="/marketplace/seller/add_product.php" class="btn btn-outline-dark btn-lg">
        <i class="bi bi-plus-circle me-1"></i>Sell Something
      </a>
    <?php else: ?>
      <a href="/marketplace/register.php" class="btn btn-outline-dark btn-lg">
        <i class="bi bi-person-plus me-1"></i>Start Selling
      </a>
    <?php endif; ?>
  </div>
</section>

<!-- ── Category Strip ── -->
<section class="bg-light border-bottom py-3">
  <div class="container">
    <div class="d-flex flex-wrap gap-2 justify-content-center">
      <?php foreach ($categories as $cat): ?>
        <a href="/marketplace/products.php?category=<?= $cat['id'] ?>"
           class="btn btn-outline-secondary btn-sm">
          <?= htmlspecialchars($cat['name']) ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ── Featured Listings ── -->
<section class="container my-5">
  <h2 class="fw-bold mb-4">Recently Listed</h2>

  <?php if (empty($featured)): ?>
    <div class="alert alert-info">No listings yet — be the first to sell something!</div>
  <?php else: ?>
  <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4">
    <?php foreach ($featured as $p): ?>
    <div class="col">
      <div class="card h-100 shadow-sm product-card">
        <a href="/marketplace/product.php?id=<?= $p['id'] ?>">
          <img src="<?= htmlspecialchars($p['image_url'] ?: '/assets/img/placeholder.png') ?>"
               class="card-img-top product-thumb" alt="<?= htmlspecialchars($p['name']) ?>">
        </a>
        <div class="card-body d-flex flex-column">
          <span class="badge bg-secondary mb-1"><?= htmlspecialchars($p['category_name']) ?></span>
          <h6 class="card-title">
            <a href="/marketplace/product.php?id=<?= $p['id'] ?>" class="text-decoration-none text-dark">
              <?= htmlspecialchars($p['name']) ?>
            </a>
          </h6>
          <div class="mt-auto d-flex justify-content-between align-items-center">
            <span class="fw-bold text-success">$<?= number_format($p['price'], 2) ?></span>
            <span class="badge bg-light text-dark border"><?= htmlspecialchars($p['condition']) ?></span>
          </div>
        </div>
        <div class="card-footer bg-white border-0 pb-3">
          <a href="/marketplace/product.php?id=<?= $p['id'] ?>" class="btn btn-warning btn-sm w-100">
            View Item
          </a>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <div class="text-center mt-4">
    <a href="/marketplace/products.php" class="btn btn-outline-dark">See All Listings →</a>
  </div>
</section>

<!-- ── How It Works ── -->
<section class="bg-light py-5 border-top">
  <div class="container text-center">
    <h2 class="fw-bold mb-4">How It Works</h2>
    <div class="row g-4">
      <div class="col-md-4">
        <i class="bi bi-person-plus fs-1 text-warning"></i>
        <h5 class="mt-2">1. Create an Account</h5>
        <p class="text-muted">Register for free in seconds.</p>
      </div>
      <div class="col-md-4">
        <i class="bi bi-tag fs-1 text-warning"></i>
        <h5 class="mt-2">2. List Your Items</h5>
        <p class="text-muted">Add a photo, description, and price.</p>
      </div>
      <div class="col-md-4">
        <i class="bi bi-cash-stack fs-1 text-warning"></i>
        <h5 class="mt-2">3. Get Paid</h5>
        <p class="text-muted">Buyers add to cart and check out.</p>
      </div>
    </div>
  </div>
</section>

<?php require 'includes/footer.php'; ?>