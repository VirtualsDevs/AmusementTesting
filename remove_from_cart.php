<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

$productId = (int)($_GET['id'] ?? 0);

if ($productId > 0) {
    removeFromQuoteCart($productId);
    setMessage('success', 'Ürün teklif listesinden kaldırıldı.');
}

redirect(SITE_URL . '/cart.php');