<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/lang.php';

requireAdmin();

// Update status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $allowed = ['pending','confirmed','processing','shipped','delivered','cancelled'];
    $status  = $_POST['status'] ?? '';
    $oid     = intval($_POST['order_id']);
    if (in_array($status, $allowed)) {
        $pdo->prepare("UPDATE orders SET status=? WHERE id=?")->execute([$status, $oid]);
    }
    header('Location: orders.php?lang='.$lang.'&msg=updated#order-'.$oid);
    exit;
}

// Single order
$view_id = $_GET['id'] ?? null;
$order   = null;
$items   = [];

if ($view_id) {
    $stmt = $pdo->prepare("SELECT o.*, u.name as uname, u.email as uemail FROM orders o LEFT JOIN users u ON o.user_id = u.id WHERE o.id=?");
    $stmt->execute([$view_id]);
    $order = $stmt->fetch();
    if ($order) {
        $iStmt = $pdo->prepare("SELECT oi.*, p.name_en, p.name_fr FROM order_items oi LEFT JOIN products p ON oi.product_id = p.id WHERE oi.order_id=?");
        $iStmt->execute([$order['id']]);
        $items = $iStmt->fetchAll();
    }
}

// List with filter
$status_filter = $_GET['status'] ?? '';
$where = '';
$params = [];
if ($status_filter) { $where = "WHERE o.status = ?"; $params[] = $status_filter; }
$orders = $pdo->prepare("SELECT o.*, u.name as uname FROM orders o LEFT JOIN users u ON o.user_id = u.id $where ORDER BY o.created_at DESC");
$orders->execute($params);
$orders = $orders->fetchAll();

$statuses = ['pending','confirmed','processing','shipped','delivered','cancelled'];
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $lang==='fr'?'Commandes':'Orders' ?> – Admin NG Business</title>
<link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<div class="admin-layout">
<aside class="admin-sidebar">
    <h2>⚙️ NG Business Admin</h2>
    <ul class="admin-nav">
        <li><a href="dashboard.php">📊 Dashboard</a></li>
        <li><a href="products.php">👗 <?= $lang==='fr'?'Produits':'Products' ?></a></li>
        <li><a href="orders.php" class="active">📦 <?= $lang==='fr'?'Commandes':'Orders' ?></a></li>
        <li><a href="users.php">👥 <?= $lang==='fr'?'Clients':'Customers' ?></a></li>
        <li style="margin-top:2rem;"><a href="../index.php">🏠 <?= $lang==='fr'?'Voir la boutique':'View Shop' ?></a></li>
        <li><a href="../logout.php">🚪 <?= t('logout') ?></a></li>
    </ul>
</aside>

<main class="admin-content">
    <?php if(isset($_GET['msg'])): ?>
        <div class="alert alert-success">✅ <?= $lang==='fr'?'Statut mis à jour.':'Status updated.' ?></div>
    <?php endif; ?>

    <?php if($order): ?>
    <!-- SINGLE ORDER -->
    <a href="orders.php?lang=<?= $lang ?>" class="btn btn-outline btn-sm" style="margin-bottom:1.5rem;">← <?= t('back') ?></a>
    <h1 style="font-family:var(--font-display);margin-bottom:0.3rem;">📦 <?= t('order_details') ?></h1>
    <p style="color:var(--gray);margin-bottom:1.5rem;"><?= $order['order_number'] ?> · <?= date('d/m/Y H:i',strtotime($order['created_at'])) ?></p>

    <div style="display:grid;grid-template-columns:1fr 320px;gap:2rem;align-items:start;">
        <div>
            <table class="data-table" style="margin-bottom:1.5rem;">
                <thead><tr><th><?= $lang==='fr'?'Produit':'Product' ?></th><th>Taille/Couleur</th><th>Qté</th><th>Prix</th></tr></thead>
                <tbody>
                    <?php foreach($items as $i): ?>
                    <tr>
                        <td><?= htmlspecialchars($lang==='fr'?$i['name_fr']:$i['name_en']) ?></td>
                        <td><?= $i['size']?:'-' ?> / <?= $i['color']?:'-' ?></td>
                        <td><?= $i['quantity'] ?></td>
                        <td><?= number_format($i['price']*$i['quantity'],0,',',' ') ?> FCFA</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="cart-summary">
            <h3 style="margin-bottom:1rem;font-family:var(--font-display);"><?= $lang==='fr'?'Infos':'Info' ?></h3>
            <div class="cart-summary-row"><span><?= $lang==='fr'?'Client':'Customer' ?></span><span><?= htmlspecialchars($order['uname']) ?></span></div>
            <div class="cart-summary-row"><span>Email</span><span style="font-size:0.82rem;"><?= htmlspecialchars($order['uemail']) ?></span></div>
            <div class="cart-summary-row"><span><?= $lang==='fr'?'Adresse':'Address' ?></span><span style="font-size:0.82rem;"><?= htmlspecialchars($order['shipping_address']) ?></span></div>
            <div class="cart-summary-row"><span><?= t('payment') ?></span><span><?= t($order['payment_method']) ?></span></div>
            <div class="cart-summary-row"><span><?= $lang==='fr'?'Réf. paiement':'Pay Ref' ?></span><span><?= htmlspecialchars($order['payment_ref']) ?></span></div>
            <div class="cart-summary-row"><span><?= t('total') ?></span><span style="color:var(--accent);font-weight:700;"><?= number_format($order['total_amount'],0,',',' ') ?> FCFA</span></div>

            <!-- Update Status -->
            <form method="POST" style="margin-top:1rem;">
                <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                <div class="form-group">
                    <label class="form-label"><?= $lang==='fr'?'Mettre à jour le statut':'Update Status' ?></label>
                    <select name="status" class="form-control form-select">
                        <?php foreach($statuses as $s): ?>
                        <option value="<?= $s ?>" <?= $order['status']===$s?'selected':'' ?>><?= t($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" name="update_status" class="btn btn-primary btn-block"><?= t('save') ?></button>
            </form>
        </div>
    </div>

    <?php else: ?>
    <!-- ORDERS LIST -->
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
        <h1 style="font-family:var(--font-display);font-size:1.8rem;">📦 <?= $lang==='fr'?'Commandes':'Orders' ?></h1>
        <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
            <a href="orders.php?lang=<?= $lang ?>" class="btn btn-sm <?= !$status_filter?'btn-primary':'btn-outline' ?>"><?= $lang==='fr'?'Tout':'All' ?></a>
            <?php foreach($statuses as $s): ?>
            <a href="orders.php?status=<?= $s ?>&lang=<?= $lang ?>" class="btn btn-sm <?= $status_filter===$s?'btn-primary':'btn-outline' ?>"><?= t($s) ?></a>
            <?php endforeach; ?>
        </div>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th><?= t('order_number') ?></th>
                <th><?= $lang==='fr'?'Client':'Customer' ?></th>
                <th><?= t('order_total') ?></th>
                <th><?= t('payment') ?></th>
                <th><?= t('order_status') ?></th>
                <th><?= t('order_date') ?></th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($orders as $o): ?>
            <tr id="order-<?= $o['id'] ?>">
                <td><strong><?= $o['order_number'] ?></strong></td>
                <td><?= htmlspecialchars($o['uname'] ?? '–') ?></td>
                <td><?= number_format($o['total_amount'],0,',',' ') ?> FCFA</td>
                <td style="font-size:0.82rem;"><?= t($o['payment_method']) ?></td>
                <td><span class="badge badge-<?= $o['status'] ?>"><?= t($o['status']) ?></span></td>
                <td style="font-size:0.82rem;color:var(--gray);"><?= date('d/m/Y H:i',strtotime($o['created_at'])) ?></td>
                <td><a href="orders.php?id=<?= $o['id'] ?>&lang=<?= $lang ?>" class="btn btn-outline btn-sm"><?= t('view') ?></a></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</main>
</div>
</body>
</html>
