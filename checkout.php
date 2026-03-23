<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/lang.php';

requireLogin();

$cart  = $_SESSION['cart'] ?? [];
$total = cartTotal();

if (empty($cart)) { header('Location: cart.php'); exit; }

$errors = [];
$success = false;
$order_number = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name      = trim($_POST['name']       ?? '');
    $phone     = trim($_POST['phone']      ?? '');
    $address   = trim($_POST['address']    ?? '');
    $payment   = $_POST['payment_method']  ?? '';
    $pay_ref   = trim($_POST['payment_ref']?? '');
    $note      = trim($_POST['note']       ?? '');

    if (!$name)    $errors[] = $lang==='fr'?'Nom requis.':'Name required.';
    if (!$phone)   $errors[] = $lang==='fr'?'Téléphone requis.':'Phone required.';
    if (!$address) $errors[] = $lang==='fr'?'Adresse requise.':'Address required.';
    if (!in_array($payment,['mpesa_1','mpesa_2','orange_money','airtel_1','airtel_2'])) $errors[] = $lang==='fr'?'Choisissez un moyen de paiement.':'Choose a payment method.';
    if (!$pay_ref) $errors[] = $lang==='fr'?'Référence de paiement requise.':'Payment reference required.';

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            $order_number = generateOrderNumber();
            $stmt = $pdo->prepare("INSERT INTO orders (user_id,order_number,total_amount,payment_method,payment_ref,shipping_address,notes) VALUES (?,?,?,?,?,?,?)");
            $stmt->execute([currentUser()['id'], $order_number, $total, $payment, $pay_ref, "$name | $phone | $address", $note]);
            $order_id = $pdo->lastInsertId();

            $item_stmt = $pdo->prepare("INSERT INTO order_items (order_id,product_id,quantity,size,color,price) VALUES (?,?,?,?,?,?)");
            foreach ($cart as $item) {
                $item_stmt->execute([$order_id, $item['product_id'], $item['qty'], $item['size'], $item['color'], $item['price']]);
                // Decrease stock
                $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?")->execute([$item['qty'], $item['product_id']]);
            }
            $pdo->commit();
            clearCart();
            $success = true;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Error: ' . $e->getMessage();
        }
    }
}

$payment_methods = [
    'mpesa_1'      => ['label' => 'M-Pesa',       'number' => '0826013263', 'name' => 'SORELLE DEFO MAWABO',       'icon' => '🟢'],
    'mpesa_2'      => ['label' => 'M-Pesa',       'number' => '0813170944', 'name' => 'DEFO MAWABO EMILE SORELLE', 'icon' => '🟢'],
    'orange_money' => ['label' => 'Orange Money', 'number' => '0852318816', 'name' => 'EMILE SORELLE DEFO MEWABO', 'icon' => '🟠'],
    'airtel_1'     => ['label' => 'Airtel Money', 'number' => '0999382126', 'name' => 'DEFO MEWABO EMILE SORELLE', 'icon' => '🔴'],
    'airtel_2'     => ['label' => 'Airtel Money', 'number' => '0974586255', 'name' => 'DEFO MEWABO EMILE SORELLE', 'icon' => '🔴'],
];
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= t('checkout_title') ?> – NG Business</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>

<nav class="navbar">
    <a href="index.php" class="navbar-brand">NG <span>Business</span></a>
    <ul class="navbar-nav">
        <li><a href="index.php">🏠 <?= t('home') ?></a></li>
        <li><a href="cart.php">🛒 <?= t('cart') ?></a></li>
        <li><a href="logout.php">👤 <?= t('logout') ?></a></li>
    </ul>
    <div class="lang-switcher">
        <a href="?lang=en" class="<?= $lang==='en'?'active':'' ?>">EN</a>
        <a href="?lang=fr" class="<?= $lang==='fr'?'active':'' ?>">FR</a>
    </div>
</nav>

<div class="container section">

<?php if($success): ?>
    <!-- SUCCESS -->
    <div style="text-align:center;padding:3rem 1rem;max-width:600px;margin:0 auto;">
        <div style="font-size:4rem;margin-bottom:1rem;">🎉</div>
        <h2 style="font-family:var(--font-display);font-size:2rem;color:var(--success);margin-bottom:0.5rem;">
            <?= $lang==='fr'?'Commande passée !':'Order Placed!' ?>
        </h2>
        <p style="color:var(--gray);margin-bottom:1.5rem;">
            <?= $lang==='fr'
                ? "Votre commande <strong>#$order_number</strong> a été reçue. Nous la traiterons dès confirmation du paiement."
                : "Your order <strong>#$order_number</strong> has been received. We'll process it once payment is confirmed." ?>
        </p>
        <div class="alert alert-info" style="text-align:left;">
            <strong><?= $lang==='fr'?'N° de commande :':'Order Number:' ?></strong> <?= $order_number ?>
        </div>
        <div style="display:flex;gap:1rem;justify-content:center;margin-top:1.5rem;flex-wrap:wrap;">
            <a href="orders.php?lang=<?= $lang ?>" class="btn btn-primary">📦 <?= t('my_orders') ?></a>
            <a href="index.php?lang=<?= $lang ?>" class="btn btn-outline">🏠 <?= t('home') ?></a>
        </div>
    </div>
<?php else: ?>

    <h1 class="section-title">💳 <?= t('checkout_title') ?></h1>

    <?php foreach($errors as $e): ?>
        <div class="alert alert-error">❌ <?= $e ?></div>
    <?php endforeach; ?>

    <div style="display:grid;grid-template-columns:1fr 360px;gap:2rem;margin-top:1.5rem;align-items:start;">
        <!-- FORM -->
        <form method="POST">
            <div style="background:white;border-radius:var(--radius);padding:1.8rem;box-shadow:var(--shadow);margin-bottom:1.5rem;">
                <h3 style="margin-bottom:1.2rem;font-family:var(--font-display);">📋 <?= $lang==='fr'?'Informations de livraison':'Delivery Information' ?></h3>
                <div class="form-group">
                    <label class="form-label"><?= t('full_name') ?> *</label>
                    <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($_POST['name'] ?? currentUser()['name']) ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label"><?= t('phone') ?> *</label>
                    <input type="tel" name="phone" class="form-control" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" placeholder="6XX XXX XXX" required>
                </div>
                <div class="form-group">
                    <label class="form-label"><?= t('address') ?> *</label>
                    <textarea name="address" class="form-control" rows="3" required><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label"><?= t('order_note') ?></label>
                    <textarea name="note" class="form-control" rows="2"><?= htmlspecialchars($_POST['note'] ?? '') ?></textarea>
                </div>
            </div>

            <div style="background:white;border-radius:var(--radius);padding:1.8rem;box-shadow:var(--shadow);">
                <h3 style="margin-bottom:1.2rem;font-family:var(--font-display);">📱 <?= t('payment') ?> *</h3>
                <p style="color:var(--gray);font-size:0.85rem;margin-bottom:1rem;">
                    <?= $lang==='fr'
                        ? 'Envoyez le montant total au numéro correspondant, puis saisissez la référence de transaction ci-dessous.'
                        : 'Send the total amount to the corresponding number, then enter your transaction reference below.' ?>
                </p>
                <div class="radio-group" id="payment-group">
                    <?php foreach($payment_methods as $key => $pm): ?>
                    <label class="radio-option" onclick="setPayment('<?= $key ?>', this)">
                        <input type="radio" name="payment_method" value="<?= $key ?>" <?= ($_POST['payment_method'] ?? '') === $key ? 'checked' : '' ?>>
                        <span class="radio-icon"><?= $pm['icon'] ?></span>
                        <div>
                            <div class="radio-label"><?= $pm['label'] ?></div>
                            <div style="font-size:0.82rem;color:var(--gray);"><?= $lang==='fr'?'Numéro :':'Number:' ?> <strong><?= $pm['number'] ?></strong></div>
                            <div style="font-size:0.78rem;color:var(--gray);">👤 <?= $pm['name'] ?></div>
                        </div>
                    </label>
                    <?php endforeach; ?>
                </div>

                <div class="form-group" style="margin-top:1.2rem;">
                    <label class="form-label"><?= t('payment_ref') ?> *</label>
                    <input type="text" name="payment_ref" class="form-control" value="<?= htmlspecialchars($_POST['payment_ref'] ?? '') ?>" placeholder="Ex: TXN12345678" required>
                </div>

                <button type="submit" class="btn btn-primary btn-block" style="margin-top:0.5rem;padding:0.9rem;">
                    ✅ <?= t('place_order') ?>
                </button>
            </div>
        </form>

        <!-- ORDER SUMMARY -->
        <div class="cart-summary">
            <h3 style="margin-bottom:1rem;font-family:var(--font-display);"><?= $lang==='fr'?'Récapitulatif':'Order Summary' ?></h3>
            <?php foreach($cart as $item): ?>
            <div class="cart-summary-row" style="font-size:0.85rem;">
                <span><?= htmlspecialchars($item['name']) ?><?= $item['size'] ? ' ('.$item['size'].')' : '' ?> ×<?= $item['qty'] ?></span>
                <span><?= number_format($item['price']*$item['qty'],0,',',' ') ?></span>
            </div>
            <?php endforeach; ?>
            <div class="cart-summary-row" style="margin-top:0.5rem;">
                <span><?= t('total') ?></span>
                <span style="color:var(--accent);"><?= number_format($total,0,',',' ') ?> <?= t('currency') ?></span>
            </div>
        </div>
    </div>
<?php endif; ?>
</div>

<footer class="footer">
    <div class="footer-brand">NG Business</div>
    <div class="footer-copy">&copy; <?= date('Y') ?> NG Business.</div>
</footer>

<script>
function setPayment(key, el) {
    document.querySelectorAll('.radio-option').forEach(r => r.classList.remove('selected'));
    el.classList.add('selected');
}
// Restore selected on page load
document.querySelectorAll('.radio-option input:checked').forEach(inp => {
    inp.closest('.radio-option').classList.add('selected');
});
</script>
</body>
</html>
