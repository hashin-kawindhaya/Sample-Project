<?php
require 'config.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    // Simple brute-force throttle per session
    $_SESSION['tries'] = ($_SESSION['tries'] ?? 0);
    if ($_SESSION['tries'] >= 5 && time() - ($_SESSION['last_try'] ?? 0) < 300) {
        $error = 'Too many attempts. Wait 5 minutes and try again.';
    } else {
        $st = $pdo->prepare('SELECT * FROM users WHERE email=?');
        $st->execute([strtolower(trim($_POST['email'] ?? ''))]);
        $u = $st->fetch();
        if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['tries'] = 0;
            $_SESSION['user'] = ['id' => $u['id'], 'name' => $u['name'], 'email' => $u['email'], 'role' => $u['role']];
            redirect($u['role'] === 'admin' ? 'admin/index.php' : 'index.php');
        }
        $_SESSION['tries']++; $_SESSION['last_try'] = time();
        $error = 'Email or password is incorrect.';
    }
    
}
$title = 'Log in'; include 'header.php'; ?>
<h1>Log in</h1>
<?php if ($error): ?><div class="error"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="card">
  <?= csrf_field() ?>
  <label>Email</label><input type="email" id="email" name="email" required>
  <label>Password</label><input type="password" id="password" name="password" required>
  <p><button>Log in</button></p>
  <p class="muted">New here? <a href="register.php">Create an account</a></p>
</form>
<?php include 'footer.php';
