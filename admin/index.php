<?php
require '../includes/db.php';
require '../includes/header.php';

// Admin guard
if (empty($_SESSION['is_admin'])) {
    $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Access denied.'];
    header("Location: /marketplace/index.php"); exit;
}

// --- Stats ---
$stats = [
    'users'    => $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'products' => $pdo->query("SELECT COUNT(*) FROM products WHERE status='active'")->fetchColumn(),
    'orders'   => $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
    'revenue'  => $pdo->query("SELECT COALESCE(SUM(total_price),0) FROM orders WHERE status != 'cancelled'")->fetchColumn(),
];

// --- Recent orders (latest 10) ---
$recent_orders = $pdo->query("
    SELECT o.*, u.name AS buyer_name
    FROM orders o JOIN users u ON o.user_id = u.id
    ORDER BY o.order_date DESC
    LIMIT 10
")->fetchAll();

// --- All users ---
$users = $pdo->query("SELECT id, name, email, is_admin, created_at FROM users ORDER BY created_at DESC")->fetchAll();

// --- All products ---
$products = $pdo->query("
    SELECT p.*, c.name AS category_name, u.name AS seller_name
    FROM products p
    JOIN categories c ON p.category_id = c.id
    JOIN users u ON p.seller_id = u.id
    ORDER BY p.created_at DESC
    LIMIT 50
")->fetchAll();

// --- Handle order status update ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order'])) {
    $oid    = (int)$_POST['order_id'];
    $status = $_POST['order_status'];
    $allowed = ['pending','processing','shipped','delivered','cancelled'];
    if (in_array($status, $allowed)) {
        $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?")->execute([$status, $oid]);
        $_SESSION['flash'] = ['type' => 'success', 'msg' => "Order #$oid updated to '$status'."];
    }
    header("Location: /marketplace/admin/index.php#orders"); exit;
}

// --- Handle product status update ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_product'])) {
    $pid = (int)$_POST['product_id'];
    $pdo->prepare("UPDATE products SET status='removed' WHERE id = ?")->execute([$pid]);
    $_SESSION['flash'] = ['type' => 'info', 'msg' => 'Listing removed.'];
    header("Location: /marketplace/admin/index.php#products"); exit;
}

$status_colors = [
    'pending'=>'secondary','processing'=>'primary',
    'shipped'=>'info','delivered'=>'success','cancelled'=>'danger'
];
?>

<div class="container-fluid my-4 px-4">
  <h2 class="fw-bold mb-4"><i class="bi bi-speedometer2 me-2"></i>Admin Dashboard</h2>

  <!-- ── Stats Cards ── -->
  <div class="row g-3 mb-5">
    <?php
    $cards = [
      ['Users',           $stats['users'],              'bi-people',        'primary'],
      ['Active Listings', $stats['products'],            'bi-tag',           'warning'],
      ['Total Orders',    $stats['orders'],              'bi-bag',           'info'],
      ['Revenue',         '$'.number_format($stats['revenue'],2), 'bi-cash-stack', 'success'],
    ];
    foreach ($cards as [$label, $val, $icon, $color]):
    ?>
    <div class="col-6 col-xl-3">
      <div class="card shadow-sm border-0 h-100">
        <div class="card-body d-flex align-items-center gap-3">
          <div class="rounded-circle bg-<?= $color ?> bg-opacity-10 p-3">
            <i class="bi <?= $icon ?> fs-3 text-<?= $color ?>"></i>
          </div>
          <div>
            <div class="text-muted small"><?= $label ?></div>
            <div class="fw-bold fs-4"><?= $val ?></div>
          </div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- ── Tabs ── -->
  <ul class="nav nav-tabs mb-4" id="adminTabs">
    <li class="nav-item">
      <a class="nav-link active" data-bs-toggle="tab" href="#orders">
        <i class="bi bi-bag me-1"></i>Orders
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link" data-bs-toggle="tab" href="#products">
        <i class="bi bi-tag me-1"></i>Listings
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link" data-bs-toggle="tab" href="#users">
        <i class="bi bi-people me-1"></i>Users
      </a>
    </li>
  </ul>

  <div class="tab-content">

    <!-- Orders Tab -->
    <div class="tab-pane fade show active" id="orders">
      <div class="card shadow-sm">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-dark">
              <tr><th>#</th><th>Buyer</th><th>Date</th><th>Total</th><th>Status</th><th>Update</th></tr>
            </thead>
            <tbody>
              <?php foreach ($recent_orders as $o): ?>
              <tr>
                <td><?= $o['id'] ?></td>
                <td><?= htmlspecialchars($o['buyer_name']) ?></td>
                <td><?= date('M j, Y', strtotime($o['order_date'])) ?></td>
                <td class="fw-semibold">$<?= number_format($o['total_price'], 2) ?></td>
                <td>
                  <span class="badge bg-<?= $status_colors[$o['status']] ?>">
                    <?= ucfirst($o['status']) ?>
                  </span>
                </td>
                <td>
                  <form method="POST" class="d-flex gap-1">
                    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                    <select name="order_status" class="form-select form-select-sm" style="width:130px">
                      <?php foreach (array_keys($status_colors) as $s): ?>
                        <option value="<?= $s ?>" <?= $o['status']===$s?'selected':'' ?>>
                          <?= ucfirst($s) ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                    <button name="update_order" class="btn btn-sm btn-outline-primary">Save</button>
                  </form>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Products Tab -->
    <div class="tab-pane fade" id="products">
      <div class="card shadow-sm">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-dark">
              <tr><th>Name</th><th>Seller</th><th>Category</th><th>Price</th><th>Status</th><th>Action</th></tr>
            </thead>
            <tbody>
              <?php foreach ($products as $p):
                $sc = ['active'=>'success','sold'=>'secondary','removed'=>'danger'];
              ?>
              <tr>
                <td>
                  <a href="/marketplace/product.php?id=<?= $p['id'] ?>" class="text-decoration-none text-dark fw-semibold">
                    <?= htmlspecialchars($p['name']) ?>
                  </a>
                </td>
                <td><?= htmlspecialchars($p['seller_name']) ?></td>
                <td><?= htmlspecialchars($p['category_name']) ?></td>
                <td>$<?= number_format($p['price'], 2) ?></td>
                <td><span class="badge bg-<?= $sc[$p['status']] ?? 'secondary' ?>"><?= ucfirst($p['status']) ?></span></td>
                <td>
                  <?php if ($p['status'] === 'active'): ?>
                  <form method="POST" onsubmit="return confirm('Remove this listing?')">
                    <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                    <button name="remove_product" class="btn btn-sm btn-outline-danger">
                      <i class="bi bi-slash-circle me-1"></i>Remove
                    </button>
                  </form>
                  <?php else: ?>
                    <span class="text-muted small">—</span>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Users Tab -->
    <div class="tab-pane fade" id="users">
      <div class="card shadow-sm">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-dark">
              <tr><th>#</th><th>Name</th><th>Email</th><th>Role</th><th>Joined</th></tr>
            </thead>
            <tbody>
              <?php foreach ($users as $u): ?>
              <tr>
                <td><?= $u['id'] ?></td>
                <td><?= htmlspecialchars($u['name']) ?></td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td>
                  <?php if ($u['is_admin']): ?>
                    <span class="badge bg-danger">Admin</span>
                  <?php else: ?>
                    <span class="badge bg-secondary">User</span>
                  <?php endif; ?>
                </td>
                <td><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

  </div><!-- /tab-content -->
</div>

<?php require '../includes/footer.php'; ?>