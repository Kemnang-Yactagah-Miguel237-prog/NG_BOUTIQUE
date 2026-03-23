<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/lang.php';

requireAdmin();

// Stats
$total_orders   = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$total_revenue  = $pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status != 'cancelled'")->fetchColumn();
$total_products = $pdo->query("SELECT COUNT(*) FROM products WHERE status='active'")->fetchColumn();
$total_users    = $pdo->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn();
$pending_orders = $pdo->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetchColumn();

// Recent orders
$recent = $pdo->query("SELECT o.*, u.name as uname FROM orders o LEFT JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC LIMIT 10")->fetchAll();
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard – NG Business</title>
<link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<div class="admin-layout">
<!-- SIDEBAR -->
<aside class="admin-sidebar">
    <h2>⚙️ NG Business Admin</h2>
    <ul class="admin-nav">
        <li><a href="dashboard.php" class="active">📊 Dashboard</a></li>
        <li><a href="products.php">👗 <?= $lang==='fr'?'Produits':'Products' ?></a></li>
        <li><a href="orders.php">📦 <?= $lang==='fr'?'Commandes':'Orders' ?></a></li>
        <li><a href="users.php">👥 <?= $lang==='fr'?'Clients':'Customers' ?></a></li>
        <li style="margin-top:2rem;"><a href="../index.php">🏠 <?= $lang==='fr'?'Voir la boutique':'View Shop' ?></a></li>
        <li><a href="../logout.php">🚪 <?= t('logout') ?></a></li>
    </ul>
    <div style="margin-top:auto;padding:1rem 0.5rem;font-size:0.8rem;color:rgba(255,255,255,0.4);">
        <?= $lang==='fr'?'Connecté en tant que':'Logged in as' ?><br>
        <strong style="color:var(--gold);"><?= htmlspecialchars(currentUser()['name']) ?></strong>
    </div>
</aside>

<!-- MAIN CONTENT -->
<main class="admin-content">
    <h1 style="font-family:var(--font-display);font-size:1.8rem;margin-bottom:0.3rem;">
        <?= $lang==='fr'?'Tableau de bord':'Dashboard' ?>
    </h1>
    <p style="color:var(--gray);margin-bottom:2rem;"><?= $lang==='fr'?'Vue d\'ensemble de votre boutique':'Overview of your store' ?></p>

    <!-- STAT CARDS -->
    <div class="stat-cards">
        <div class="stat-card">
            <div class="stat-icon">📦</div>
            <div>
                <div class="stat-label"><?= $lang==='fr'?'Total commandes':'Total Orders' ?></div>
                <div class="stat-value"><?= $total_orders ?></div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">💰</div>
            <div>
                <div class="stat-label"><?= $lang==='fr'?'Chiffre d\'affaires':'Revenue' ?></div>
                <div class="stat-value" style="font-size:1.2rem;"><?= number_format($total_revenue,0,',',' ') ?> <small style="font-size:0.8rem;">FCFA</small></div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">👗</div>
            <div>
                <div class="stat-label"><?= $lang==='fr'?'Produits actifs':'Active Products' ?></div>
                <div class="stat-value"><?= $total_products ?></div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">👥</div>
            <div>
                <div class="stat-label"><?= $lang==='fr'?'Clients':'Customers' ?></div>
                <div class="stat-value"><?= $total_users ?></div>
            </div>
        </div>
        <div class="stat-card" style="border:2px solid var(--warning);">
            <div class="stat-icon">⏳</div>
            <div>
                <div class="stat-label"><?= $lang==='fr'?'En attente':'Pending' ?></div>
                <div class="stat-value" style="color:var(--warning);"><?= $pending_orders ?></div>
            </div>
        </div>
    </div>

    <!-- RECENT ORDERS -->
    <h2 style="font-family:var(--font-display);margin-bottom:1rem;"><?= $lang==='fr'?'Commandes récentes':'Recent Orders' ?></h2>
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
            <?php foreach($recent as $o): ?>
            <tr>
                <td><strong><?= $o['order_number'] ?></strong></td>
                <td><?= htmlspecialchars($o['uname'] ?? '–') ?></td>
                <td><?= number_format($o['total_amount'],0,',',' ') ?> <?= t('currency') ?></td>
                <td style="font-size:0.85rem;"><?= t($o['payment_method']) ?></td>
                <td><span class="badge badge-<?= $o['status'] ?>"><?= t($o['status']) ?></span></td>
                <td style="font-size:0.82rem;color:var(--gray);"><?= date('d/m/Y H:i', strtotime($o['created_at'])) ?></td>
                <td><a href="orders.php?id=<?= $o['id'] ?>&lang=<?= $lang ?>" class="btn btn-outline btn-sm"><?= t('view') ?></a></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</main>
</div>

</body>
</html>
