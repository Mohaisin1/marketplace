<?php
require 'includes/db.php';
require 'includes/header.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header("Location: /marketplace/products.php"); exit; }

// Fetch product with seller + category info
$stmt = $pdo->prepare("
    SELECT p.*, c.name AS category_name, u.name AS seller_name
    FROM products p
    JOIN categories c ON p.category_id = c.id
    JOIN users u      ON p.seller_id   = u.id
    WHERE p.id = ? AND p.status = 'active'
");
$stmt->execute([$id]);
$p = $stmt->fetch();

if (!$p) {
    $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Listing not found or no longer available.'];
    header("Location: /marketplace/products.php"); exit;
}

// Fetch extra images (bonus feature)
$images = $pdo->prepare("SELECT image_url FROM product_images WHERE product_id = ? ORDER BY sort_order");
$images->execute([$id]);
$extra_images = $images->fetchAll(PDO::FETCH_COLUMN);

// Fetch reviews
$rev_stmt = $pdo->prepare("
    SELECT r.*, u.name AS reviewer
    FROM reviews r JOIN users u ON r.user_id = u.id
    WHERE r.product_id = ? ORDER BY r.created_at DESC
");
$rev_stmt->execute([$id]);
$reviews = $rev_stmt->fetchAll();
$avg_rating = count($reviews)
    ? round(array_sum(array_column($reviews, 'rating')) / count($reviews), 1)
    : null;

// Handle Add to Cart POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['flash'] = ['type' => 'warning', 'msg' => 'Please login to add items to your cart.'];
        header("Location: /marketplace/login.php"); exit;
    }
    $qty = max(1, (int)$_POST['quantity']);
    $ins = $pdo->prepare("
        INSERT INTO cart (user_id, product_id, quantity)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)
    ");
    $ins->execute([$_SESSION['user_id'], $id, $qty]);
    $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Item added to cart!'];
    header("Location: /marketplace/cart.php"); exit;
}
?>

<div class="container my-5">
  <!-- Breadcrumb -->
  <nav aria-label="breadcrumb" class="mb-4">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="/marketplace/index.php">Home</a></li>
      <li class="breadcrumb-item"><a href="/marketplace/products.php">Browse</a></li>
      <li class="breadcrumb-item">
        <a href="/marketplace/products.php?category=<?= $p['category_id'] ?>"><?= htmlspecialchars($p['category_name']) ?></a>
      </li>
      <li class="breadcrumb-item active"><?= htmlspecialchars($p['name']) ?></li>
    </ol>
  </nav>

  <div class="row g-5">
    <!-- ── Images ── -->
    <div class="col-md-6">
      <?php
        $all_images = array_filter(array_merge([$p['image_url']], $extra_images));
        $main_img   = $all_images[0] ?? '/assets/img/placeholder.png';
      ?>
      <img src="<?= htmlspecialchars($main_img) ?>"
           class="img-fluid rounded shadow mb-3 w-100"
           style="max-height:400px;object-fit:cover;"
           id="mainImage" alt="<?= htmlspecialchars($p['name']) ?>">

      <?php if (count($all_images) > 1): ?>
      <div class="d-flex gap-2 flex-wrap">
        <?php foreach ($all_images as $img): ?>
          <img src="<?= htmlspecialchars($img) ?>"
               class="rounded border img-thumbnail thumb-alt"
               style="width:70px;height:70px;object-fit:cover;cursor:pointer;"
               onclick="document.getElementById('mainImage').src=this.src"
               alt="product image">
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>

    <!-- ── Details ── -->
    <div class="col-md-6">
      <span class="badge bg-secondary mb-2"><?= htmlspecialchars($p['category_name']) ?></span>
      <h2 class="fw-bold"><?= htmlspecialchars($p['name']) ?></h2>

      <?php if ($avg_rating): ?>
      <div class="mb-2">
        <?php for ($i = 1; $i <= 5; $i++): ?>
          <i class="bi bi-star<?= $i <= $avg_rating ? '-fill' : ($i - 0.5 <= $avg_rating ? '-half' : '') ?> text-warning"></i>
        <?php endfor; ?>
        <small class="text-muted ms-1">(<?= count($reviews) ?> review<?= count($reviews) != 1 ? 's' : '' ?>)</small>
      </div>
      <?php endif; ?>

      <h3 class="text-success fw-bold my-3">$<?= number_format($p['price'], 2) ?></h3>

      <table class="table table-sm table-borderless w-auto mb-3">
        <tr><th class="text-muted pe-3">Condition</th><td><?= htmlspecialchars($p['condition']) ?></td></tr>
        <tr><th class="text-muted pe-3">Stock</th>
            <td><?= $p['stock'] > 0 ? "<span class='text-success'>{$p['stock']} available</span>" : "<span class='text-danger'>Out of stock</span>" ?></td></tr>
        <tr><th class="text-muted pe-3">Seller</th><td><?= htmlspecialchars($p['seller_name']) ?></td></tr>
      </table>

      <p><?= nl2br(htmlspecialchars($p['description'])) ?></p>

      <?php if ($p['stock'] > 0): ?>
      <form method="POST">
        <div class="d-flex align-items-center gap-3 mb-3">
          <label class="fw-semibold">Qty:</label>
          <input type="number" name="quantity" value="1" min="1"
                 max="<?= $p['stock'] ?>" class="form-control" style="width:80px;">
        </div>
        <button type="submit" name="add_to_cart" class="btn btn-warning btn-lg me-2">
          <i class="bi bi-cart-plus me-1"></i>Add to Cart
        </button>
        <a href="/marketplace/products.php" class="btn btn-outline-secondary btn-lg">Back</a>
      </form>
      <?php else: ?>
        <div class="alert alert-secondary">This item is out of stock.</div>
      <?php endif; ?>
    </div>
  </div>

  <!-- ── Reviews ── -->
  <hr class="my-5">
  <h4 class="fw-bold mb-4">Customer Reviews</h4>

  <?php if (empty($reviews)): ?>
    <p class="text-muted">No reviews yet.</p>
  <?php else: ?>
    <?php foreach ($reviews as $r): ?>
    <div class="card mb-3 shadow-sm">
      <div class="card-body">
        <div class="d-flex justify-content-between">
          <strong><?= htmlspecialchars($r['reviewer']) ?></strong>
          <small class="text-muted"><?= date('M j, Y', strtotime($r['created_at'])) ?></small>
        </div>
        <div>
          <?php for ($i = 1; $i <= 5; $i++): ?>
            <i class="bi bi-star<?= $i <= $r['rating'] ? '-fill' : '' ?> text-warning"></i>
          <?php endfor; ?>
        </div>
        <p class="mb-0 mt-1"><?= nl2br(htmlspecialchars($r['comment'])) ?></p>
      </div>
    </div>
    <?php endforeach; ?>
  <?php endif; ?>

  <!-- Leave a review (logged in, non-seller only) -->
  <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] != $p['seller_id']): ?>
  <div class="card shadow-sm mt-4">
    <div class="card-header fw-semibold">Leave a Review</div>
    <div class="card-body">
      <form method="POST" action="/marketplace/review_submit.php">
        <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
        <div class="mb-3">
          <label class="form-label">Rating</label>
          <select name="rating" class="form-select w-auto" required>
            <?php for ($i = 5; $i >= 1; $i--): ?>
              <option value="<?= $i ?>"><?= $i ?> Star<?= $i > 1 ? 's' : '' ?></option>
            <?php endfor; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Comment</label>
          <textarea name="comment" class="form-control" rows="3" placeholder="Share your experience…"></textarea>
        </div>
        <button class="btn btn-warning">Submit Review</button>
      </form>
    </div>
  </div>
  <?php endif; ?>
</div>

<?php require 'includes/footer.php'; ?>