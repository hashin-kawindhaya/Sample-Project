<?php
require 'config.php';
$cart = cart();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'update') {
        foreach ($_POST['qty'] ?? [] as $id => $q) {
            $q = (int)$q;
            if ($q <= 0) unset($cart['items'][(int)$id]); else $cart['items'][(int)$id] = min(20, $q);
        }
        if (!$cart['items']) $cart = ['restaurant_id' => null, 'items' => []];
        $_SESSION['cart'] = $cart;
        redirect('cart.php');
    }
    if ($action === 'checkout') {
        require_login();
        $address = trim($_POST['address'] ?? ''); $phone = trim($_POST['phone'] ?? '');
        $pay = $_POST['payment'] === 'card' ? 'card' : 'cash';
        if (!$cart['items'] || $address === '' || $phone === '') {
            $_SESSION['flash'] = 'Add an address and phone number to place your order.'; redirect('cart.php');
        }
        // Re-price from the database (never trust session prices)
        $ids = array_keys($cart['items']);
        $in = implode(',', array_fill(0, count($ids), '?'));
        $st = $pdo->prepare("SELECT * FROM menu_items WHERE id IN ($in) AND restaurant_id=? AND is_available=1");
        $st->execute([...$ids, $cart['restaurant_id']]);
        $rows = $st->fetchAll();
        $rest = $pdo->prepare('SELECT * FROM restaurants WHERE id=? AND is_open=1'); $rest->execute([$cart['restaurant_id']]);
        $r = $rest->fetch();
        if (!$r || !$rows) { $_SESSION['flash'] = 'This restaurant is not taking orders right now.'; redirect('cart.php'); }
        $subtotal = 0;
        foreach ($rows as $m) $subtotal += $m['price'] * $cart['items'][$m['id']];
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO orders (user_id,restaurant_id,address,phone,note,payment_method,subtotal,delivery_fee,total) VALUES (?,?,?,?,?,?,?,?,?)')
            ->execute([user()['id'], $r['id'], $address, $phone, trim($_POST['note'] ?? ''), $pay, $subtotal, $r['delivery_fee'], $subtotal + $r['delivery_fee']]);
        $orderId = $pdo->lastInsertId();
        $oi = $pdo->prepare('INSERT INTO order_items (order_id,menu_item_id,name,price,qty) VALUES (?,?,?,?,?)');
        foreach ($rows as $m) $oi->execute([$orderId, $m['id'], $m['name'], $m['price'], $cart['items'][$m['id']]]);
        $pdo->commit();
        unset($_SESSION['cart']);
        $_SESSION['flash'] = "Order #$orderId placed. Track it below.";
        redirect('orders.php');
    }
}

$lines = []; $subtotal = 0; $r = null;
if ($cart['items']) {
    $ids = array_keys($cart['items']);
    $in = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare("SELECT * FROM menu_items WHERE id IN ($in)"); $st->execute($ids);
    foreach ($st as $m) { $m['qty'] = $cart['items'][$m['id']]; $subtotal += $m['price'] * $m['qty']; $lines[] = $m; }
    $rs = $pdo->prepare('SELECT * FROM restaurants WHERE id=?'); $rs->execute([$cart['restaurant_id']]); $r = $rs->fetch();
}
$profile = null;
if (user()) { $p = $pdo->prepare('SELECT phone,address FROM users WHERE id=?'); $p->execute([user()['id']]); $profile = $p->fetch(); }
$title = 'Cart'; include 'header.php'; ?>
<h1>Your cart</h1>
<?php if (!$lines): ?>
  <p>Your cart is empty. <a href="index.php">Browse restaurants</a> to add something.</p>
<?php else: ?>
  <p class="muted">From <strong><?= e($r['name']) ?></strong></p>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="update">
    <?php foreach ($lines as $l): ?>
    <div class="row"><div><?= e($l['name']) ?><br><span class="muted"><?= money($l['price']) ?> each</span></div>
      <div><input type="number" name="qty[<?= $l['id'] ?>]" value="<?= $l['qty'] ?>" min="0" max="20" aria-label="Quantity"> <span class="price"><?= money($l['price'] * $l['qty']) ?></span></div></div>
    <?php endforeach; ?>
    <p><button class="ghost">Update cart</button> <span class="muted">Set a quantity to 0 to remove it.</span></p>
  </form>
  <div class="row"><span>Subtotal</span><span><?= money($subtotal) ?></span></div>
  <div class="row"><span>Delivery</span><span><?= money($r['delivery_fee']) ?></span></div>
  <div class="row"><strong>Total</strong><span class="price"><?= money($subtotal + $r['delivery_fee']) ?></span></div>
  <?php if (user()): ?>
  <h2>Checkout</h2>
  <form method="post" class="card">
    <?= csrf_field() ?><input type="hidden" name="action" value="checkout">
    <label>Delivery address</label><textarea name="address" rows="2" required><?= e($profile['address'] ?? '') ?></textarea>
    <label>Phone</label><input name="phone" required value="<?= e($profile['phone'] ?? '') ?>">
    <label>Note for the rider (optional)</label><input name="note" maxlength="255">
    <label>Payment</label><select name="payment"><option value="cash">Cash on delivery</option><option value="card">Card on delivery</option></select>
    <p><button>Place order</button></p>
  </form>
  <?php else: ?><p><a class="btn" href="login.php">Log in to check out</a></p><?php endif; ?>
<?php endif; ?>
<?php include 'footer.php';
