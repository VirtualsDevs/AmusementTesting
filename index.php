<?php
require_once 'config/db.php';
require_once 'includes/functions.php';
require_once 'includes/lang.php';

/*
|--------------------------------------------------------------------------
| Ürün ve kategori verileri
|--------------------------------------------------------------------------
*/
$selectedCategory = isset($_GET['category']) ? trim($_GET['category']) : '';

$categoriesStmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
$categories = $categoriesStmt->fetchAll();

$sql = "
    SELECT 
        p.*,
        c.name AS category_name,
        c.slug AS category_slug,
        u.name AS manufacturer_name,
        u.company_name
    FROM products p
    INNER JOIN categories c ON c.id = p.category_id
    INNER JOIN users u ON u.id = p.user_id
    WHERE p.status = 'approved'
";

$params = [];

if (!empty($selectedCategory)) {
    $sql .= " AND c.slug = ?";
    $params[] = $selectedCategory;
}

$sql .= " ORDER BY p.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($lang); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= SITE_NAME; ?></title>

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
            max-width:105px;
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

        .sidebar-box,
        .content-box,
        .product-detail-box{
            background:#fff;
            border-radius:20px;
            box-shadow:0 12px 32px rgba(15,23,42,.06);
            border:none;
        }

        .sidebar-box{
            padding:18px;
            position:sticky;
            top:60px;
        }

        .sidebar-title{
            font-weight:800;
            font-size:1rem;
            margin-bottom:16px;
        }

        .group-link{
            display:flex;
            align-items:center;
            gap:10px;
            padding:12px 14px;
            border-radius:14px;
            color:#334155;
            font-weight:700;
            margin-bottom:8px;
            transition:.2s ease;
        }

        .group-link:hover,
        .group-link.active{
            background:#111;
            color:#fff;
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

        .product-card{
            background:#fff;
            border-radius:22px;
            overflow:hidden;
            box-shadow:0 14px 34px rgba(15,23,42,.07);
            transition:.25s ease;
            height:100%;
        }

        .product-card:hover{
            transform:translateY(-6px);
            box-shadow:0 20px 44px rgba(15,23,42,.11);
        }

        .product-image-wrap{
            width:100%;
            height:240px;
            background:#eef2f7;
            overflow:hidden;
        }

        .product-image{
            width:100%;
            height:100%;
            object-fit:cover;
            display:block;
        }

        .product-body{
            padding:18px;
        }

        .product-badge{
            display:inline-block;
            padding:7px 12px;
            border-radius:999px;
            background:#f1f5f9;
            color:#334155;
            font-size:.78rem;
            font-weight:700;
            margin-bottom:12px;
        }

        .product-title{
            font-size:1.08rem;
            font-weight:800;
            color:#111827;
            margin-bottom:10px;
            min-height:52px;
        }

        .product-desc{
            color:#6b7280;
            font-size:.92rem;
            min-height:44px;
            margin-bottom:16px;
        }

        .product-actions{
            display:flex;
            gap:10px;
            flex-wrap:wrap;
        }

        .btn-card{
            flex:1;
            min-width:140px;
        }

        .empty-box{
            background:#fff;
            border-radius:20px;
            padding:42px 24px;
            text-align:center;
            box-shadow:0 12px 32px rgba(15,23,42,.06);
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

        @media(max-width:991px){
            .sidebar-box{
                position:static;
                top:auto;
            }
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

            .product-image-wrap{
                height:220px;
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
            <a href="<?= SITE_URL; ?>" class="brand-wrap text-decoration-none">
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
                                href="index.php?lang=<?= urlencode($code); ?><?= !empty($selectedCategory) ? '&category=' . urlencode($selectedCategory) : ''; ?>"
                                class="lang-option"
                            >
                                <span class="lang-flag"><?= $option['flag']; ?></span>
                                <span><?= htmlspecialchars($option['label']); ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <a href="<?= SITE_URL; ?>/cart.php" class="btn-soft btn-outline-modern position-relative">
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
            <div class="col-lg-3">
                <div class="sidebar-box">
                    <div class="sidebar-title"><?= $t['groups']; ?></div>

                    <a href="index.php?lang=<?= urlencode($lang); ?>" class="group-link <?= empty($selectedCategory) ? 'active' : ''; ?>">
                        <i class="fa-solid fa-layer-group"></i>
                        <?= $t['all_groups']; ?>
                    </a>

                    <?php foreach ($categories as $category): ?>
                        <a href="index.php?category=<?= urlencode($category['slug']); ?>&lang=<?= urlencode($lang); ?>" class="group-link <?= $selectedCategory === $category['slug'] ? 'active' : ''; ?>">
                            <i class="fa-solid fa-folder-tree"></i>
                            <?= htmlspecialchars(trCategory($category['name'], $lang)); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="col-lg-9">
                <div class="content-box p-4 mb-4">
                    <h1 class="page-title"><?= $t['page_title']; ?></h1>
                    <p class="page-subtitle">
                        <?= $t['page_subtitle']; ?>
                    </p>
                </div>

                <div class="row g-4">
                    <?php if ($products): ?>
                        <?php foreach ($products as $product): ?>
                            <div class="col-md-6 col-xl-4">
                                <div class="product-card">
                                    <div class="product-image-wrap">
                                        <?php if (!empty($product['featured_image'])): ?>
                                            <img src="<?= htmlspecialchars($product['featured_image']); ?>" class="product-image" alt="<?= htmlspecialchars($product['title']); ?>">
                                        <?php else: ?>
                                            <div class="w-100 h-100 d-flex align-items-center justify-content-center">
                                                <i class="fa-solid fa-image fa-2x text-secondary"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="product-body">
                                        <span class="product-badge"><?= htmlspecialchars(trCategory($product['category_name'], $lang)); ?></span>

                                        <div class="product-title">
                                            <?= htmlspecialchars($product['title']); ?>
                                        </div>

                                        <div class="product-desc">
                                            <?= htmlspecialchars($product['short_description'] ?: $t['placeholder_desc']); ?>
                                        </div>

                                        <div class="product-actions">
                                            <a href="product.php?slug=<?= urlencode($product['slug']); ?>" class="btn-soft btn-outline-modern btn-card">
                                                <i class="fa-solid fa-eye"></i>
                                                <?= $t['view']; ?>
                                            </a>
                                            <a href="product.php?slug=<?= urlencode($product['slug']); ?>" class="btn-soft btn-dark-modern btn-card">
                                                <i class="fa-solid fa-bag-shopping"></i>
                                                <?= $t['detail']; ?>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12">
                            <div class="empty-box">
                                <i class="fa-solid fa-box-open fa-2x mb-3 text-secondary"></i>
                                <h4 class="fw-bold"><?= $t['empty_title']; ?></h4>
                                <p class="text-muted mb-0"><?= $t['empty_text']; ?></p>
                            </div>
                        </div>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>