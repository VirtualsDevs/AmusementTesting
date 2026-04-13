<?php
require_once 'config/db.php';
require_once 'includes/functions.php';
require_once 'includes/lang.php';

$slug = trim($_GET['slug'] ?? '');

if (empty($slug)) {
    redirect(SITE_URL . '/index.php?lang=' . urlencode($lang));
}

$stmt = $pdo->prepare("
    SELECT 
        p.*,
        c.name AS category_name,
        c.slug AS category_slug,
        u.name AS manufacturer_name,
        u.company_name
    FROM products p
    INNER JOIN categories c ON c.id = p.category_id
    INNER JOIN users u ON u.id = p.user_id
    WHERE p.slug = ? AND p.status = 'approved'
    LIMIT 1
");
$stmt->execute([$slug]);
$product = $stmt->fetch();

if (!$product) {
    redirect(SITE_URL . '/index.php?lang=' . urlencode($lang));
}

$pdo->prepare("UPDATE products SET view_count = view_count + 1 WHERE id = ?")->execute([$product['id']]);

$ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;

$viewLogStmt = $pdo->prepare("
    INSERT INTO product_views (product_id, ip_address, user_agent)
    VALUES (?, ?, ?)
");
$viewLogStmt->execute([$product['id'], $ipAddress, $userAgent]);

$relatedStmt = $pdo->prepare("
    SELECT id, title, slug, featured_image
    FROM products
    WHERE status = 'approved' AND category_id = ? AND id != ?
    ORDER BY id DESC
    LIMIT 3
");
$relatedStmt->execute([$product['category_id'], $product['id']]);
$relatedProducts = $relatedStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($lang); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= SITE_NAME; ?> - <?= htmlspecialchars($product['title']); ?></title>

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

        .product-detail-box{
            background:#fff;
            border-radius:20px;
            box-shadow:0 12px 32px rgba(15,23,42,.06);
            border:none;
        }

        .detail-image{
            width:100%;
            height:420px;
            object-fit:cover;
            border-radius:20px;
            background:#eef2f7;
        }

        .detail-meta{
            display:flex;
            flex-wrap:wrap;
            gap:12px;
            margin-bottom:18px;
        }

        .meta-chip{
            padding:9px 14px;
            border-radius:999px;
            background:#f1f5f9;
            color:#334155;
            font-size:.86rem;
            font-weight:700;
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

        .section-title{
            font-size:1.05rem;
            font-weight:800;
            margin-bottom:12px;
            color:#111;
        }

        .detail-text{
            color:#4b5563;
            line-height:1.8;
            white-space:pre-line;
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

        @media(max-width:768px){
            .site-logo{
                max-width:115px;
            }

            .detail-image{
                height:320px;
            }
        }

        @media(max-width:576px){
            .site-logo{
                max-width:100px;
            }

            .detail-image{
                height:260px;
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
                                href="product.php?slug=<?= urlencode($product['slug']); ?>&lang=<?= urlencode($code); ?>"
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
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="product-detail-box p-4">
                    <div class="mb-4">
                        <?php if (!empty($product['featured_image'])): ?>
                            <img src="<?= htmlspecialchars($product['featured_image']); ?>" alt="<?= htmlspecialchars($product['title']); ?>" class="detail-image">
                        <?php else: ?>
                            <div class="detail-image d-flex align-items-center justify-content-center">
                                <i class="fa-solid fa-image fa-3x text-secondary"></i>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="detail-meta">
                        <span class="meta-chip">
                            <i class="fa-solid fa-folder-tree me-1"></i>
                            <?= htmlspecialchars(trCategory($product['category_name'], $lang)); ?>
                        </span>
                        <span class="meta-chip">
                            <i class="fa-solid fa-eye me-1"></i>
                            <?= (int)$product['view_count'] + 1; ?> <?= $t['views']; ?>
                        </span>
                        <span class="meta-chip">
                            <i class="fa-solid fa-calendar me-1"></i>
                            <?= date('d.m.Y', strtotime($product['created_at'])); ?>
                        </span>
                    </div>

                    <h1 class="page-title mb-3"><?= htmlspecialchars($product['title']); ?></h1>

                    <?php if (!empty($product['short_description'])): ?>
                        <p class="page-subtitle mb-4"><?= htmlspecialchars($product['short_description']); ?></p>
                    <?php endif; ?>

                    <div class="mb-4">
                        <div class="section-title"><?= $t['product_description']; ?></div>
                        <div class="detail-text"><?= nl2br(htmlspecialchars($product['description'])); ?></div>
                    </div>

                    <?php if (!empty($product['specifications'])): ?>
                        <div class="mb-2">
                            <div class="section-title"><?= $t['technical_specs']; ?></div>
                            <div class="detail-text"><?= nl2br(htmlspecialchars($product['specifications'])); ?></div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="product-detail-box p-4 mb-4">
                    <div class="section-title"><?= $t['product_info']; ?></div>

                    <div class="mb-3">
                        <div class="text-muted small mb-1"><?= $t['manufacturer']; ?></div>
                        <div class="fw-semibold"><?= htmlspecialchars($product['manufacturer_name']); ?></div>
                        <?php if (!empty($product['company_name'])): ?>
                            <div class="text-muted"><?= htmlspecialchars($product['company_name']); ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <div class="text-muted small mb-1"><?= $t['category']; ?></div>
                        <div class="fw-semibold"><?= htmlspecialchars(trCategory($product['category_name'], $lang)); ?></div>
                    </div>

                    <div class="mb-4">
                        <div class="text-muted small mb-1"><?= $t['publish_date']; ?></div>
                        <div class="fw-semibold"><?= date('d.m.Y', strtotime($product['created_at'])); ?></div>
                    </div>

                    <div class="d-grid gap-2">
                        <a href="index.php?lang=<?= urlencode($lang); ?>" class="btn-soft btn-outline-modern w-100">
                            <i class="fa-solid fa-arrow-left"></i>
                            <?= $t['back_to_products']; ?>
                        </a>
                        <a href="add_to_cart.php?id=<?= $product['id']; ?>" class="btn-soft btn-dark-modern w-100">
                            <i class="fa-solid fa-bag-shopping"></i>
                            <?= $t['add_to_quote']; ?>
                        </a>
                    </div>
                </div>

                <?php if ($relatedProducts): ?>
                    <div class="product-detail-box p-4">
                        <div class="section-title"><?= $t['related_products']; ?></div>

                        <div class="d-flex flex-column gap-3">
                            <?php foreach ($relatedProducts as $item): ?>
                                <a href="product.php?slug=<?= urlencode($item['slug']); ?>&lang=<?= urlencode($lang); ?>" class="d-flex align-items-center gap-3 p-2 rounded-4 border border-light-subtle">
                                    <div style="width:72px;height:72px;border-radius:14px;overflow:hidden;background:#eef2f7;flex-shrink:0;">
                                        <?php if (!empty($item['featured_image'])): ?>
                                            <img src="<?= htmlspecialchars($item['featured_image']); ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
                                        <?php else: ?>
                                            <div class="w-100 h-100 d-flex align-items-center justify-content-center">
                                                <i class="fa-solid fa-image text-secondary"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <div class="fw-semibold text-dark"><?= htmlspecialchars($item['title']); ?></div>
                                        <div class="small text-muted"><?= $t['view_detail']; ?></div>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>