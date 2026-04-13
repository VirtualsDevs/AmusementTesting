<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

if (isLoggedIn()) {
    if (isAdmin()) {
        redirect(SITE_URL . '/admin/index.php');
    } elseif (isManufacturer()) {
        redirect(SITE_URL . '/manufacturer/index.php');
    }
}

if (isPost()) {
    $email = clean($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        setMessage('error', 'Lütfen tüm alanları doldurun.');
        redirect(SITE_URL . '/login.php');
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND status = 'active' LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user'] = [
                'id' => $user['id'],
                'role' => $user['role'],
                'name' => $user['name'],
                'email' => $user['email'],
                'company_name' => $user['company_name']
            ];

            if ($user['role'] === 'admin') {
                redirect(SITE_URL . '/admin/index.php');
            } else {
                redirect(SITE_URL . '/manufacturer/index.php');
            }
        } else {
            setMessage('error', 'E-posta veya şifre hatalı.');
            redirect(SITE_URL . '/login.php');
        }
    }
}

$message = getMessage();
require_once 'includes/header.php';
?>

<div class="auth-page">
    <div class="row justify-content-center w-100">
        <div class="col-12 col-sm-10 col-md-7 col-lg-5 col-xl-4">
            <div class="card auth-card">
                <div class="card-body">
                    <div class="auth-logo">
                        <i class="fa-solid fa-lock"></i>
                    </div>

                    <h2 class="auth-title">Giriş Yap</h2>
                    <p class="auth-subtitle">Amusement World hesabınıza güvenli şekilde giriş yapın</p>

                    <?php if (!empty($message)): ?>
                        <div class="alert alert-<?= $message['type'] === 'error' ? 'danger' : 'success'; ?>">
                            <?= htmlspecialchars($message['text']); ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label">E-posta</label>
                            <input type="email" name="email" class="form-control" placeholder="ornek@mail.com" required>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Şifre</label>
                            <input type="password" name="password" class="form-control" placeholder="Şifrenizi girin" required>
                        </div>

                        <button type="submit" class="btn-soft btn-dark-modern w-100 justify-content-center py-3">
                            <i class="fa-solid fa-right-to-bracket"></i>
                            <span>Giriş Yap</span>
                        </button>
                    </form>

                    <div class="text-center mt-4">
                        <span class="text-muted">Satıcı hesabın yok mu?</span>
                        <a href="register.php" class="text-decoration-none fw-semibold"> Satıcı Ol</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>