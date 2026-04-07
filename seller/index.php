<?php
require '../includes/db.php';
require '../includes/header.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: /marketplace/login.php"); exit;
}

$uid = $_SESSION['user_id'];

// Fetch this seller's listings
$stmt = $pdo->prepare("
    SELECT p.*, c.name AS category_name
    FROM products p
    JOIN categories c ON p.category_id = c.id
    WHERE p.seller_id = ?
    ORDER BY p.created_at DESC
");
$stmt->execute([$uid]);
$listings = $stmt->fetchAll();

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $did = (int)$_POST['delete_id'];
    $pdo->prepare("DELETE FROM products WHERE id = ? AND seller_id = ?")->execute([$did, $uid]);
    $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Listing deleted.'];
    header("Location: /marketplace/seller/index.php"); exit;
}
?>

<div class="container my-5">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold mb-0"><i class="bi bi-shop me-2"></i>My Listings</h2>
    <a href="/marketplace/seller/add_product.php" class="btn btn-warning">
      <i class="bi bi-plus-circle me-1"></i>Add New Listing
    </a>
  </div>

  <?php if (empty($listings)): ?>
    <div class="text-center py-5">
      <i class="bi bi-box-seam display-1 text-muted"></i>
      <h4 class="mt-3 text-muted">No listings yet</h4>
      <a href="/marketplace/seller/add_product.php" class="btn btn-warning mt-3">Add Your First Item</a>
    </div>
  <?php else: ?>
    <div class="card shadow-sm">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-dark">
            <tr>
              <th>Item</th>
              <th>Category</th>
              <th>Price</th>
              <th>Condition</th>
              <th>Stock</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($listings as $p): ?>
            <tr>
              <td class="d-flex align-items-center gap-2">
                <img src="<?= htmlspecialchars($p['image_url'] ?: '/assets/img/placeholder.png') ?>"
                     style="width:45px;height:45px;object-fit:cover;border-radius:6px" alt="">
                <a href="/marketplace/product.php?id=<?= $p['id'] ?>" class="text-decoration-none text-dark fw-semibold">
                  <?= htmlspecialchars($p['name']) ?>
                </a>
              </td>
              <td><?= htmlspecialchars($p['category_name']) ?></td>
              <td class="text-success fw-semibold">$<?= number_format($p['price'], 2) ?></td>
              <td><?= htmlspecialchars($p['condition']) ?></td>
              <td><?= $p['stock'] ?></td>
              <td>
                <?php $sc = ['active'=>'success','sold'=>'secondary','removed'=>'danger'];?>
                <span class="badge bg-<?= $sc[$p['status']] ?? 'secondary' ?>">
                  <?= ucfirst($p['status']) ?>
                </span>
              </td>
              <td>
                <a href="/marketplace/seller/edit_product.php?id=<?= $p['id'] ?>"
                   class="btn btn-sm btn-outline-primary me-1">
                  <i class="bi bi-pencil"></i>
                </a>
                <form method="POST" class="d-inline"
                      onsubmit="return confirm('Delete this listing?')">
                  <input type="hidden" name="delete_id" value="<?= $p['id'] ?>">
                  <button class="btn btn-sm btn-outline-danger">
                    <i class="bi bi-trash3"></i>
                  </button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php require '../includes/footer.php'; ?>