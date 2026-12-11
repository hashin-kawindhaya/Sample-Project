<?php $b = base_url(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Food Delivery') ?></title>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@400;600;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= $b ?>style.css">
</head>
<body>
<header class="top">
  <a class="logo" href="<?= $b ?>index.php">Dish<span>Run</span></a>
  <nav>
    <a href="<?= $b ?>index.php">Restaurants</a>
    <?php if (user()): ?>
      <a href="<?= $b ?>orders.php">My orders</a>
      <?php if (is_admin()): ?><a href="<?= $b ?>admin/index.php">Admin</a><?php endif; ?>
      <a href="<?= $b ?>logout.php">Log out</a>
    <?php else: ?>
      <a href="<?= $b ?>login.php">Log in</a><a href="<?= $b ?>register.php">Sign up</a>
    <?php endif; ?>
    <a class="cart-btn" href="<?= $b ?>cart.php">Cart (<?= cart_count() ?>)</a>
  </nav>
</header>
<main>
<?php if ($m = flash()): ?><div class="flash"><?= e($m) ?></div><?php endif; ?>
