<?php
require 'includes/db.php';
require 'includes/header.php';

// --- Filters from GET ---
$q        = trim($_GET['q']        ?? '');
$cat_id   = (int)($_GET['category'] ?? 0);
$cond     = $_GET['condition']      ?? '';
$min      = (float)($_GET['min']    ?? 0);
$max      = (float)($_GET['max']    ?? 0);
$sort     = $_GET['sort']           ?? 'newest';

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$conditions = ['Like New', 'Good', 'Fair', 'Poor', 'New'];

// --- Build query dynamically ---
$where  = ["p.status = 'active'", "p.stock > 0"];
$params = [];

if ($q) {
    $where[]    = "(p.name LIKE ? OR p.description LIKE ?)";
    $params[]   = "%$q%";
    $params[]   = "%$q%";
}
if ($cat_id) {
    $where[]  = "p.category_id = ?";
    $params[] = $cat_id;
}
if ($cond) {
    $where[]  = "p.condition = ?";
    $params[] = $cond;
}
if ($min > 0) {
    $where[]  = "p.price >= ?";
    $params[] = $min;
}
if ($max > 0) {
    $where[]  = "p.price <= ?";
    $params[] = $max;
}

$order = match($sort) {
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'oldest'     => 'p.created_at ASC',
    default      => 'p.created_at DESC',
};

$sql = "SELECT p.*, c.name AS category_name
        FROM products p
        JOIN categories c ON p.category_id = c.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY $order";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();
?>

<div class="container my-5">
  <div class="row g-4">

    <!-- ── Sidebar Filters ── -->
    <aside class="col-lg-3">
      <div class="card shadow-sm">
        <div class="card-header bg-dark text-white fw-semibold">
          <i class="bi bi-funnel me-1"></i>Filter Listings
        </div>
        <div class="card-body">
          <form method="GET" action="/marketplace/products.php">
            <!-- Search -->
            <div class="mb-3">
              <label class="form-label fw-semibold">Keyword</label>
              <input type="text" name="q" class="form-control"
                     placeholder="Search…" value="<?= htmlspecialchars($q) ?>">
            </div>

            <!-- Category -->
            <div class="mb-3">
              <label class="form-label fw-semibold">Category</label>
              <select name="category" class="form-select">
                <option value="">All Categories</option>
                <?php foreach ($categories as $c): ?>
                  <option value="<?= $c['id'] ?>" <?= $cat_id == $c['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($c['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <!-- Condition -->
            <div class="mb-3">
              <label class="form-label fw-semibold">Condition</label>
              <select name="condition" class="form-select">
                <option value="">Any Condition</option>
                <?php foreach ($conditions as $c): ?>
                  <option value="<?= $c ?>" <?= $cond === $c ? 'selected' : '' ?>><?= $c ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <!-- Price Range -->
            <div class="mb-3">
              <label class="form-label fw-semibold">Price Range ($)</label>
              <div class="d-flex gap-2">
                <input type="number" name="min" class="form-control" placeholder="Min"
                       min="0" step="0.01" value="<?= $min ?: '' ?>">
                <input type="number" name="max" class="form-control" placeholder="Max"
                       min="0" step="0.01" value="<?= $max ?: '' ?>">
              </div>
            </div>

            <!-- Sort -->
            <div class="mb-3">
              <label class="form-label fw-semibold">Sort By</label>
              <select name="sort" class="form-select">
                <option value="newest"     <?= $sort==='newest'     ?'selected':'' ?>>Newest First</option>
                <option value="oldest"     <?= $sort==='oldest'     ?'selected':'' ?>>Oldest First</option>
                <option value="price_asc"  <?= $sort==='price_asc'  ?'selected':'' ?>>Price: Low → High</option>
                <option value="price_desc" <?= $sort==='price_desc' ?'selected':'' ?>>Price: High → Low</option>
              </select>
            </div>

            <button class="btn btn-warning w-100">Apply Filters</button>
            <a href="/marketplace/products.php" class="btn btn-outline-secondary w-100 mt-2">Reset</a>
          </form>
        </div>
      </div>
    </aside>

    <!-- ── Product Grid ── -->
    <main class="col-lg-9">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold mb-0">
          <?= $q ? "Results for \"" . htmlspecialchars($q) . "\"" : "All Listings" ?>
        </h4>
        <span class="text-muted"><?= count($products) ?> item(s) found</span>
      </div>

      <?php if (empty($products)): ?>
        <div class="alert alert-info">No listings match your filters.</div>
      <?php else: ?>
      <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-4">
        <?php foreach ($products as $p): ?>
        <div class="col">
          <div class="card h-100 shadow-sm product-card">
            <a href="/marketplace/product.php?id=<?= $p['id'] ?>">
              <img src="<?= htmlspecialchars($p['image_url'] ?: '/assets/img/placeholder.png') ?>"
                   class="card-img-top product-thumb"
                   alt="<?= htmlspecialchars($p['name']) ?>">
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
              <a href="/marketplace/product.php?id=<?= $p['id'] ?>" class="btn btn-warning btn-sm w-100">View Item</a>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </main>

  </div>
</div>

<?php require 'includes/footer.php'; ?>