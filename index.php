<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/lang.php';

// Fetch categories
$categories = $pdo->query("SELECT * FROM categories ORDER BY name_en")->fetchAll();

// Filters
$cat_id  = $_GET['cat'] ?? '';
$search  = $_GET['q']   ?? '';
$sort    = $_GET['sort'] ?? 'newest';

$where  = ["p.status = 'active'"];
$params = [];

if ($cat_id) {
    $where[] = "p.category_id = :cat";
    $params[':cat'] = $cat_id;
}
if ($search) {
    $where[] = "(p.name_en LIKE :q OR p.name_fr LIKE :q)";
    $params[':q'] = "%$search%";
}

$order = match($sort) {
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'name'       => 'p.name_en ASC',
    default      => 'p.created_at DESC',
};

$sql = "SELECT p.*, c.name_en as cat_en, c.name_fr as cat_fr 
        FROM products p LEFT JOIN categories c ON p.category_id = c.id
        WHERE " . implode(' AND ', $where) . " ORDER BY $order";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>NG Business – <?= t('shop') ?></title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
    <a href="index.php" class="navbar-brand">NG <span>Business</span></a>
    <ul class="navbar-nav">
        <li><a href="index.php" class="active">🏠 <?= t('home') ?></a></li>
        <li><a href="transport.php">✈️ <?= $lang==='fr'?'Transport':'Transport' ?></a></li>
        <li><a href="cart.php">🛒 <?= t('cart') ?> <?php if(cartCount()): ?><span class="cart-badge"><?= cartCount() ?></span><?php endif; ?></a></li>
        <?php if(isLoggedIn()): ?>
            <li><a href="orders.php">📦 <?= t('my_orders') ?></a></li>
            <?php if(isAdmin()): ?><li><a href="admin/dashboard.php">⚙️ <?= t('admin') ?></a></li><?php endif; ?>
            <li><a href="logout.php">👤 <?= t('logout') ?></a></li>
        <?php else: ?>
            <li><a href="login.php">👤 <?= t('login') ?></a></li>
        <?php endif; ?>
    </ul>
    <div class="lang-switcher">
        <a href="?lang=en<?= $cat_id ? '&cat='.$cat_id : '' ?>" class="<?= $lang==='en'?'active':'' ?>">EN</a>
        <a href="?lang=fr<?= $cat_id ? '&cat='.$cat_id : '' ?>" class="<?= $lang==='fr'?'active':'' ?>">FR</a>
    </div>
</nav>

<!-- HERO -->
<div class="hero">
    <h1><?= $lang==='fr' ? 'La Mode <span>Africaine</span> à Votre Portée' : 'African <span>Fashion</span> at Your Fingertips' ?></h1>
    <p><?= $lang==='fr' ? 'Découvrez notre collection exclusive de vêtements tendance.' : 'Discover our exclusive collection of trendy clothing.' ?></p>
    <a href="#shop" class="btn btn-gold">
        <?= t('shop') ?> →
    </a>
</div>

<!-- SHOP SECTION -->
<div class="container section" id="shop">
    <h2 class="section-title"><?= t('products') ?></h2>
    <p class="section-subtitle"><?= count($products) ?> <?= $lang==='fr'?'articles disponibles':'items available' ?></p>

    <!-- FILTERS -->
    <form method="GET" class="filters">
        <?php if($lang): ?><input type="hidden" name="lang" value="<?= $lang ?>"><?php endif; ?>
        <input type="text" name="q" class="search-input" placeholder="<?= t('search') ?>" value="<?= htmlspecialchars($search) ?>">
        <select name="cat" class="filter-select" onchange="this.form.submit()">
            <option value=""><?= t('all_categories') ?></option>
            <?php foreach($categories as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $cat_id==$c['id']?'selected':'' ?>>
                <?= catName($c) ?>
            </option>
            <?php endforeach; ?>
        </select>
        <select name="sort" class="filter-select" onchange="this.form.submit()">
            <option value="newest"  <?= $sort==='newest'?'selected':'' ?>><?= $lang==='fr'?'Plus récents':'Newest' ?></option>
            <option value="price_asc" <?= $sort==='price_asc'?'selected':'' ?>><?= $lang==='fr'?'Prix croissant':'Price: Low–High' ?></option>
            <option value="price_desc" <?= $sort==='price_desc'?'selected':'' ?>><?= $lang==='fr'?'Prix décroissant':'Price: High–Low' ?></option>
            <option value="name"  <?= $sort==='name'?'selected':'' ?>><?= $lang==='fr'?'Nom A–Z':'Name A–Z' ?></option>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">🔍</button>
    </form>

    <!-- PRODUCT GRID -->
    <?php if(empty($products)): ?>
        <div class="alert alert-info"><?= $lang==='fr'?'Aucun produit trouvé.':'No products found.' ?></div>
    <?php else: ?>
    <div class="product-grid">
        <?php foreach($products as $p): ?>
        <div class="product-card">
            <?php if($p['image'] && file_exists(__DIR__.'/assets/uploads/'.$p['image'])): ?>
                <img src="assets/uploads/<?= htmlspecialchars($p['image']) ?>" class="product-img" alt="<?= productName($p) ?>">
            <?php else: ?>
                <div class="product-img placeholder" style="height:220px;display:flex;align-items:center;justify-content:center;font-size:3rem;">👗</div>
            <?php endif; ?>
            <div class="product-info">
                <div class="product-category"><?= $p['cat_fr'] ?? '' ?></div>
                <div class="product-name"><?= htmlspecialchars(productName($p)) ?></div>
                <div class="product-price"><?= number_format($p['price'],0,',',' ') ?> <?= t('currency') ?></div>
                <div class="product-actions">
                    <a href="product.php?id=<?= $p['id'] ?>" class="btn btn-outline btn-sm"><?= t('view') ?></a>
                    <?php if($p['stock'] > 0): ?>
                        <a href="product.php?id=<?= $p['id'] ?>#add" class="btn btn-primary btn-sm">🛒</a>
                    <?php else: ?>
                        <span class="btn btn-sm" style="background:var(--gray-light);color:var(--gray);cursor:default;"><?= t('out_of_stock') ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<!-- FOOTER -->
<footer class="footer">
    <div class="footer-brand">NG Business</div>
    <div class="footer-tagline"><?= t('footer_tagline') ?></div>
    <div class="footer-links">
        <a href="index.php"><?= t('home') ?></a>
        <a href="cart.php"><?= t('cart') ?></a>
        <a href="login.php"><?= t('login') ?></a>
    </div>
    <div class="footer-copy">&copy; <?= date('Y') ?> NG Business. <?= $lang==='fr'?'Tous droits réservés.':'All rights reserved.' ?></div>
</footer>

</body>
</html>
