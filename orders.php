<?php
require 'config.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    // Customers can cancel only while the order is still pending
    $pdo->prepare("UPDATE orders SET status='cancelled' WHERE id=? AND user_id=? AND status='pending'")
        ->execute([(int)$_POST['order_id'], user()['id']]);
    redirect('orders.php');
}
$st = $pdo->prepare('SELECT o.*, r.name AS restaurant FROM orders o JOIN restaurants r ON r.id=o.restaurant_id WHERE o.user_id=? ORDER BY o.created_at DESC');
$st->execute([user()['id']]);
$orders = $st->fetchAll();
$items = $pdo->prepare('SELECT * FROM order_items WHERE order_id=?');
$title = 'My orders'; include 'header.php'; ?>
<h1>My orders</h1>
<?php if (!$orders): ?><p>No orders yet. <a href="index.php">Find something to eat</a>.</p><?php endif; ?>
<?php foreach ($orders as $o): $items->execute([$o['id']]); ?>
<div class="tile" style="margin-bottom:1rem">
  <div class="row" style="padding-top:0">
    <strong>#<?= $o['id'] ?> · <?= e($o['restaurant']) ?></strong>
    <span class="status <?= $o['status'] ?>"><?= ucwords(str_replace('_', ' ', $o['status'])) ?></span>
  </div>
  <?php foreach ($items as $i): ?><div class="muted"><?= $i['qty'] ?> × <?= e($i['name']) ?></div><?php endforeach; ?>
  <p><strong><?= money($o['total']) ?></strong> · <?= e($o['created_at']) ?></p>
  <?php if ($o['status'] === 'pending'): ?>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= $o['id'] ?>"><button class="danger">Cancel order</button></form>
  <?php endif; ?>
</div>
<?php endforeach; ?>
<?php include 'footer.php';
