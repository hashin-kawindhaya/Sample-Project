<?php
require 'config.php';
$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare('SELECT * FROM restaurants WHERE id=?'); $st->execute([$id]);
$r = $st->fetch() or die('Restaurant not found.');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $item = (int)$_POST['item_id']; $qty = max(1, min(20, (int)$_POST['qty']));
    $chk = $pdo->prepare('SELECT id FROM menu_items WHERE id=? AND restaurant_id=? AND is_available=1');
    $chk->execute([$item, $id]);
    if ($chk->fetch() && $r['is_open']) {
        $cart = cart();
        if ($cart['restaurant_id'] && $cart['restaurant_id'] != $id) {
            $cart = ['restaurant_id' => null, 'items' => []];
            $_SESSION['flash'] = 'Your cart had items from another restaurant, so it was cleared.';
        }
        $cart['restaurant_id'] = $id;
        $cart['items'][$item] = ($cart['items'][$item] ?? 0) + $qty;
        $_SESSION['cart'] = $cart;
        $_SESSION['flash'] = ($_SESSION['flash'] ?? '') . ' Added to cart.';
    }
    redirect("restaurant.php?id=$id");
}
$items = $pdo->prepare('SELECT * FROM menu_items WHERE restaurant_id=? AND is_available=1 ORDER BY name');
$items->execute([$id]);
$title = $r['name']; include 'header.php'; ?>
<h1><?= e($r['name']) ?></h1>
<p class="muted"><?= e($r['cuisine']) ?> · Delivery <?= money($r['delivery_fee']) ?></p>
<?php if (!$r['is_open']): ?><div class="error">This restaurant is closed. You can browse the menu but can’t order.</div><?php endif; ?>
<?php foreach ($items as $m): ?>
<div class="row">
  <div><strong><?= e($m['name']) ?></strong><br><span class="muted"><?= e($m['description']) ?></span></div>
  <form method="post" style="display:flex;gap:.5rem;align-items:center">
    <?= csrf_field() ?><input type="hidden" name="item_id" value="<?= $m['id'] ?>">
    <span class="price"><?= money($m['price']) ?></span>
    <input type="number" name="qty" value="1" min="1" max="20" aria-label="Quantity">
    <button <?= $r['is_open'] ? '' : 'disabled' ?>>Add</button>
  </form>
</div>
<?php endforeach; ?>
<?php include 'footer.php';
