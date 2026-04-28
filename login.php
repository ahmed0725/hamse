<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    ensure_settings_seeded(db());
    $stmt = db()->prepare('SELECT id, username, full_name, role, password_hash FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role'] = $user['role'] ?? 'staff';
        header('Location: index.php');
        exit;
    }
    flash('error', 'Invalid username or password.');
    header('Location: login.php');
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - CityFurniture</title>
    <link href="assets/tailwind.css" rel="stylesheet">
</head>
<body class="cf-page">
<div class="cf-container py-10">
    <div class="mx-auto max-w-md">
        <div class="cf-card">
            <div class="cf-card-body p-6">
                <h4 class="mb-4 text-center text-xl font-semibold">CityFurniture Login</h4>
                    <?php if ($error = flash('error')): ?>
                        <div class="cf-alert-error"><?= e($error) ?></div>
                    <?php endif; ?>
                    <form method="post">
                        <div class="mb-3">
                            <label class="cf-label">Username</label>
                            <input type="text" name="username" class="cf-input" required>
                        </div>
                        <div class="mb-3">
                            <label class="cf-label">Password</label>
                            <input type="password" name="password" class="cf-input" required>
                        </div>
                        <button class="cf-btn-primary w-full">Login</button>
                    </form>
                    <small class="mt-3 block text-center text-xs text-slate-500">Default user: admin / admin123</small>
            </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
