<?php
require 'includes/db.php';
require 'includes/header.php';

if (!isset($_SESSION['user_id'])) {
    $_SESSION['flash'] = ['type' => 'warning', 'msg' => 'Please login to view your orders.'];
    header("Location: /marketplace/login.php"); exit;
}

$uid = $_SESSION['user_id'];

// Single order detail view
$detail_order = null;
$detail_items = [];
if (isset($_GET['id'])) {
    $oid = (int)$_GET['id'];
    $chk = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
    $chk->execute([$oid, $uid]);
    $detail_order = $chk->fetch();
    if ($detail_order) {
        $di = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $di->execute([$oid]);
        $detail_items = $di->fetchAll();
    }
}

// All orders list
$stmt = $pdo->prepare("
    SELECT o.*, COUNT(oi.id) AS item_count
    FROM orders o
    LEFT JOIN order_items oi ON o.id = oi.order_id
    WHERE o.user_id = ?
    GROUP BY o.id
    ORDER BY o.order_date DESC
");
$stmt->execute([$uid]);
$orders = $stmt->fetchAll();

$status_colors = [
    'pending'    => 'secondary',
    'processing' => 'primary',
    'shipped'    => 'info',
    'delivered'  => 'success',
    'cancelled'  => 'danger',
];
?>

<div class="container my-5">
  <h2 class="fw-bold mb-4"><i class="bi bi-bag me-2"></i>My Orders</h2>

  <!-- ── Single Order Detail ── -->
  <?php if ($detail_order): ?>
    <div class="mb-3">
      <a href="/marketplace/orders.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Back to Orders
      </a>
    </div>
    <div class="card shadow-sm mb-4">
      <div class="card-header d-flex justify-content-between align-items-center">
        <strong>Order #<?= $detail_order['id'] ?></strong>
        <span class="badge bg-<?= $status_colors[$detail_order['status']] ?? 'secondary' ?>">
          <?= ucfirst($detail_order['status']) ?>
        </span>
      </div>
      <div class="card-body">
        <p class="text-muted mb-3">
          Placed on <?= date('F j, Y \a\t g:i A', strtotime($detail_order['order_date'])) ?>
        </p>
        <table class="table table-bordered">
          <thead class="table-light">
            <tr>
              <th>Item</th>
              <th class="text-end">Unit Price</th>
              <th class="text-center">Qty</th>
              <th class="text-end">Subtotal</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($detail_items as $i): ?>
            <tr>
              <td><?= htmlspecialchars($i['product_name']) ?></td>
              <td class="text-end">$<?= number_format($i['product_price'], 2) ?></td>
              <td class="text-center"><?= $i['quantity'] ?></td>
              <td class="text-end">$<?= number_format($i['product_price'] * $i['quantity'], 2) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr class="table-light">
              <th colspan="3" class="text-end">Total</th>
              <th class="text-end text-success">$<?= number_format($detail_order['total_price'], 2) ?></th>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>

  <!-- ── Orders List ── -->
  <?php elseif (empty($orders)): ?>
    <div class="text-center py-5">
      <i class="bi bi-bag-x display-1 text-muted"></i>
      <h4 class="mt-3 text-muted">No orders yet</h4>
      <a href="/marketplace/products.php" class="btn btn-warning mt-3">Start Shopping</a>
    </div>

  <?php else: ?>
    <div class="card shadow-sm">
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead class="table-dark">
            <tr>
              <th>#</th>
              <th>Date</th>
              <th>Items</th>
              <th>Total</th>
              <th>Status</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($orders as $o): ?>
            <tr>
              <td class="fw-semibold"><?= $o['id'] ?></td>
              <td><?= date('M j, Y', strtotime($o['order_date'])) ?></td>
              <td><?= $o['item_count'] ?> item<?= $o['item_count'] != 1 ? 's' : '' ?></td>
              <td class="fw-semibold">$<?= number_format($o['total_price'], 2) ?></td>
              <td>
                <span class="badge bg-<?= $status_colors[$o['status']] ?? 'secondary' ?>">
                  <?= ucfirst($o['status']) ?>
                </span>
              </td>
              <td>
                <a href="/marketplace/orders.php?id=<?= $o['id'] ?>"
                   class="btn btn-sm btn-outline-dark">
                  <i class="bi bi-eye me-1"></i>View
                </a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php require 'includes/footer.php'; ?>