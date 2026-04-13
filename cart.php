<?php
require_once 'config/db.php';
require_once 'includes/functions.php';
require_once 'includes/lang.php';
require_once 'config/recaptcha.php';

$cart = getQuoteCart();
$productIds = array_keys($cart);
$products = [];
$message = getMessage();

if (!empty($productIds)) {
    $placeholders = implode(',', array_fill(0, count($productIds), '?'));

    $stmt = $pdo->prepare("
        SELECT p.*, c.name AS category_name
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        WHERE p.id IN ($placeholders) AND p.status = 'approved'
        ORDER BY p.id DESC
    ");
    $stmt->execute($productIds);
    $products = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($lang); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= SITE_NAME; ?> - <?= htmlspecialchars($t['cart_title']); ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
        body{
            font-family:'Montserrat',sans-serif;
            background:#f6f8fb;
            color:#1d2433;
        }

        a{
            text-decoration:none;
        }

        .site-navbar{
            background:rgba(255,255,255,.92);
            backdrop-filter:blur(10px);
            border-bottom:1px solid #e8edf4;
            box-shadow:0 8px 20px rgba(15,23,42,.05);
            position:sticky;
            top:0;
            z-index:1030;
            padding:6px 0 !important;
        }

        .brand-wrap{
            display:flex;
            align-items:center;
        }

        .site-logo{
            max-width:135px;
            height:auto;
            display:block;
            object-fit:contain;
        }

        .btn-soft{
            display:inline-flex;
            align-items:center;
            justify-content:center;
            gap:8px;
            border:none;
            text-decoration:none;
            border-radius:12px;
            padding:10px 16px;
            font-weight:700;
            transition:.2s ease;
            white-space:nowrap;
        }

        .btn-outline-modern{
            background:#fff;
            color:#111;
            border:1px solid #dfe5ee;
        }

        .btn-outline-modern:hover{
            background:#f8f9fb;
            color:#111;
        }

        .btn-dark-modern{
            background:#111;
            color:#fff;
        }

        .btn-dark-modern:hover{
            background:#000;
            color:#fff;
        }

        .layout-section{
            padding:28px 0;
        }

        .content-box,
        .product-detail-box{
            background:#fff;
            border-radius:20px;
            box-shadow:0 12px 32px rgba(15,23,42,.06);
            border:none;
        }

        .empty-box{
            background:#fff;
            border-radius:20px;
            padding:42px 24px;
            text-align:center;
            box-shadow:0 12px 32px rgba(15,23,42,.06);
        }

        .page-title{
            font-size:1.9rem;
            font-weight:800;
            color:#111;
            margin-bottom:6px;
        }

        .page-subtitle{
            color:#6c757d;
            margin-bottom:0;
            font-weight:500;
        }

        .form-control,
        .form-select,
        textarea{
            border-radius:14px !important;
            border:1px solid #dbe3ee !important;
            padding:13px 15px !important;
            font-size:0.95rem;
            box-shadow:none !important;
        }

        .form-control:focus,
        .form-select:focus,
        textarea:focus{
            border-color:#111 !important;
            box-shadow:0 0 0 0.15rem rgba(17,17,17,0.08) !important;
        }

        .form-label{
            font-size:0.9rem;
            font-weight:700;
            color:#1f2937;
            margin-bottom:8px;
        }

        .lang-dropdown{
            position:relative;
        }

        .lang-toggle{
            min-width:170px;
            background:#fff;
            border:1px solid #dfe5ee;
            color:#111;
            border-radius:12px;
            padding:10px 14px;
            font-weight:700;
            display:inline-flex;
            align-items:center;
            justify-content:space-between;
            gap:10px;
            cursor:pointer;
            box-shadow:0 6px 16px rgba(0,0,0,0.04);
        }

        .lang-toggle:hover{
            background:#f8f9fb;
        }

        .lang-menu{
            position:absolute;
            top:calc(100% + 10px);
            right:0;
            min-width:220px;
            background:#fff;
            border:1px solid #e8edf4;
            border-radius:16px;
            box-shadow:0 16px 40px rgba(15,23,42,.10);
            padding:8px;
            display:none;
            z-index:1100;
        }

        .lang-menu.show{
            display:block;
        }

        .lang-option{
            display:flex;
            align-items:center;
            gap:10px;
            width:100%;
            padding:10px 12px;
            border-radius:12px;
            color:#1d2433;
            font-weight:600;
            transition:.2s ease;
        }

        .lang-option:hover{
            background:#f5f7fb;
            color:#111;
        }

        .lang-flag{
            font-size:18px;
            line-height:1;
        }

        .lang-current{
            display:flex;
            align-items:center;
            gap:8px;
        }

        .captcha-wrap{
            margin-top:16px;
            margin-bottom:16px;
            overflow-x:auto;
        }

        .qty-control a{
            transition:.2s ease;
        }

        .qty-control a:hover{
            background:#f1f5f9 !important;
        }

        @media(max-width:768px){
            .site-logo{
                max-width:115px;
            }
        }

        @media(max-width:576px){
            .site-logo{
                max-width:100px;
            }

            .page-title{
                font-size:1.5rem;
            }

            .btn-soft{
                padding:9px 12px;
                font-size:.84rem;
            }

            .lang-toggle{
                min-width:145px;
                padding:9px 12px;
                font-size:.84rem;
            }

            .lang-menu{
                min-width:190px;
            }
        }
    </style>
</head>
<body>

<nav class="site-navbar">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center gap-3 flex-wrap">
            <a href="<?= SITE_URL; ?>/index.php?lang=<?= urlencode($lang); ?>" class="brand-wrap text-decoration-none">
                <?php
                $mainLogo = 'assets/images/AmusementWorldBg.png';
                // $mainLogo = 'assets/images/logo-small.png';
                ?>
                <img src="<?= SITE_URL . '/' . $mainLogo; ?>" alt="Amusement World" class="site-logo">
            </a>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                <div class="lang-dropdown" id="langDropdown">
                    <button type="button" class="lang-toggle" id="langToggle">
                        <span class="lang-current">
                            <span class="lang-flag"><?= $langOptions[$lang]['flag']; ?></span>
                            <span><?= htmlspecialchars($langOptions[$lang]['label']); ?></span>
                        </span>
                        <i class="fa-solid fa-chevron-down"></i>
                    </button>

                    <div class="lang-menu" id="langMenu">
                        <?php foreach ($langOptions as $code => $option): ?>
                            <a
                                href="cart.php?lang=<?= urlencode($code); ?>"
                                class="lang-option"
                            >
                                <span class="lang-flag"><?= $option['flag']; ?></span>
                                <span><?= htmlspecialchars($option['label']); ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <a href="<?= SITE_URL; ?>/cart.php?lang=<?= urlencode($lang); ?>" class="btn-soft btn-outline-modern position-relative">
                    <i class="fa-solid fa-bag-shopping"></i>
                    <?= $t['quote_list']; ?>
                    <?php if (function_exists('getQuoteCartCount') && getQuoteCartCount() > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-dark">
                            <?= getQuoteCartCount(); ?>
                        </span>
                    <?php endif; ?>
                </a>

                <?php if (!isset($_SESSION['user'])): ?>
                    <a href="<?= SITE_URL; ?>/login.php" class="btn-soft btn-outline-modern">
                        <i class="fa-solid fa-right-to-bracket"></i>
                        <?= $t['login']; ?>
                    </a>
                    <a href="<?= SITE_URL; ?>/register.php" class="btn-soft btn-dark-modern">
                        <i class="fa-solid fa-store"></i>
                        <?= $t['seller_join']; ?>
                    </a>
                <?php else: ?>
                    <?php if ($_SESSION['user']['role'] === 'admin'): ?>
                        <a href="<?= SITE_URL; ?>/admin/index.php" class="btn-soft btn-outline-modern">
                            <i class="fa-solid fa-gauge"></i>
                            <?= $t['panel']; ?>
                        </a>
                    <?php else: ?>
                        <a href="<?= SITE_URL; ?>/manufacturer/index.php" class="btn-soft btn-outline-modern">
                            <i class="fa-solid fa-gauge"></i>
                            <?= $t['panel']; ?>
                        </a>
                    <?php endif; ?>

                    <a href="<?= SITE_URL; ?>/logout.php" class="btn-soft btn-dark-modern">
                        <i class="fa-solid fa-arrow-right-from-bracket"></i>
                        <?= $t['logout']; ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<div class="layout-section">
    <div class="container">
        <div class="content-box p-4 mb-4">
            <h1 class="page-title"><?= $t['cart_title']; ?></h1>
            <p class="page-subtitle"><?= $t['cart_subtitle']; ?></p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert alert-<?= $message['type'] === 'error' ? 'danger' : 'success'; ?> mb-4">
                <?= htmlspecialchars($message['text']); ?>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="content-box p-4">
                    <h4 class="fw-bold mb-4"><?= $t['selected_products']; ?></h4>

                    <?php if ($products): ?>
                        <div class="d-flex flex-column gap-3">
                            <?php foreach ($products as $product): ?>
                                <div class="border rounded-4 p-3">
                                    <div class="row align-items-center g-3">
                                        <div class="col-md-2">
                                            <?php if (!empty($product['featured_image'])): ?>
                                                <img src="<?= htmlspecialchars($product['featured_image']); ?>" alt="" style="width:100%;height:90px;object-fit:cover;border-radius:14px;">
                                            <?php else: ?>
                                                <div style="width:100%;height:90px;background:#eef2f7;border-radius:14px;" class="d-flex align-items-center justify-content-center">
                                                    <i class="fa-solid fa-image text-secondary"></i>
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                        <div class="col-md-5">
                                            <div class="fw-bold"><?= htmlspecialchars($product['title']); ?></div>
                                            <div class="text-muted small"><?= htmlspecialchars(trCategory($product['category_name'] ?? '-', $lang)); ?></div>
                                        </div>

                                        <div class="col-md-2">
                                            <div class="text-muted small mb-2"><?= $t['quantity']; ?></div>

                                            <div class="d-inline-flex align-items-center border rounded-pill overflow-hidden qty-control">
                                                <a href="update_cart_quantity.php?id=<?= $product['id']; ?>&action=decrease"
                                                   class="px-3 py-2 text-dark border-end"
                                                   title="<?= htmlspecialchars($t['decrease']); ?>"
                                                   style="background:#fff;">
                                                    <i class="fa-solid fa-minus"></i>
                                                </a>

                                                <div class="px-3 py-2 fw-semibold text-center" style="min-width:48px;background:#f8f9fb;">
                                                    <?= (int)$cart[$product['id']]['quantity']; ?>
                                                </div>

                                                <a href="update_cart_quantity.php?id=<?= $product['id']; ?>&action=increase"
                                                   class="px-3 py-2 text-dark border-start"
                                                   title="<?= htmlspecialchars($t['increase']); ?>"
                                                   style="background:#fff;">
                                                    <i class="fa-solid fa-plus"></i>
                                                </a>
                                            </div>
                                        </div>

                                        <div class="col-md-3 text-md-end">
                                            <a href="product.php?slug=<?= urlencode($product['slug']); ?>&lang=<?= urlencode($lang); ?>" class="btn-soft btn-outline-modern mb-2">
                                                <i class="fa-solid fa-eye"></i> <?= $t['view']; ?>
                                            </a>
                                            <a href="remove_from_cart.php?id=<?= $product['id']; ?>" class="btn-soft btn-dark-modern" onclick="return confirm('<?= htmlspecialchars($t['remove_confirm'], ENT_QUOTES); ?>')">
                                                <i class="fa-solid fa-trash"></i> <?= $t['remove']; ?>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-box">
                            <i class="fa-solid fa-bag-shopping fa-2x mb-3 text-secondary"></i>
                            <h4 class="fw-bold"><?= $t['cart_empty']; ?></h4>
                            <p class="text-muted mb-3"><?= $t['cart_empty_text']; ?></p>
                            <a href="index.php?lang=<?= urlencode($lang); ?>" class="btn-soft btn-dark-modern">
                                <i class="fa-solid fa-arrow-left"></i>
                                <?= $t['go_products']; ?>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="product-detail-box p-4">
                    <h4 class="fw-bold mb-3"><?= $t['quote_form_title']; ?></h4>
                    <p class="text-muted"><?= $t['quote_form_text']; ?></p>

                    <?php if ($products): ?>
                        <form method="POST" action="request_quote.php">
                            <input type="hidden" name="lang" value="<?= htmlspecialchars($lang); ?>">

                            <div class="mb-3">
                                <label class="form-label"><?= $t['name']; ?> *</label>
                                <input type="text" name="full_name" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label"><?= $t['email']; ?> *</label>
                                <input type="email" name="email" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label"><?= $t['phone']; ?> *</label>
                                <input type="text" name="phone" class="form-control" required>
                            </div>

                            <div class="mb-4">
                                <label class="form-label"><?= $t['note']; ?></label>
                                <textarea name="note" rows="5" class="form-control" placeholder="<?= htmlspecialchars($t['note_placeholder']); ?>"></textarea>
                            </div>

                            <div class="captcha-wrap">
                                <div class="g-recaptcha" data-sitekey="<?= htmlspecialchars(RECAPTCHA_SITE_KEY); ?>"></div>
                            </div>

                            <button type="submit" class="btn-soft btn-dark-modern w-100">
                                <i class="fa-solid fa-paper-plane"></i>
                                <?= $t['submit_quote']; ?>
                            </button>
                        </form>
                    <?php else: ?>
                        <div class="text-muted"><?= $t['quote_form_empty']; ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const langToggle = document.getElementById('langToggle');
const langMenu = document.getElementById('langMenu');
const langDropdown = document.getElementById('langDropdown');

if (langToggle && langMenu && langDropdown) {
    langToggle.addEventListener('click', function (e) {
        e.stopPropagation();
        langMenu.classList.toggle('show');
    });

    document.addEventListener('click', function (e) {
        if (!langDropdown.contains(e.target)) {
            langMenu.classList.remove('show');
        }
    });
}
</script>

<script src="https://www.google.com/recaptcha/api.js" async defer></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>