<?php
require_once 'config/db.php';
require_once 'includes/functions.php';
require_once 'includes/lang.php';
require_once 'config/recaptcha.php';

if (!isPost()) {
    redirect(SITE_URL . '/cart.php?lang=' . urlencode($lang));
}

$postedLang = trim($_POST['lang'] ?? $lang);
if (in_array($postedLang, ['tr', 'en-US', 'en-GB', 'ru', 'zh'], true)) {
    $lang = $postedLang;
    $_SESSION['site_lang'] = $lang;
    $t = $translations[$lang];
}

$cart = getQuoteCart();

if (empty($cart)) {
    setMessage('error', 'Teklif listeniz boş.');
    redirect(SITE_URL . '/cart.php?lang=' . urlencode($lang));
}

$fullName = clean($_POST['full_name'] ?? '');
$email = clean($_POST['email'] ?? '');
$phone = clean($_POST['phone'] ?? '');
$note = trim($_POST['note'] ?? '');
$captchaResponse = trim($_POST['g-recaptcha-response'] ?? '');

if (!$fullName || !$email || !$phone) {
    setMessage('error', 'Lütfen zorunlu alanları doldurun.');
    redirect(SITE_URL . '/cart.php?lang=' . urlencode($lang));
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    setMessage('error', 'Geçerli bir e-posta adresi girin.');
    redirect(SITE_URL . '/cart.php?lang=' . urlencode($lang));
}

if (empty($captchaResponse)) {
    setMessage('error', 'Lütfen reCAPTCHA doğrulamasını tamamlayın.');
    redirect(SITE_URL . '/cart.php?lang=' . urlencode($lang));
}

/*
|--------------------------------------------------------------------------
| reCAPTCHA doğrulama
|--------------------------------------------------------------------------
*/
$verifyUrl = 'https://www.google.com/recaptcha/api/siteverify';
$postData = http_build_query([
    'secret'   => RECAPTCHA_SECRET_KEY,
    'response' => $captchaResponse,
    'remoteip' => $_SERVER['REMOTE_ADDR'] ?? '',
]);

$context = stream_context_create([
    'http' => [
        'method'  => 'POST',
        'header'  => "Content-type: application/x-www-form-urlencoded\r\n",
        'content' => $postData,
        'timeout' => 15,
    ],
]);

$verifyResult = @file_get_contents($verifyUrl, false, $context);
$captchaData = $verifyResult ? json_decode($verifyResult, true) : null;

if (empty($captchaData['success'])) {
    setMessage('error', 'reCAPTCHA doğrulaması başarısız oldu. Lütfen tekrar deneyin.');
    redirect(SITE_URL . '/cart.php?lang=' . urlencode($lang));
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        INSERT INTO quote_requests (full_name, email, phone, note, status)
        VALUES (?, ?, ?, ?, 'new')
    ");
    $stmt->execute([$fullName, $email, $phone, $note]);

    $quoteRequestId = $pdo->lastInsertId();

    $itemStmt = $pdo->prepare("
        INSERT INTO quote_request_items (quote_request_id, product_id, quantity)
        VALUES (?, ?, ?)
    ");

    foreach ($cart as $item) {
        $itemStmt->execute([
            $quoteRequestId,
            (int)$item['product_id'],
            (int)$item['quantity']
        ]);
    }

    $pdo->commit();

    clearQuoteCart();
    setMessage('success', 'Teklif talebiniz başarıyla gönderildi.');
    redirect(SITE_URL . '/cart.php?lang=' . urlencode($lang));
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    setMessage('error', 'Bir hata oluştu. Lütfen tekrar deneyin.');
    redirect(SITE_URL . '/cart.php?lang=' . urlencode($lang));
}