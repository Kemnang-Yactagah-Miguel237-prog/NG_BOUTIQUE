<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/lang.php';

requireAdmin();

$users = $pdo->query("SELECT u.*, COUNT(o.id) as order_count, COALESCE(SUM(o.total_amount),0) as total_spent FROM users u LEFT JOIN orders o ON u.id = o.user_id WHERE u.role='customer' GROUP BY u.id ORDER BY u.created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $lang==='fr'?'Clients':'Customers' ?> – Admin NG Business</title>
<link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<div class="admin-layout">
<aside class="admin-sidebar">
    <h2>⚙️ NG Business Admin</h2>
    <ul class="admin-nav">
        <li><a href="dashboard.php">📊 Dashboard</a></li>
        <li><a href="products.php">👗 <?= $lang==='fr'?'Produits':'Products' ?></a></li>
        <li><a href="orders.php">📦 <?= $lang==='fr'?'Commandes':'Orders' ?></a></li>
        <li><a href="users.php" class="active">👥 <?= $lang==='fr'?'Clients':'Customers' ?></a></li>
        <li style="margin-top:2rem;"><a href="../index.php">🏠 <?= $lang==='fr'?'Voir la boutique':'View Shop' ?></a></li>
        <li><a href="../logout.php">🚪 <?= t('logout') ?></a></li>
    </ul>
</aside>

<main class="admin-content">
    <h1 style="font-family:var(--font-display);font-size:1.8rem;margin-bottom:1.5rem;">👥 <?= $lang==='fr'?'Clients':'Customers' ?></h1>

    <table class="data-table">
        <thead>
            <tr>
                <th><?= t('name') ?></th>
                <th>Email</th>
                <th><?= t('phone') ?></th>
                <th><?= $lang==='fr'?'Commandes':'Orders' ?></th>
                <th><?= $lang==='fr'?'Total dépensé':'Total Spent' ?></th>
                <th><?= $lang==='fr'?'Inscrit le':'Joined' ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($users as $u): ?>
            <tr>
                <td><strong><?= htmlspecialchars($u['name']) ?></strong></td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td><?= htmlspecialchars($u['phone'] ?? '–') ?></td>
                <td><?= $u['order_count'] ?></td>
                <td><?= number_format($u['total_spent'],0,',',' ') ?> FCFA</td>
                <td style="font-size:0.82rem;color:var(--gray);"><?= date('d/m/Y', strtotime($u['created_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</main>
</div>
</body>
</html>
