<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
require_admin();

if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    if ($id === (int) $_SESSION['user_id']) {
        flash('error', 'You cannot delete your own account.');
    } else {
        db()->prepare('DELETE FROM users WHERE id=?')->execute([$id]);
        flash('ok', 'User deleted.');
    }
    header('Location: users.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: users.php');
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
$fullName = trim((string) ($_POST['full_name'] ?? ''));
$username = trim((string) ($_POST['username'] ?? ''));
$role = (string) ($_POST['role'] ?? 'staff');
$password = (string) ($_POST['password'] ?? '');

if ($fullName === '' || $username === '' || !in_array($role, ['admin', 'staff'], true)) {
    flash('error', 'Invalid user data.');
    header('Location: users.php');
    exit;
}

if ($id > 0) {
    if ($password !== '') {
        db()->prepare('UPDATE users SET full_name=?, username=?, role=?, password_hash=? WHERE id=?')
            ->execute([$fullName, $username, $role, password_hash($password, PASSWORD_DEFAULT), $id]);
    } else {
        db()->prepare('UPDATE users SET full_name=?, username=?, role=? WHERE id=?')
            ->execute([$fullName, $username, $role, $id]);
    }
    flash('ok', 'User updated.');
} else {
    if (strlen($password) < 6) {
        flash('error', 'Password must be at least 6 characters.');
        header('Location: users.php');
        exit;
    }
    db()->prepare('INSERT INTO users (username, password_hash, full_name, role) VALUES (?,?,?,?)')
        ->execute([$username, password_hash($password, PASSWORD_DEFAULT), $fullName, $role]);
    flash('ok', 'User created.');
}

header('Location: users.php');
exit;
