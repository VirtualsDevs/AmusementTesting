<?php
require_once 'config/db.php';
require_once 'includes/functions.php';
require_once 'includes/lang.php';

$productId = (int)($_GET['id'] ?? 0);
$action = trim($_GET['action'] ?? '');

$cart = getQuoteCart();

if ($productId <= 0 || !isset($cart[$productId])) {
    setMessage('error', 'Geçersiz ürün.');
    redirect(SITE_URL . '/cart.php?lang=' . urlencode($lang));
}

$currentQty = (int)$cart[$productId]['quantity'];

if ($action === 'increase') {
    $newQty = $currentQty + 1;
} elseif ($action === 'decrease') {
    $newQty = $currentQty - 1;
} else {
    setMessage('error', 'Geçersiz işlem.');
    redirect(SITE_URL . '/cart.php?lang=' . urlencode($lang));
}

if ($newQty < 1) {
    $newQty = 1;
}

if ($newQty > 100) {
    $newQty = 100;
}

updateQuoteCartQuantity($productId, $newQty);

redirect(SITE_URL . '/cart.php?lang=' . urlencode($lang));