<?php
require 'config.php';
$q = trim($_GET['q'] ?? '');
$st = $pdo->prepare('SELECT * FROM restaurants WHERE name LIKE ? OR cuisine LIKE ? ORDER BY is_open DESC, name');
$st->execute(["%$q%", "%$q%"]);
$restaurants = $st->fetchAll();
$title = 'Restaurants'; include 'header.php'; ?>
<h1>Hungry? Pick a kitchen.</h1>
<form method="get" style="margin-bottom:1.5rem;display:flex;gap:.5rem;max-width:460px">
  <input name="q" placeholder="Search by name or cuisine" value="<?= e($q) ?>"><button>Search</button>
</form>
<div class="grid">
<?php foreach ($restaurants as $r): ?>
  <a class="tile" href="restaurant.php?id=<?= $r['id'] ?>">
    <h3><?= e($r['name']) ?></h3>
    <div class="muted"><?= e($r['cuisine']) ?> · Delivery <?= money($r['delivery_fee']) ?></div>
    <p><?= e($r['description']) ?></p>
    <?php if (!$r['is_open']): ?><span class="status cancelled">Closed now</span><?php endif; ?>
  </a>
<?php endforeach; ?>
<?php if (!$restaurants): ?><p>No restaurants match “<?= e($q) ?>”. Try another search.</p><?php endif; ?>
</div>
<?php include 'footer.php';
