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
    $name = clean($_POST['name'] ?? '');
    $company_name = clean($_POST['company_name'] ?? '');
    $email = clean($_POST['email'] ?? '');
    $phone = clean($_POST['phone'] ?? '');
    $invite_code = strtoupper(clean($_POST['invite_code'] ?? ''));
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';

    if (!$name || !$email || !$password || !$password_confirm || !$invite_code) {
        setMessage('error', 'Lütfen zorunlu alanları doldurun.');
        redirect(SITE_URL . '/register.php');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        setMessage('error', 'Geçerli bir e-posta adresi girin.');
        redirect(SITE_URL . '/register.php');
    } elseif ($password !== $password_confirm) {
        setMessage('error', 'Şifreler eşleşmiyor.');
        redirect(SITE_URL . '/register.php');
    } elseif (strlen($password) < 6) {
        setMessage('error', 'Şifre en az 6 karakter olmalıdır.');
        redirect(SITE_URL . '/register.php');
    } else {
        $checkUser = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $checkUser->execute([$email]);

        if ($checkUser->fetch()) {
            setMessage('error', 'Bu e-posta adresi zaten kayıtlı.');
            redirect(SITE_URL . '/register.php');
        }

        $checkCode = $pdo->prepare("
            SELECT *
            FROM invite_codes
            WHERE code = ? AND is_used = 0 AND is_active = 1
            LIMIT 1
        ");
        $checkCode->execute([$invite_code]);
        $codeRow = $checkCode->fetch();

        if (!$codeRow) {
            setMessage('error', 'Satıcı kod geçersiz veya daha önce kullanılmış.');
            redirect(SITE_URL . '/register.php');
        }

        try {
            $pdo->beginTransaction();

            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("
                INSERT INTO users (role, name, company_name, email, phone, password, status)
                VALUES ('manufacturer', ?, ?, ?, ?, ?, 'active')
            ");

            $stmt->execute([
                $name,
                $company_name,
                $email,
                $phone,
                $hashedPassword
            ]);

            $newUserId = $pdo->lastInsertId();

            $useCodeStmt = $pdo->prepare("
                UPDATE invite_codes
                SET is_used = 1, used_by = ?, used_at = NOW()
                WHERE id = ?
            ");
            $useCodeStmt->execute([$newUserId, $codeRow['id']]);

            $pdo->commit();

            setMessage('success', 'Satıcı hesabınız oluşturuldu. Şimdi giriş yapabilirsiniz.');
            redirect(SITE_URL . '/login.php');
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            setMessage('error', 'Kayıt sırasında bir hata oluştu.');
            redirect(SITE_URL . '/register.php');
        }
    }
}

$message = getMessage();
require_once 'includes/header.php';
?>

<div class="auth-page">
    <div class="row justify-content-center w-100">
        <div class="col-12 col-sm-11 col-md-8 col-lg-6 col-xl-5">
            <div class="card auth-card">
                <div class="card-body">
                    <div class="auth-logo">
                        <i class="fa-solid fa-store"></i>
                    </div>

                    <h2 class="auth-title">Satıcı Ol</h2>
                    <p class="auth-subtitle">Satıcı kod ile satıcı hesabı oluşturun</p>

                    <?php if (!empty($message)): ?>
                        <div class="alert alert-<?= $message['type'] === 'error' ? 'danger' : 'success'; ?>">
                            <?= htmlspecialchars($message['text']); ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label">Ad Soyad</label>
                            <input type="text" name="name" class="form-control" placeholder="Ad Soyad" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Firma Adı</label>
                            <input type="text" name="company_name" class="form-control" placeholder="Firma adı">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">E-posta</label>
                            <input type="email" name="email" class="form-control" placeholder="ornek@mail.com" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Telefon</label>
                            <input type="text" name="phone" class="form-control" placeholder="Telefon numarası">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Satıcı Kod *</label>
                            <input type="text" name="invite_code" class="form-control" placeholder="Admin tarafından verilen kod" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Şifre</label>
                            <input type="password" name="password" class="form-control" placeholder="En az 6 karakter" required>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Şifre Tekrar</label>
                            <input type="password" name="password_confirm" class="form-control" placeholder="Şifreyi tekrar girin" required>
                        </div>

                        <button type="submit" class="btn-soft btn-dark-modern w-100 justify-content-center py-3">
                            <i class="fa-solid fa-user-check"></i>
                            <span>Satıcı Hesabı Oluştur</span>
                        </button>
                    </form>

                    <div class="text-center mt-4">
                        <span class="auth-footer-text">Zaten hesabın var mı?</span>
                        <a href="login.php" class="auth-link"> Giriş Yap</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>