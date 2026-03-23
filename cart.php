<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/lang.php';

// Handle remove
if (isset($_GET['remove'])) {
    removeFromCart($_GET['remove']);
    header('Location: cart.php?lang='.$lang);
    exit;
}

// Handle update quantities
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    foreach ($_POST['qty'] ?? [] as $key => $qty) {
        if (isset($_SESSION['cart'][$key])) {
            $qty = max(1, intval($qty));
            $_SESSION['cart'][$key]['qty'] = $qty;
        }
    }
    header('Location: cart.php?lang='.$lang);
    exit;
}

$cart  = $_SESSION['cart'] ?? [];
$total = cartTotal();
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= t('your_cart') ?> – NG Business</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>

<nav class="navbar">
    <a href="index.php" class="navbar-brand">NG <span>Business</span></a>
    <ul class="navbar-nav">
        <li><a href="index.php">🏠 <?= t('home') ?></a></li>
        <li><a href="cart.php" class="active">🛒 <?= t('cart') ?> <span class="cart-badge"><?= cartCount() ?></span></a></li>
        <?php if(isLoggedIn()): ?>
            <li><a href="orders.php">📦 <?= t('my_orders') ?></a></li>
            <li><a href="logout.php">👤 <?= t('logout') ?></a></li>
        <?php else: ?>
            <li><a href="login.php">👤 <?= t('login') ?></a></li>
        <?php endif; ?>
    </ul>
    <div class="lang-switcher">
        <a href="?lang=en" class="<?= $lang==='en'?'active':'' ?>">EN</a>
        <a href="?lang=fr" class="<?= $lang==='fr'?'active':'' ?>">FR</a>
    </div>
</nav>

<div class="container section">
    <h1 class="section-title">🛒 <?= t('your_cart') ?></h1>

    <?php if(empty($cart)): ?>
        <div class="alert alert-info" style="margin-top:1rem;"><?= t('empty_cart') ?></div>
        <a href="index.php" class="btn btn-primary" style="margin-top:1rem;">← <?= t('continue_shop') ?></a>
    <?php else: ?>
    <div style="display:grid;grid-template-columns:1fr 320px;gap:2rem;align-items:start;margin-top:1.5rem;">
        <!-- CART ITEMS -->
        <form method="POST">
        <table class="cart-table">
            <thead>
                <tr>
                    <th><?= $lang==='fr'?'Produit':'Product' ?></th>
                    <th><?= t('size') ?> / <?= t('color') ?></th>
                    <th><?= t('price') ?></th>
                    <th><?= t('quantity') ?></th>
                    <th><?= t('subtotal') ?></th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($cart as $key => $item): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($item['name']) ?></strong></td>
                    <td style="color:var(--gray);font-size:0.85rem;">
                        <?= $item['size'] ? $item['size'] : '–' ?> / <?= $item['color'] ? $item['color'] : '–' ?>
                    </td>
                    <td><?= number_format($item['price'],0,',',' ') ?> <?= t('currency') ?></td>
                    <td>
                        <input type="number" name="qty[<?= htmlspecialchars($key) ?>]" 
                               value="<?= $item['qty'] ?>" min="1" 
                               class="form-control" style="width:70px;padding:0.4rem;">
                    </td>
                    <td><strong><?= number_format($item['price'] * $item['qty'],0,',',' ') ?> <?= t('currency') ?></strong></td>
                    <td>
                        <a href="cart.php?remove=<?= urlencode($key) ?>&lang=<?= $lang ?>" 
                           class="btn btn-danger btn-sm"
                           onclick="return confirm('<?= $lang==='fr'?'Supprimer cet article ?':'Remove this item?' ?>')">✕</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div style="margin-top:1rem;display:flex;gap:1rem;">
            <button type="submit" name="update" class="btn btn-outline btn-sm">🔄 <?= $lang==='fr'?'Mettre à jour':'Update Cart' ?></button>
            <a href="index.php" class="btn btn-outline btn-sm">← <?= t('continue_shop') ?></a>
        </div>
        </form>

        <!-- SUMMARY -->
        <div class="cart-summary">
            <h3 style="margin-bottom:1rem;font-family:var(--font-display);"><?= $lang==='fr'?'Récapitulatif':'Order Summary' ?></h3>
            <?php foreach($cart as $item): ?>
            <div class="cart-summary-row" style="font-size:0.85rem;">
                <span><?= htmlspecialchars($item['name']) ?> ×<?= $item['qty'] ?></span>
                <span><?= number_format($item['price']*$item['qty'],0,',',' ') ?></span>
            </div>
            <?php endforeach; ?>
            <div class="cart-summary-row" style="margin-top:0.5rem;">
                <span><?= t('total') ?></span>
                <span style="color:var(--accent);"><?= number_format($total,0,',',' ') ?> <?= t('currency') ?></span>
            </div>
            <a href="<?= isLoggedIn() ? 'checkout.php?lang='.$lang : 'login.php?redirect=checkout.php&lang='.$lang ?>" 
               class="btn btn-primary btn-block" style="margin-top:1.2rem;">
                <?= t('checkout') ?> →
            </a>
        </div>
    </div>
    <?php endif; ?>
</div>

<footer class="footer">
    <div class="footer-brand">NG Business</div>
    <div class="footer-copy">&copy; <?= date('Y') ?> NG Business.</div>
</footer>

</body>
</html>
