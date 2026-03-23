<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/lang.php';

// Test adding a product to cart directly
if (isset($_GET['test'])) {
    echo "<h2>Testing Cart Functionality</h2>";
    echo "<p>Session ID: " . session_id() . "</p>";
    echo "<p>Cart before: " . json_encode($_SESSION['cart'] ?? []) . "</p>";
    
    // Add product ID 1
    addToCart(1, 1, 'M', 'Black', 15000, 'Test Product');
    
    echo "<p>Cart after: " . json_encode($_SESSION['cart'] ?? []) . "</p>";
    echo "<p><a href='test_cart.php?check=1'>Check Cart on Page Load</a></p>";
}

if (isset($_GET['check'])) {
    echo "<h2>Cart Contents Check</h2>";
    echo "<p>Session ID: " . session_id() . "</p>";
    echo "<p>Cart: " . json_encode($_SESSION['cart'] ?? []) . "</p>";
    echo "<p>Cart Count: " . cartCount() . "</p>";
    echo "<p>Cart Total: " . cartTotal() . "</p>";
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Cart Test</title>
</head>
<body>
<h1>Cart Debug Tool</h1>
<p><a href="test_cart.php?test=1">Test Add to Cart</a></p>
<p><a href="test_cart.php?check=1">Check Current Cart</a></p>
<p><a href="cart.php">View Full Cart</a></p>
<hr>
<pre>
Current Session:
<?= json_encode($_SESSION, JSON_PRETTY_PRINT) ?>
</pre>
</body>
</html>
