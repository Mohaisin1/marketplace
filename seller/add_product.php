<?php
require '../includes/db.php';
require '../includes/header.php';

if (!isset($_SESSION['user_id'])) { header("Location: /marketplace/login.php"); exit; }

$uid        = $_SESSION['user_id'];
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$conditions = ['New', 'Like New', 'Good', 'Fair', 'Poor'];
$errors     = [];
$data       = ['name'=>'','description'=>'','price'=>'','stock'=>1,'category_id'=>'','condition'=>'Good','image_url'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'name'        => trim($_POST['name']        ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'price'       => $_POST['price']            ?? '',
        'stock'       => (int)($_POST['stock']      ?? 1),
        'category_id' => (int)($_POST['category_id']?? 0),
        'condition'   => $_POST['condition']        ?? 'Good',
        'image_url'   => '',
    ];

    // Handle file upload
    if (!empty($_FILES['image']['name'])) {
        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        $finfo   = finfo_open(FILEINFO_MIME_TYPE);
        $mime    = finfo_file($finfo, $_FILES['image']['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mime, $allowed)) {
            $errors[] = 'Image must be JPG, PNG, WEBP, or GIF.';
        } elseif ($_FILES['image']['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Image must be under 2 MB.';
        } else {
            $ext  = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $name = bin2hex(random_bytes(8)) . '.' . strtolower($ext);
            $dest = __DIR__ . '/../assets/img/uploads/' . $name;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                $data['image_url'] = '/marketplace/assets/img/uploads/' . $name;
            } else {
                $errors[] = 'Failed to save the image. Check folder permissions.';
            }
        }
    }

    if (empty($data['name']))                                    $errors[] = 'Product name is required.';
    if (!is_numeric($data['price']) || $data['price'] <= 0)     $errors[] = 'Enter a valid price greater than 0.';
    if ($data['category_id'] < 1)                               $errors[] = 'Please select a category.';
    if ($data['stock'] < 0)                                     $errors[] = 'Stock cannot be negative.';

    if (empty($errors)) {
        $ins = $pdo->prepare("
            INSERT INTO products (seller_id, category_id, name, description, price, image_url, `condition`, stock)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $ins->execute([
            $uid, $data['category_id'], $data['name'], $data['description'],
            $data['price'], $data['image_url'], $data['condition'], $data['stock']
        ]);
        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Listing created!'];
        header("Location: /marketplace/seller/index.php"); exit;
    }
}
?>

<div class="container my-5" style="max-width:700px">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold mb-0"><i class="bi bi-plus-circle me-2"></i>Add New Listing</h2>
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
      <form method="POST" enctype="multipart/form-data" novalidate id="productForm">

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

        <!-- Image upload + live preview -->
        <div class="mb-4">
          <label class="form-label fw-semibold">Product Image</label>
          <input type="file" name="image" id="imageInput" class="form-control"
                 accept="image/jpeg,image/png,image/webp,image/gif">
          <div class="form-text">JPG, PNG, WEBP or GIF — max 2 MB.</div>
          <div class="mt-2">
            <img id="imagePreview" src="" alt="Preview" class="rounded border"
                 style="height:120px;object-fit:cover;display:none;">
          </div>
        </div>

        <div class="d-flex gap-2">
          <button class="btn btn-warning fw-semibold px-4" type="submit">
            <i class="bi bi-check-lg me-1"></i>Publish Listing
          </button>
          <a href="/marketplace/seller/index.php" class="btn btn-outline-secondary">Cancel</a>
        </div>

      </form>
    </div>
  </div>
</div>

<script>
document.getElementById('imageInput').addEventListener('change', function () {
  const preview = document.getElementById('imagePreview');
  const file = this.files[0];
  if (file) {
    preview.src = URL.createObjectURL(file);
    preview.style.display = 'block';
  } else {
    preview.style.display = 'none';
  }
});
</script>

<?php require '../includes/footer.php'; ?>