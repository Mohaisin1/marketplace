<?php
require 'includes/db.php';
require 'includes/header.php';

if (!isset($_SESSION['user_id'])) {
    $_SESSION['flash'] = ['type' => 'warning', 'msg' => 'Please login to checkout.'];
    header("Location: /marketplace/login.php"); exit;
}

$uid = $_SESSION['user_id'];

// Fetch cart
$stmt = $pdo->prepare("
    SELECT c.quantity, p.id AS product_id, p.name, p.price,
           p.image_url, p.stock, p.status
    FROM cart c
    JOIN products p ON c.product_id = p.id
    WHERE c.user_id = ?
");
$stmt->execute([$uid]);
$items = $stmt->fetchAll();

if (empty($items)) {
    header("Location: /marketplace/cart.php"); exit;
}

// Block if any item unavailable
foreach ($items as $i) {
    if ($i['status'] !== 'active' || $i['stock'] < $i['quantity']) {
        $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Some items are unavailable. Please review your cart.'];
        header("Location: /marketplace/cart.php"); exit;
    }
}

$subtotal = array_sum(array_map(fn($i) => $i['price'] * $i['quantity'], $items));
$errors   = [];

// --- Handle POST (place order) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['full_name']  ?? '');
    $address = trim($_POST['address']    ?? '');
    $city    = trim($_POST['city']       ?? '');
    $zip     = trim($_POST['zip']        ?? '');
    $card    = trim($_POST['card']       ?? '');  // demo only — never store real cards

    if (empty($name))    $errors[] = 'Full name is required.';
    if (empty($address)) $errors[] = 'Address is required.';
    if (empty($city))    $errors[] = 'City is required.';
    if (empty($zip))     $errors[] = 'Postal/ZIP code is required.';
    if (strlen(preg_replace('/\D/', '', $card)) < 16) $errors[] = 'Enter a valid 16-digit card number.';

    if (empty($errors)) {
        // Wrap in transaction so either everything saves or nothing does
        $pdo->beginTransaction();
        try {
            // Create order
            $ins = $pdo->prepare("INSERT INTO orders (user_id, total_price, status) VALUES (?, ?, 'pending')");
            $ins->execute([$uid, $subtotal]);
            $order_id = $pdo->lastInsertId();

            // Insert order items + decrement stock
            $insItem = $pdo->prepare("
                INSERT INTO order_items (order_id, product_id, product_name, product_price, quantity)
                VALUES (?, ?, ?, ?, ?)
            ");
            $decStock = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
            $autoSold = $pdo->prepare("UPDATE products SET status='sold' WHERE id = ? AND stock <= 0");

            foreach ($items as $i) {
                $insItem->execute([$order_id, $i['product_id'], $i['name'], $i['price'], $i['quantity']]);
                $decStock->execute([$i['quantity'], $i['product_id']]);
                $autoSold->execute([$i['product_id']]);
            }

            // Clear cart
            $pdo->prepare("DELETE FROM cart WHERE user_id = ?")->execute([$uid]);
            $_SESSION['cart_count'] = 0;

            $pdo->commit();
            $_SESSION['flash'] = ['type' => 'success', 'msg' => "Order #$order_id placed successfully! Thank you."];
            header("Location: /marketplace/orders.php"); exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Something went wrong placing your order. Please try again.';
        }
    }
}
?>

<div class="container my-5">
  <h2 class="fw-bold mb-4"><i class="bi bi-credit-card me-2"></i>Checkout</h2>

  <?php if ($errors): ?>
    <div class="alert alert-danger">
      <ul class="mb-0"><?php foreach ($errors as $e) echo "<li>" . htmlspecialchars($e) . "</li>"; ?></ul>
    </div>
  <?php endif; ?>

  <div class="row g-4">

    <!-- ── Checkout Form ── -->
    <div class="col-lg-7">
      <form method="POST" novalidate id="checkoutForm">

        <!-- Shipping -->
        <div class="card shadow-sm mb-4">
          <div class="card-header bg-dark text-white fw-semibold">
            <i class="bi bi-geo-alt me-1"></i>Shipping Information
          </div>
          <div class="card-body row g-3">
            <div class="col-12">
              <label class="form-label">Full Name</label>
              <input type="text" name="full_name" class="form-control"
                     value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" required>
            </div>
            <div class="col-12">
              <label class="form-label">Street Address</label>
              <input type="text" name="address" class="form-control"
                     value="<?= htmlspecialchars($_POST['address'] ?? '') ?>" required>
            </div>
            <div class="col-7">
              <label class="form-label">City</label>
              <input type="text" name="city" class="form-control"
                     value="<?= htmlspecialchars($_POST['city'] ?? '') ?>" required>
            </div>
            <div class="col-5">
              <label class="form-label">Postal / ZIP</label>
              <input type="text" name="zip" class="form-control"
                     value="<?= htmlspecialchars($_POST['zip'] ?? '') ?>" required>
            </div>
          </div>
        </div>

        <!-- Payment (demo) -->
        <div class="card shadow-sm mb-4">
          <div class="card-header bg-dark text-white fw-semibold">
            <i class="bi bi-wallet2 me-1"></i>Payment Details
            <span class="badge bg-warning text-dark ms-2">Demo Only</span>
          </div>
          <div class="card-body row g-3">
            <div class="col-12">
              <label class="form-label">Card Number</label>
              <input type="text" name="card" id="cardNum" class="form-control"
                     placeholder="1234 5678 9012 3456" maxlength="19"
                     value="<?= htmlspecialchars($_POST['card'] ?? '') ?>" required>
            </div>
            <div class="col-6">
              <label class="form-label">Expiry</label>
              <input type="text" name="expiry" class="form-control"
                     placeholder="MM/YY" maxlength="5">
            </div>
            <div class="col-6">
              <label class="form-label">CVV</label>
              <input type="text" name="cvv" class="form-control"
                     placeholder="123" maxlength="4">
            </div>
          </div>
        </div>

        <button class="btn btn-warning btn-lg w-100 fw-semibold" type="submit">
          <i class="bi bi-bag-check me-1"></i>Place Order — $<?= number_format($subtotal, 2) ?>
        </button>
      </form>
    </div>

    <!-- ── Order Summary ── -->
    <div class="col-lg-5">
      <div class="card shadow-sm sticky-top" style="top:80px">
        <div class="card-header bg-dark text-white fw-semibold">Order Summary</div>
        <ul class="list-group list-group-flush">
          <?php foreach ($items as $i): ?>
          <li class="list-group-item d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-2">
              <img src="<?= htmlspecialchars($i['image_url'] ?: '/assets/img/placeholder.png') ?>"
                   style="width:40px;height:40px;object-fit:cover;border-radius:4px"
                   alt="">
              <span><?= htmlspecialchars($i['name']) ?>
                <small class="text-muted">×<?= $i['quantity'] ?></small>
              </span>
            </div>
            <strong>$<?= number_format($i['price'] * $i['quantity'], 2) ?></strong>
          </li>
          <?php endforeach; ?>
          <li class="list-group-item d-flex justify-content-between fw-bold fs-5">
            <span>Total</span>
            <span class="text-success">$<?= number_format($subtotal, 2) ?></span>
          </li>
        </ul>
      </div>
    </div>

  </div>
</div>

<script>
// Auto-format card number with spaces
document.getElementById('cardNum').addEventListener('input', function () {
    let v = this.value.replace(/\D/g, '').substring(0, 16);
    this.value = v.match(/.{1,4}/g)?.join(' ') ?? v;
});
</script>

<?php require 'includes/footer.php'; ?>