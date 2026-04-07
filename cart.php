<?php
require 'includes/db.php';
require 'includes/header.php';

if (!isset($_SESSION['user_id'])) {
    $_SESSION['flash'] = ['type' => 'warning', 'msg' => 'Please login to view your cart.'];
    header("Location: /marketplace/login.php"); exit;
}

$uid = $_SESSION['user_id'];

// Handle remove
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove'])) {
    $pid = (int)$_POST['remove'];
    $pdo->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?")->execute([$uid, $pid]);
    header("Location: /marketplace/cart.php"); exit;
}

// Handle quantity update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_qty'])) {
    $pid = (int)$_POST['product_id'];
    $qty = max(1, (int)$_POST['quantity']);
    $pdo->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?")->execute([$qty, $uid, $pid]);
    header("Location: /marketplace/cart.php"); exit;
}

// Fetch cart items
$stmt = $pdo->prepare("
    SELECT c.quantity, p.id AS product_id, p.name, p.price, p.image_url, p.stock, p.status
    FROM cart c
    JOIN products p ON c.product_id = p.id
    WHERE c.user_id = ?
");
$stmt->execute([$uid]);
$items = $stmt->fetchAll();

// Keep cart_count in session in sync
$_SESSION['cart_count'] = count($items);

$subtotal = array_sum(array_map(fn($i) => $i['price'] * $i['quantity'], $items));
?>

<div class="container my-5">
  <h2 class="fw-bold mb-4"><i class="bi bi-cart3 me-2"></i>Your Cart</h2>

  <?php if (empty($items)): ?>
    <div class="alert alert-info">
      Your cart is empty. <a href="/marketplace/products.php">Browse listings</a>
    </div>
  <?php else: ?>
  <div class="row g-4">

    <!-- ── Cart Items ── -->
    <div class="col-lg-8">
      <?php foreach ($items as $item): ?>
      <div class="card shadow-sm mb-3">
        <div class="card-body d-flex align-items-center gap-3">
          <a href="/marketplace/product.php?id=<?= $item['product_id'] ?>">
            <img src="<?= htmlspecialchars($item['image_url'] ?: '/marketplace/assets/img/placeholder.png') ?>"
                 style="width:80px;height:80px;object-fit:cover;border-radius:6px"
                 alt="<?= htmlspecialchars($item['name']) ?>">
          </a>

          <div class="flex-grow-1">
            <a href="/marketplace/product.php?id=<?= $item['product_id'] ?>"
               class="fw-semibold text-dark text-decoration-none">
              <?= htmlspecialchars($item['name']) ?>
            </a>
            <?php if ($item['status'] !== 'active' || $item['stock'] <= 0): ?>
              <div><span class="badge bg-danger">Unavailable</span></div>
            <?php endif; ?>
            <div class="text-success fw-bold">$<?= number_format($item['price'], 2) ?></div>
          </div>

          <!-- Qty update -->
          <form method="POST" class="d-flex align-items-center gap-2">
            <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
            <input type="number" name="quantity" value="<?= $item['quantity'] ?>"
                   min="1" max="<?= $item['stock'] ?>"
                   class="form-control form-control-sm" style="width:70px">
            <button name="update_qty" class="btn btn-outline-secondary btn-sm">
              <i class="bi bi-arrow-repeat"></i>
            </button>
          </form>

          <!-- Remove -->
          <form method="POST">
            <input type="hidden" name="remove" value="<?= $item['product_id'] ?>">
            <button class="btn btn-outline-danger btn-sm">
              <i class="bi bi-trash"></i>
            </button>
          </form>

          <div class="fw-bold text-end" style="min-width:70px">
            $<?= number_format($item['price'] * $item['quantity'], 2) ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- ── Summary ── -->
    <div class="col-lg-4">
      <div class="card shadow-sm sticky-top" style="top:80px">
        <div class="card-header bg-dark text-white fw-semibold">Order Summary</div>
        <div class="card-body">
          <div class="d-flex justify-content-between mb-2">
            <span>Subtotal (<?= count($items) ?> item<?= count($items) != 1 ? 's' : '' ?>)</span>
            <strong>$<?= number_format($subtotal, 2) ?></strong>
          </div>
          <hr>
          <div class="d-flex justify-content-between fw-bold fs-5 mb-3">
            <span>Total</span>
            <span class="text-success">$<?= number_format($subtotal, 2) ?></span>
          </div>
          <a href="/marketplace/checkout.php" class="btn btn-warning w-100 fw-semibold btn-lg">
            <i class="bi bi-bag-check me-1"></i>Proceed to Checkout
          </a>
          <a href="/marketplace/products.php" class="btn btn-outline-secondary w-100 mt-2">
            Continue Shopping
          </a>
        </div>
      </div>
    </div>

  </div>
  <?php endif; ?>
</div>

<?php require 'includes/footer.php'; ?>
