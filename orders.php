<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/lang.php';

requireLogin();

$uid = currentUser()['id'];

// Single order view
$view_id = $_GET['id'] ?? null;
$order = null;
$items = [];

if ($view_id) {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
    $stmt->execute([$view_id, $uid]);
    $order = $stmt->fetch();

    if ($order) {
        $iStmt = $pdo->prepare("SELECT oi.*, p.name_en, p.name_fr, p.image FROM order_items oi LEFT JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
        $iStmt->execute([$order['id']]);
        $items = $iStmt->fetchAll();
    }
} else {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$uid]);
    $orders = $stmt->fetchAll();
}

$steps_en = ['Pending','Confirmed','Processing','Shipped','Delivered'];
$steps_fr = ['En attente','Confirmée','En traitement','Expédiée','Livrée'];
$step_icons = ['⏳','✅','⚙️','🚚','🎉'];
$status_order = ['pending'=>0,'confirmed'=>1,'processing'=>2,'shipped'=>3,'delivered'=>4,'cancelled'=>-1];
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= t('my_orders') ?> – NG Business</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>

<nav class="navbar">
    <a href="index.php" class="navbar-brand">NG <span>Business</span></a>
    <ul class="navbar-nav">
        <li><a href="index.php">🏠 <?= t('home') ?></a></li>
        <li><a href="cart.php">🛒 <?= t('cart') ?></a></li>
        <li><a href="orders.php" class="active">📦 <?= t('my_orders') ?></a></li>
        <li><a href="logout.php">👤 <?= t('logout') ?></a></li>
    </ul>
    <div class="lang-switcher">
        <a href="?lang=en" class="<?= $lang==='en'?'active':'' ?>">EN</a>
        <a href="?lang=fr" class="<?= $lang==='fr'?'active':'' ?>">FR</a>
    </div>
</nav>

<div class="container section">

<?php if ($order): ?>
    <!-- SINGLE ORDER VIEW -->
    <a href="orders.php?lang=<?= $lang ?>" class="btn btn-outline btn-sm" style="margin-bottom:1.5rem;">← <?= t('back') ?></a>
    <h1 class="section-title">📦 <?= t('order_details') ?></h1>
    <p style="color:var(--gray);margin-bottom:1.5rem;"><?= t('order_number') ?> <strong><?= $order['order_number'] ?></strong> · <?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></p>

    <!-- TRACKING BAR -->
    <?php if($order['status'] !== 'cancelled'): ?>
    <?php $step = $status_order[$order['status']] ?? 0; ?>
    <div style="background:white;border-radius:var(--radius);padding:2rem;box-shadow:var(--shadow);margin-bottom:2rem;">
        <div class="tracking-steps">
            <?php for($i=0;$i<5;$i++): ?>
            <div class="tracking-step">
                <div class="step-dot <?= $i < $step ? 'active' : ($i === $step ? 'current' : '') ?>">
                    <?= $step_icons[$i] ?>
                </div>
                <div class="step-label <?= $i <= $step ? 'active' : '' ?>">
                    <?= $lang==='fr' ? $steps_fr[$i] : $steps_en[$i] ?>
                </div>
            </div>
            <?php endfor; ?>
        </div>
    </div>
    <?php else: ?>
        <div class="alert alert-error" style="margin-bottom:1.5rem;">❌ <?= $lang==='fr'?'Commande annulée':'Order cancelled' ?></div>
    <?php endif; ?>

    <div style="display:grid;grid-template-columns:1fr 300px;gap:2rem;align-items:start;">
        <!-- ITEMS -->
        <div>
            <table class="cart-table">
                <thead>
                    <tr>
                        <th><?= $lang==='fr'?'Produit':'Product' ?></th>
                        <th><?= t('size') ?>/<?= t('color') ?></th>
                        <th><?= t('quantity') ?></th>
                        <th><?= t('price') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($items as $item): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($lang==='fr' ? $item['name_fr'] : $item['name_en']) ?></strong></td>
                        <td style="color:var(--gray);font-size:0.85rem;"><?= $item['size']?:'-' ?> / <?= $item['color']?:'-' ?></td>
                        <td><?= $item['quantity'] ?></td>
                        <td><?= number_format($item['price']*$item['quantity'],0,',',' ') ?> <?= t('currency') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- ORDER INFO -->
        <div class="cart-summary">
            <h3 style="margin-bottom:1rem;font-family:var(--font-display);"><?= $lang==='fr'?'Infos commande':'Order Info' ?></h3>
            <div class="cart-summary-row"><span><?= t('order_status') ?></span> <span class="badge badge-<?= $order['status'] ?>"><?= t($order['status']) ?></span></div>
            <div class="cart-summary-row"><span><?= $lang==='fr'?'Paiement':'Payment' ?></span> <span><?= t($order['payment_method']) ?></span></div>
            <div class="cart-summary-row"><span><?= $lang==='fr'?'Réf. paiement':'Pay Ref' ?></span> <span style="font-size:0.85rem;"><?= htmlspecialchars($order['payment_ref']) ?></span></div>
            <div class="cart-summary-row"><span><?= t('total') ?></span> <span style="color:var(--accent);font-weight:700;"><?= number_format($order['total_amount'],0,',',' ') ?> <?= t('currency') ?></span></div>
            <?php if($order['notes']): ?>
            <div style="margin-top:0.5rem;font-size:0.85rem;color:var(--gray);border-top:1px solid var(--border);padding-top:0.5rem;">
                <strong><?= t('order_note') ?>:</strong> <?= htmlspecialchars($order['notes']) ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

<?php else: ?>
    <!-- ORDERS LIST -->
    <h1 class="section-title">📦 <?= t('my_orders') ?></h1>

    <?php if(empty($orders)): ?>
        <div class="alert alert-info" style="margin-top:1rem;"><?= t('no_orders') ?></div>
        <a href="index.php" class="btn btn-primary" style="margin-top:1rem;">🛍️ <?= t('shop') ?></a>
    <?php else: ?>
    <table class="data-table" style="margin-top:1.5rem;">
        <thead>
            <tr>
                <th><?= t('order_number') ?></th>
                <th><?= t('order_date') ?></th>
                <th><?= t('order_total') ?></th>
                <th><?= t('payment') ?></th>
                <th><?= t('order_status') ?></th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($orders as $o): ?>
            <tr>
                <td><strong><?= $o['order_number'] ?></strong></td>
                <td><?= date('d/m/Y', strtotime($o['created_at'])) ?></td>
                <td><?= number_format($o['total_amount'],0,',',' ') ?> <?= t('currency') ?></td>
                <td><?= t($o['payment_method']) ?></td>
                <td><span class="badge badge-<?= $o['status'] ?>"><?= t($o['status']) ?></span></td>
                <td><a href="orders.php?id=<?= $o['id'] ?>&lang=<?= $lang ?>" class="btn btn-outline btn-sm"><?= t('track_order') ?> →</a></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
<?php endif; ?>
</div>

<footer class="footer">
    <div class="footer-brand">NG Business</div>
    <div class="footer-copy">&copy; <?= date('Y') ?> NG Business.</div>
</footer>

</body>
</html>
