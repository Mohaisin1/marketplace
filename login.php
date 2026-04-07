<?php
require 'includes/db.php';
require 'includes/header.php';

if (isset($_SESSION['user_id'])) { header("Location: /marketplace/index.php"); exit; }

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']    ?? '');
    $pass  = $_POST['password']      ?? '';

    // Server-side validation
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
    if (empty($pass))                                $errors[] = 'Password is required.';

    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($pass, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['is_admin']  = (bool)$user['is_admin'];
            $_SESSION['flash']     = ['type' => 'success', 'msg' => "Welcome back, {$user['name']}!"];
            header("Location: /marketplace/index.php"); exit;
        } else {
            $errors[] = 'Incorrect email or password.';
        }
    }
}
?>

<div class="container my-5" style="max-width:480px">
  <div class="card shadow-sm">
    <div class="card-header bg-dark text-white text-center py-3">
      <h4 class="mb-0"><i class="bi bi-box-arrow-in-right me-2"></i>Login</h4>
    </div>
    <div class="card-body p-4">

      <?php if ($errors): ?>
        <div class="alert alert-danger">
          <ul class="mb-0"><?php foreach ($errors as $e) echo "<li>" . htmlspecialchars($e) . "</li>"; ?></ul>
        </div>
      <?php endif; ?>

      <form method="POST" novalidate>
        <div class="mb-3">
          <label class="form-label">Email address</label>
          <input type="email" name="email" class="form-control"
                 value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                 required autofocus>
        </div>
        <div class="mb-3">
          <label class="form-label">Password</label>
          <div class="input-group">
            <input type="password" name="password" id="loginPass" class="form-control" required>
            <button class="btn btn-outline-secondary" type="button"
                    onclick="togglePass('loginPass', this)">
              <i class="bi bi-eye"></i>
            </button>
          </div>
        </div>
        <button class="btn btn-warning w-100 fw-semibold" type="submit">
          <i class="bi bi-box-arrow-in-right me-1"></i>Login
        </button>
      </form>

      <hr>
      <p class="text-center mb-0">
        Don't have an account? <a href="/marketplace/register.php">Register here</a>
      </p>
    </div>
  </div>
</div>

<script>
function togglePass(id, btn) {
    const inp = document.getElementById(id);
    const showing = inp.type === 'text';
    inp.type = showing ? 'password' : 'text';
    btn.innerHTML = showing ? '<i class="bi bi-eye"></i>' : '<i class="bi bi-eye-slash"></i>';
}
</script>

<?php require 'includes/footer.php'; ?>