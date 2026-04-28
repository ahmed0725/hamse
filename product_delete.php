<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$id = (int) ($_GET['id'] ?? 0);
if ($id > 0) {
    try {
        $stmt = db()->prepare('DELETE FROM products WHERE id=?');
        $stmt->execute([$id]);
        flash('ok', 'Product deleted.');
    } catch (Throwable $e) {
        flash('error', 'Cannot delete product already used in sales/purchases.');
    }
}

header('Location: products.php');
exit;
