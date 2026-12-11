<?php
require '../config.php';
require_admin();
$statuses = ['pending','accepted','preparing','on_the_way','delivered','cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    switch ($_POST['action'] ?? '') {
        case 'status':
            if (in_array($_POST['status'], $statuses, true))
                $pdo->prepare('UPDATE orders SET status=? WHERE id=?')->execute([$_POST['status'], (int)$_POST['order_id']]);
            break;
        case 'add_restaurant':
            $pdo->prepare('INSERT INTO restaurants (name,cuisine,description,delivery_fee) VALUES (?,?,?,?)')
                ->execute([trim($_POST['name']), trim($_POST['cuisine']), trim($_POST['description']), (float)$_POST['fee']]);
            break;
        case 'toggle_restaurant':
            $pdo->prepare('UPDATE restaurants SET is_open=1-is_open WHERE id=?')->execute([(int)$_POST['id']]);
            break;
        case 'add_item':
            $pdo->prepare('INSERT INTO menu_items (restaurant_id,name,description,price) VALUES (?,?,?,?)')
                ->execute([(int)$_POST['restaurant_id'], trim($_POST['name']), trim($_POST['description']), (float)$_POST['price']]);
            break;
        case 'toggle_item':
            $pdo->prepare('UPDATE menu_items SET is_available=1-is_available WHERE id=?')->execute([(int)$_POST['id']]);
            break;
    }
    $_SESSION['flash'] = 'Saved.';
    redirect('index.php' . (isset($_POST['tab']) ? '?tab=' . urlencode($_POST['tab']) : ''));
}

$stats = $pdo->query("SELECT COUNT(*) n, COALESCE(SUM(CASE WHEN status='delivered' THEN total END),0) revenue,
    SUM(status IN ('pending','accepted','preparing','on_the_way')) active FROM orders")->fetch();
$filter = $_GET['status'] ?? '';
$sql = 'SELECT o.*, u.name customer, r.name restaurant FROM orders o JOIN users u ON u.id=o.user_id JOIN restaurants r ON r.id=o.restaurant_id';
$params = [];
if (in_array($filter, $statuses, true)) { $sql .= ' WHERE o.status=?'; $params[] = $filter; }
$st = $pdo->prepare($sql . ' ORDER BY o.created_at DESC LIMIT 100'); $st->execute($params);
$orders = $st->fetchAll();
$restaurants = $pdo->query('SELECT * FROM restaurants ORDER BY name')->fetchAll();
$menu = $pdo->query('SELECT m.*, r.name restaurant FROM menu_items m JOIN restaurants r ON r.id=m.restaurant_id ORDER BY r.name, m.name')->fetchAll();
$items = $pdo->prepare('SELECT qty,name FROM order_items WHERE order_id=?');
$title = 'Admin'; include '../header.php'; ?>
<h1>Admin dashboard</h1>
<div class="grid" style="margin-bottom:2rem">
  <div class="tile"><h3><?= (int)$stats['n'] ?></h3><span class="muted">Total orders</span></div>
  <div class="tile"><h3><?= (int)$stats['active'] ?></h3><span class="muted">Active orders</span></div>
  <div class="tile"><h3><?= money($stats['revenue']) ?></h3><span class="muted">Delivered revenue</span></div>
</div>

<h2>Orders</h2>
<form method="get" style="display:flex;gap:.5rem;max-width:360px;margin-bottom:1rem">
  <select name="status"><option value="">All statuses</option>
  <?php foreach ($statuses as $s): ?><option value="<?= $s ?>" <?= $filter === $s ? 'selected' : '' ?>><?= ucwords(str_replace('_',' ',$s)) ?></option><?php endforeach; ?>
  </select><button>Filter</button>
</form>
<div class="wrap"><table>
<tr><th>#</th><th>Customer</th><th>Restaurant</th><th>Items</th><th>Total</th><th>Status</th></tr>
<?php foreach ($orders as $o): $items->execute([$o['id']]); ?>
<tr>
  <td><?= $o['id'] ?><br><span class="muted"><?= e($o['created_at']) ?></span></td>
  <td><?= e($o['customer']) ?><br><span class="muted"><?= e($o['phone']) ?><br><?= e($o['address']) ?></span><?= $o['note'] ? '<br><em>' . e($o['note']) . '</em>' : '' ?></td>
  <td><?= e($o['restaurant']) ?></td>
  <td><?php foreach ($items as $i) echo $i['qty'] . ' × ' . e($i['name']) . '<br>'; ?></td>
  <td><?= money($o['total']) ?><br><span class="muted"><?= e($o['payment_method']) ?></span></td>
  <td><form method="post" style="display:flex;gap:.3rem"><?= csrf_field() ?>
    <input type="hidden" name="action" value="status"><input type="hidden" name="order_id" value="<?= $o['id'] ?>">
    <select name="status"><?php foreach ($statuses as $s): ?><option value="<?= $s ?>" <?= $o['status'] === $s ? 'selected' : '' ?>><?= ucwords(str_replace('_',' ',$s)) ?></option><?php endforeach; ?></select>
    <button>Save</button></form></td>
</tr>
<?php endforeach; ?>
</table></div>

<h2>Restaurants</h2>
<?php foreach ($restaurants as $r): ?>
<div class="row"><span><strong><?= e($r['name']) ?></strong> <span class="muted"><?= e($r['cuisine']) ?></span></span>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_restaurant"><input type="hidden" name="id" value="<?= $r['id'] ?>">
  <button class="ghost"><?= $r['is_open'] ? 'Close restaurant' : 'Open restaurant' ?></button></form></div>
<?php endforeach; ?>
<form method="post" class="card" style="margin-top:1rem"><?= csrf_field() ?><input type="hidden" name="action" value="add_restaurant">
  <h3>Add a restaurant</h3>
  <label>Name</label><input name="name" required><label>Cuisine</label><input name="cuisine">
  <label>Description</label><input name="description"><label>Delivery fee</label><input type="number" step="0.01" name="fee" value="0" style="width:8rem">
  <p><button>Add restaurant</button></p></form>

<h2>Menu items</h2>
<?php foreach ($menu as $m): ?>
<div class="row"><span><?= e($m['restaurant']) ?> · <strong><?= e($m['name']) ?></strong> <?= money($m['price']) ?></span>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_item"><input type="hidden" name="id" value="<?= $m['id'] ?>">
  <button class="ghost"><?= $m['is_available'] ? 'Mark sold out' : 'Mark available' ?></button></form></div>
<?php endforeach; ?>
<form method="post" class="card" style="margin-top:1rem"><?= csrf_field() ?><input type="hidden" name="action" value="add_item">
  <h3>Add a menu item</h3>
  <label>Restaurant</label><select name="restaurant_id"><?php foreach ($restaurants as $r): ?><option value="<?= $r['id'] ?>"><?= e($r['name']) ?></option><?php endforeach; ?></select>
  <label>Name</label><input name="name" required><label>Description</label><input name="description">
  <label>Price</label><input type="number" step="0.01" name="price" required style="width:8rem">
  <p><button>Add item</button></p></form>
<?php include '../footer.php';
