<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

$productId = (int)($_GET['id'] ?? 0);

if ($productId <= 0) {
    setMessage('error', 'Geçersiz ürün.');
    redirect(SITE_URL . '/index.php');
}

$stmt = $pdo->prepare("SELECT id FROM products WHERE id = ? AND status = 'approved' LIMIT 1");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    setMessage('error', 'Ürün bulunamadı veya aktif değil.');
    redirect(SITE_URL . '/index.php');
}

addToQuoteCart($productId);

setMessage('success', 'Ürün teklif listesine eklendi.');
redirect(SITE_URL . '/cart.php');