<?php
require '../includes/db.php';
require '../includes/header.php';

if (!isset($_SESSION['user_id'])) { header("Location: /marketplace/login.php"); exit; }

$uid = $_SESSION['user_id'];
$pid = (int)($_GET['id'] ?? 0);

// Load product — ensure it belongs to this seller
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND seller_id = ?");
$stmt->execute([$pid, $uid]);
$product = $stmt->fetch();

if (!$product) {
    $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Listing not found or access denied.'];
    header("Location: /marketplace/seller/index.php"); exit;
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$conditions = ['New', 'Like New', 'Good', 'Fair', 'Poor'];
$errors     = [];

// Populate $data from existing product (shown on first load)
$data = [
    'name'        => $product['name'],
    'description' => $product['description'],
    'price'       => $product['price'],
    'stock'       => $product['stock'],
    'category_id' => $product['category_id'],
    'condition'   => $product['condition'],
    'image_url'   => $product['image_url'],
    'status'      => $product['status'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'name'        => trim($_POST['name']        ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'price'       => $_POST['price']            ?? '',
        'stock'       => (int)($_POST['stock']      ?? 0),
        'category_id' => (int)($_POST['category_id']?? 0),
        'condition'   => $_POST['condition']        ?? 'Good',
        'image_url'   => trim($_POST['image_url']   ?? ''),
        'status'      => $_POST['status']           ?? 'active',
    ];

    // Validation
    if (empty($data['name']))                                    $errors[] = 'Product name is required.';
    if (!is_numeric($data['price']) || $data['price'] <= 0)     $errors[] = 'Enter a valid price greater than 0.';
    if ($data['category_id'] < 1)                               $errors[] = 'Please select a category.';
    if ($data['stock'] < 0)                                     $errors[] = 'Stock cannot be negative.';
    $allowed_statuses = ['active', 'sold', 'removed'];
    if (!in_array($data['status'], $allowed_statuses))          $errors[] = 'Invalid status.';

    if (empty($errors)) {
        $upd = $pdo->prepare("
            UPDATE products
            SET name        = ?,
                description = ?,
                price       = ?,
                stock       = ?,
                category_id = ?,
                `condition` = ?,
                image_url   = ?,
                status      = ?
            WHERE id = ? AND seller_id = ?
        ");
        $upd->execute([
            $data['name'], $data['description'], $data['price'],
            $data['stock'], $data['category_id'], $data['condition'],
            $data['image_url'], $data['status'],
            $pid, $uid
        ]);
        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Listing updated successfully.'];
        header("Location: /marketplace/seller/index.php"); exit;
    }
}
?>

<div class="container my-5" style="max-width:700px">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold mb-0"><i class="bi bi-pencil-square me-2"></i>Edit Listing</h2>
    <a href="/marketplace/seller/index.php" class="btn btn-outline-secondary btn-sm">
      <i class="bi bi-arrow-left me-1"></i>Back
    </a>
  </div>

  <?php if ($errors): ?>
    <div class="alert alert-danger">
      <ul class="mb-0"><?php foreach ($errors as $e) echo "<li>" . htmlspecialchars($e) . "</li>"; ?></ul>
    </div>
  <?php endif; ?>

  <div class="card shadow-sm">
    <div class="card-body p-4">
      <form method="POST" novalidate id="productForm">

        <!-- Name -->
        <div class="mb-3">
          <label class="form-label fw-semibold">Product Name</label>
          <input type="text" name="name" class="form-control"
                 value="<?= htmlspecialchars($data['name']) ?>" required>
        </div>

        <!-- Description -->
        <div class="mb-3">
          <label class="form-label fw-semibold">Description</label>
          <textarea name="description" class="form-control" rows="4"><?= htmlspecialchars($data['description']) ?></textarea>
        </div>

        <!-- Price / Stock / Condition -->
        <div class="row g-3 mb-3">
          <div class="col-md-4">
            <label class="form-label fw-semibold">Price ($)</label>
            <input type="number" name="price" class="form-control"
                   value="<?= htmlspecialchars($data['price']) ?>"
                   min="0.01" step="0.01" required>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold">Stock</label>
            <input type="number" name="stock" class="form-control"
                   value="<?= (int)$data['stock'] ?>" min="0" required>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold">Condition</label>
            <select name="condition" class="form-select" required>
              <?php foreach ($conditions as $c): ?>
                <option value="<?= $c ?>" <?= $data['condition'] === $c ? 'selected' : '' ?>>
                  <?= $c ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <!-- Category -->
        <div class="mb-3">
          <label class="form-label fw-semibold">Category</label>
          <select name="category_id" class="form-select" required>
            <option value="">— Select —</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= $cat['id'] ?>"
                <?= $data['category_id'] == $cat['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($cat['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Image URL + live preview -->
        <div class="mb-3">
          <label class="form-label fw-semibold">Image URL</label>
          <input type="url" name="image_url" id="imageUrlInput" class="form-control"
                 placeholder="https://example.com/image.jpg"
                 value="<?= htmlspecialchars($data['image_url']) ?>">
          <div class="mt-2">
            <img id="imagePreview"
                 src="<?= htmlspecialchars($data['image_url'] ?: '/assets/img/placeholder.png') ?>"
                 alt="Preview"
                 class="rounded border"
                 style="height:120px;object-fit:cover;display:<?= $data['image_url'] ? 'block' : 'none' ?>">
          </div>
        </div>

        <!-- Listing Status -->
        <div class="mb-4">
          <label class="form-label fw-semibold">Listing Status</label>
          <select name="status" class="form-select">
            <option value="active"  <?= $data['status']==='active'  ?'selected':'' ?>>Active</option>
            <option value="sold"    <?= $data['status']==='sold'    ?'selected':'' ?>>Sold</option>
            <option value="removed" <?= $data['status']==='removed' ?'selected':'' ?>>Removed</option>
          </select>
        </div>

        <div class="d-flex gap-2">
          <button class="btn btn-warning fw-semibold px-4" type="submit">
            <i class="bi bi-check-lg me-1"></i>Save Changes
          </button>
          <a href="/marketplace/seller/index.php" class="btn btn-outline-secondary">Cancel</a>
        </div>

      </form>
    </div>
  </div>
</div>

<script>
// Live image preview
const imgInput   = document.getElementById('imageUrlInput');
const imgPreview = document.getElementById('imagePreview');

imgInput.addEventListener('input', function () {
    const url = this.value.trim();
    if (url) {
        imgPreview.src   = url;
        imgPreview.style.display = 'block';
        imgPreview.onerror = () => {
            imgPreview.src = '/assets/img/placeholder.png';
        };
    } else {
        imgPreview.style.display = 'none';
    }
});
</script>

<?php require '../includes/footer.php'; ?>