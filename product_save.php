<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: products.php');
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
$name = trim((string) ($_POST['name'] ?? ''));
$category = trim((string) ($_POST['category'] ?? ''));
$unit = trim((string) ($_POST['unit'] ?? 'pcs'));
$cost = (float) ($_POST['cost_price'] ?? 0);
$selling = (float) ($_POST['selling_price'] ?? 0);
$stock = (int) ($_POST['stock_qty'] ?? 0);
$description = trim((string) ($_POST['description'] ?? ''));

if ($name === '' || $category === '' || $unit === '' || $cost < 0 || $selling < 0 || $stock < 0) {
    flash('error', 'Please fill all product fields correctly.');
    header('Location: products.php');
    exit;
}

if ($id > 0) {
    $stmt = db()->prepare('UPDATE products SET name=?, category=?, unit=?, cost_price=?, selling_price=?, stock_qty=?, description=? WHERE id=?');
    $stmt->execute([$name, $category, $unit, $cost, $selling, $stock, $description !== '' ? $description : null, $id]);
    flash('ok', 'Product updated.');
} else {
    $stmt = db()->prepare('INSERT INTO products (name, category, unit, cost_price, selling_price, stock_qty, description) VALUES (?,?,?,?,?,?,?)');
    $stmt->execute([$name, $category, $unit, $cost, $selling, $stock, $description !== '' ? $description : null]);
    flash('ok', 'Product added.');
}

header('Location: products.php');
exit;
