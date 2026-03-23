<?php
// includes/auth.php - Session & Auth Helpers

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /ng_business/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}

function requireAdmin() {
    if (!isAdmin()) {
        header('Location: /ng_business/index.php');
        exit;
    }
}

function loginUser($user) {
    $_SESSION['user_id']   = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email']= $user['email'];
    $_SESSION['role']      = $user['role'];
}

function logoutUser() {
    session_destroy();
    header('Location: /ng_business/index.php');
    exit;
}

function currentUser() {
    return [
        'id'    => $_SESSION['user_id']   ?? null,
        'name'  => $_SESSION['user_name'] ?? '',
        'email' => $_SESSION['user_email'] ?? '',
        'role'  => $_SESSION['role']      ?? 'customer',
    ];
}

// Cart helpers
function cartCount() {
    return isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'qty')) : 0;
}

function addToCart($product_id, $qty, $size, $color, $price, $name) {
    if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
    $key = $product_id . '_' . $size . '_' . $color;
    if (isset($_SESSION['cart'][$key])) {
        $_SESSION['cart'][$key]['qty'] += $qty;
    } else {
        $_SESSION['cart'][$key] = compact('product_id','qty','size','color','price','name');
    }
}

function removeFromCart($key) {
    unset($_SESSION['cart'][$key]);
}

function clearCart() {
    $_SESSION['cart'] = [];
}

function cartTotal() {
    $total = 0;
    foreach ($_SESSION['cart'] ?? [] as $item) {
        $total += $item['price'] * $item['qty'];
    }
    return $total;
}

function generateOrderNumber() {
    return 'NG' . strtoupper(substr(md5(uniqid()), 0, 8));
}
