<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: profile.php');
    exit;
}

$fullName = trim((string) ($_POST['full_name'] ?? ''));
$username = trim((string) ($_POST['username'] ?? ''));
$current = (string) ($_POST['current_password'] ?? '');
$new = (string) ($_POST['new_password'] ?? '');
$userId = (int) $_SESSION['user_id'];

if ($fullName === '' || $username === '') {
    flash('error', 'Name and username are required.');
    header('Location: profile.php');
    exit;
}

$stmt = db()->prepare('SELECT password_hash FROM users WHERE id=?');
$stmt->execute([$userId]);
$row = $stmt->fetch();
if (!$row) {
    flash('error', 'User not found.');
    header('Location: profile.php');
    exit;
}

if ($new !== '') {
    if (strlen($new) < 6) {
        flash('error', 'New password must be at least 6 characters.');
        header('Location: profile.php');
        exit;
    }
    if (!password_verify($current, (string) $row['password_hash'])) {
        flash('error', 'Current password is incorrect.');
        header('Location: profile.php');
        exit;
    }
    db()->prepare('UPDATE users SET full_name=?, username=?, password_hash=? WHERE id=?')
        ->execute([$fullName, $username, password_hash($new, PASSWORD_DEFAULT), $userId]);
} else {
    db()->prepare('UPDATE users SET full_name=?, username=? WHERE id=?')
        ->execute([$fullName, $username, $userId]);
}

$_SESSION['full_name'] = $fullName;
flash('ok', 'Profile updated.');
header('Location: profile.php');
exit;
