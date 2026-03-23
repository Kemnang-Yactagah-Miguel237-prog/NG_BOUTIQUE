<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/lang.php';

$id = intval($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT p.*, c.name_en as cat_en, c.name_fr as cat_fr FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ? AND p.status='active'");
$stmt->execute([$id]);
$p = $stmt->fetch();

if (!$p) { header('Location: index.php'); exit; }

$msg = '';
// Handle add to cart
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_cart']) || isset($_POST['qty'])) {
        $qty   = max(1, intval($_POST['qty'] ?? 1));
        $size  = isset($_POST['size']) ? htmlspecialchars($_POST['size']) : '';
        $color = isset($_POST['color']) ? htmlspecialchars($_POST['color']) : '';
        if ($p['stock'] >= $qty) {
            addToCart($p['id'], $qty, $size, $color, $p['price'], productName($p));
            session_write_close();
            header('Location: product.php?id=' . $id . '&success=1&lang=' . $lang);
            exit;
        } else {
            $msg = 'error';
        }
    }
}

// Get success message from URL parameter
if (isset($_GET['success']) && $_GET['success'] == 1) {
    $msg = 'success';
}

$sizes  = $p['sizes']  ? explode(',', $p['sizes'])  : [];
$colors = $p['colors'] ? explode(',', $p['colors']) : [];
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars(productName($p)) ?> – NG Business</title>
<link rel="stylesheet" href="assets/style.css">
<style>
.product-detail { display: grid; grid-template-columns: 1fr 1fr; gap: 3rem; align-items: start; margin-top: 2rem; }
.product-detail-img { border-radius: var(--radius); overflow: hidden; background: linear-gradient(135deg,#f0e6d3,#e8d5b7); height: 400px; display:flex;align-items:center;justify-content:center;font-size:6rem; }
.detail-price { font-size: 2rem; font-weight: 700; color: var(--accent); margin: 1rem 0; }
.size-grid, .color-grid { display: flex; flex-wrap: wrap; gap: 0.5rem; margin-top: 0.5rem; }
.size-btn, .color-btn {
    padding: 0.4rem 0.8rem;
    border: 2px solid var(--border);
    border-radius: var(--radius-sm);
    cursor: pointer;
    font-size: 0.85rem;
    font-family: var(--font-body);
    background: white;
    transition: all 0.2s;
}
.size-btn:hover, .size-btn.active { border-color: var(--gold); background: #fdf9f0; font-weight:600; }
.color-btn:hover, .color-btn.active { border-color: var(--accent); }
@media(max-width:768px){ .product-detail{ grid-template-columns:1fr; gap:1.5rem; } }
</style>
</head>
<body>

<nav class="navbar">
    <a href="index.php" class="navbar-brand">NG <span>Business</span></a>
    <ul class="navbar-nav">
        <li><a href="index.php">🏠 <?= t('home') ?></a></li>
        <li><a href="cart.php">🛒 <?= t('cart') ?><?php if(cartCount()): ?><span class="cart-badge"><?= cartCount() ?></span><?php endif; ?></a></li>
        <?php if(isLoggedIn()): ?>
            <li><a href="orders.php">📦 <?= t('my_orders') ?></a></li>
            <li><a href="logout.php">👤 <?= t('logout') ?></a></li>
        <?php else: ?>
            <li><a href="login.php">👤 <?= t('login') ?></a></li>
        <?php endif; ?>
    </ul>
    <div class="lang-switcher">
        <a href="?id=<?= $id ?>&lang=en" class="<?= $lang==='en'?'active':'' ?>">EN</a>
        <a href="?id=<?= $id ?>&lang=fr" class="<?= $lang==='fr'?'active':'' ?>">FR</a>
    </div>
</nav>

<div class="container section">
    <a href="index.php" class="btn btn-outline btn-sm" style="margin-bottom:1.5rem;">← <?= t('back') ?></a>

    <?php if($msg === 'success'): ?>
        <div class="alert alert-success">✅ <?= $lang==='fr'?'Produit ajouté au panier !':'Product added to cart!' ?> <a href="cart.php" style="font-weight:600;"><?= t('cart') ?> →</a></div>
    <?php elseif($msg === 'error'): ?>
        <div class="alert alert-error">❌ <?= $lang==='fr'?'Stock insuffisant.':'Insufficient stock.' ?></div>
    <?php endif; ?>

    <div class="product-detail">
        <!-- IMAGE -->
        <div>
            <?php if($p['image'] && file_exists(__DIR__.'/assets/uploads/'.$p['image'])): ?>
                <img src="assets/uploads/<?= htmlspecialchars($p['image']) ?>" style="width:100%;height:400px;object-fit:cover;border-radius:var(--radius);" alt="">
            <?php else: ?>
                <div class="product-detail-img">👗</div>
            <?php endif; ?>
        </div>

        <!-- INFO -->
        <div id="add">
            <div style="color:var(--gray);font-size:0.85rem;margin-bottom:0.3rem;"><?= htmlspecialchars($lang==='fr' ? $p['cat_fr'] : $p['cat_en']) ?></div>
            <h1 style="font-family:var(--font-display);font-size:2rem;font-weight:700;"><?= htmlspecialchars(productName($p)) ?></h1>
            <div class="detail-price"><?= number_format($p['price'],0,',',' ') ?> <?= t('currency') ?></div>
            <p style="color:var(--gray);margin-bottom:1.5rem;"><?= htmlspecialchars(productDesc($p)) ?></p>

            <?php if($p['stock'] > 0): ?>
            <form method="POST" id="add-to-cart-form">
                <?php if(!empty($sizes)): ?>
                <div class="form-group">
                    <div class="form-label"><?= t('size') ?></div>
                    <div class="size-grid">
                        <?php foreach($sizes as $s): 
                            $trimmed = trim($s);
                        ?>
                        <label style="cursor:pointer;">
                            <input type="radio" name="size" value="<?= htmlspecialchars($trimmed) ?>" style="display:none;">
                            <span class="size-btn"><?= htmlspecialchars($trimmed) ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if(!empty($colors)): ?>
                <div class="form-group">
                    <div class="form-label"><?= t('color') ?></div>
                    <div class="color-grid">
                        <?php foreach($colors as $c): 
                            $trimmed = trim($c);
                        ?>
                        <label style="cursor:pointer;">
                            <input type="radio" name="color" value="<?= htmlspecialchars($trimmed) ?>" style="display:none;">
                            <span class="color-btn"><?= htmlspecialchars($trimmed) ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <div class="form-group">
                    <div class="form-label"><?= t('quantity') ?> (<?= $lang==='fr'?'Stock: ':'Stock: ' ?><?= $p['stock'] ?>)</div>
                    <input type="number" name="qty" id="qty" value="1" min="1" max="<?= $p['stock'] ?>" style="width:100%;max-width:120px;padding:0.5rem;border:1px solid var(--border);border-radius:var(--radius-sm);">
                </div>

                <button type="submit" id="add-cart-btn" name="add_cart" value="1" class="btn btn-primary btn-block" style="cursor:pointer;">🛒 <?= t('add_to_cart') ?></button>
            </form>
            <?php else: ?>
                <div class="alert alert-warning">⚠️ <?= t('out_of_stock') ?></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<footer class="footer">
    <div class="footer-brand">NG Business</div>
    <div class="footer-copy">&copy; <?= date('Y') ?> NG Business.</div>
</footer>

<script>
// Toggle active class on size/color buttons
document.querySelectorAll('.size-grid label, .color-grid label').forEach(label => {
    label.addEventListener('click', function(e) {
        e.preventDefault();
        const input = this.querySelector('input');
        input.checked = true;
        const grid = this.closest('.size-grid, .color-grid');
        grid.querySelectorAll('span').forEach(s => s.classList.remove('active'));
        this.querySelector('span').classList.add('active');
    });
});

// Ensure form submits when button is clicked
document.getElementById('add-cart-btn')?.addEventListener('click', function(e) {
    const form = document.getElementById('add-to-cart-form');
    // Don't prevent default - let form submit naturally
});
</script>
</body>
</html>
