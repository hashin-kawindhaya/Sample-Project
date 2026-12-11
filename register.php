<?php
require 'config.php';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $pass = $_POST['password'] ?? '';
    if ($name === '') $errors[] = 'Enter your name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email.';
    if (strlen($pass) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($pass !== ($_POST['confirm'] ?? '')) $errors[] = 'Passwords don’t match.';
    if (!$errors) {
        $st = $pdo->prepare('SELECT id FROM users WHERE email=?');
        $st->execute([$email]);
        if ($st->fetch()) $errors[] = 'That email already has an account.';
    }
    if (!$errors) {
        $pdo->prepare('INSERT INTO users (name,email,phone,address,password_hash) VALUES (?,?,?,?,?)')
            ->execute([$name, $email, $phone, $address, password_hash($pass, PASSWORD_DEFAULT)]);
        $_SESSION['flash'] = 'Account created. Log in to start ordering.';
        redirect('login.php');
    }
}
$title = 'Sign up'; include 'header.php'; ?>
<h1>Create your account</h1>
<?php foreach ($errors as $er): ?><div class="error"><?= e($er) ?></div><?php endforeach; ?>
<form method="post" class="card">
  <?= csrf_field() ?>
  <label>Name</label><input name="name" required value="<?= e($_POST['name'] ?? '') ?>">
  <label>Email</label><input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
  <label>Phone</label><input name="phone" value="<?= e($_POST['phone'] ?? '') ?>">
  <label>Delivery address</label><textarea name="address" rows="2"><?= e($_POST['address'] ?? '') ?></textarea>
  <label>Password</label><input type="password" name="password" required minlength="8">
  <label>Confirm password</label><input type="password" name="confirm" required>
  <p><button>Create account</button></p>
  <p class="muted">Already have an account? <a href="login.php">Log in</a></p>
</form>
<?php include 'footer.php';
