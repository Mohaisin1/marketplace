<?php
require 'includes/db.php';
require 'includes/header.php';

if (isset($_SESSION['user_id'])) { header("Location: /marketplace/index.php"); exit; }

$errors = [];
$data   = ['name' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data['name']  = trim($_POST['name']            ?? '');
    $data['email'] = trim($_POST['email']           ?? '');
    $pass          = $_POST['password']             ?? '';
    $confirm       = $_POST['password_confirm']     ?? '';

    // Server-side validation
    if (empty($data['name']))                                $errors[] = 'Full name is required.';
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
    if (strlen($pass) < 8)                                  $errors[] = 'Password must be at least 8 characters.';
    if ($pass !== $confirm)                                  $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        $chk = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $chk->execute([$data['email']]);
        if ($chk->fetch()) {
            $errors[] = 'That email is already registered.';
        } else {
            $hashed = password_hash($pass, PASSWORD_DEFAULT);
            $ins = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
            $ins->execute([$data['name'], $data['email'], $hashed]);

            session_regenerate_id(true);
            $_SESSION['user_id']   = (int)$pdo->lastInsertId();
            $_SESSION['user_name'] = $data['name'];
            $_SESSION['is_admin']  = false;
            $_SESSION['flash']     = ['type' => 'success', 'msg' => 'Account created! Welcome aboard.'];
            header("Location: /marketplace/index.php"); exit;
        }
    }
}
?>

<div class="container my-5" style="max-width:520px">
  <div class="card shadow-sm">
    <div class="card-header bg-dark text-white text-center py-3">
      <h4 class="mb-0"><i class="bi bi-person-plus me-2"></i>Create Account</h4>
    </div>
    <div class="card-body p-4">

      <?php if ($errors): ?>
        <div class="alert alert-danger">
          <ul class="mb-0"><?php foreach ($errors as $e) echo "<li>" . htmlspecialchars($e) . "</li>"; ?></ul>
        </div>
      <?php endif; ?>

      <form method="POST" novalidate id="registerForm">
        <div class="mb-3">
          <label class="form-label">Full Name</label>
          <input type="text" name="name" class="form-control"
                 value="<?= htmlspecialchars($data['name']) ?>" required autofocus>
          <div class="invalid-feedback">Please enter your name.</div>
        </div>

        <div class="mb-3">
          <label class="form-label">Email address</label>
          <input type="email" name="email" class="form-control"
                 value="<?= htmlspecialchars($data['email']) ?>" required>
          <div class="invalid-feedback">Please enter a valid email.</div>
        </div>

        <div class="mb-3">
          <label class="form-label">
            Password <small class="text-muted">(min 8 characters)</small>
          </label>
          <div class="input-group">
            <input type="password" name="password" id="regPass" class="form-control" required minlength="8">
            <button class="btn btn-outline-secondary" type="button"
                    onclick="togglePass('regPass', this)">
              <i class="bi bi-eye"></i>
            </button>
          </div>

          <!-- Password strength bar -->
          <div class="progress mt-2" style="height:5px">
            <div class="progress-bar" id="strengthBar" role="progressbar" style="width:0%"></div>
          </div>
          <small id="strengthLabel" class="text-muted"></small>
        </div>

        <div class="mb-3">
          <label class="form-label">Confirm Password</label>
          <input type="password" name="password_confirm" id="confirmPass"
                 class="form-control" required>
          <div class="invalid-feedback" id="matchMsg"></div>
        </div>

        <button class="btn btn-warning w-100 fw-semibold" type="submit">
          <i class="bi bi-person-check me-1"></i>Create Account
        </button>
      </form>

      <hr>
      <p class="text-center mb-0">
        Already have an account? <a href="/marketplace/login.php">Login here</a>
      </p>
    </div>
  </div>
</div>

<script>
// Password show/hide (shared with login.php via main.js — defined here as fallback)
function togglePass(id, btn) {
    const inp = document.getElementById(id);
    const showing = inp.type === 'text';
    inp.type = showing ? 'password' : 'text';
    btn.innerHTML = showing ? '<i class="bi bi-eye"></i>' : '<i class="bi bi-eye-slash"></i>';
}

// Password strength indicator
document.getElementById('regPass').addEventListener('input', function () {
    const v = this.value, bar = document.getElementById('strengthBar'),
          lbl = document.getElementById('strengthLabel');
    let score = 0;
    if (v.length >= 8)          score++;
    if (/[A-Z]/.test(v))        score++;
    if (/[0-9]/.test(v))        score++;
    if (/[^A-Za-z0-9]/.test(v)) score++;

    const map = [
        ['0%',   'bg-danger',  ''],
        ['25%',  'bg-danger',  'Weak'],
        ['50%',  'bg-warning', 'Fair'],
        ['75%',  'bg-info',    'Good'],
        ['100%', 'bg-success', 'Strong'],
    ];
    bar.style.width    = map[score][0];
    bar.className      = 'progress-bar ' + map[score][1];
    lbl.textContent    = map[score][2];
});

// Confirm password match
document.getElementById('confirmPass').addEventListener('input', function () {
    const pass = document.getElementById('regPass').value;
    const msg  = document.getElementById('matchMsg');
    if (this.value && this.value !== pass) {
        this.classList.add('is-invalid');
        msg.textContent = 'Passwords do not match.';
    } else {
        this.classList.remove('is-invalid');
        msg.textContent = '';
    }
});
</script>

<?php require 'includes/footer.php'; ?>