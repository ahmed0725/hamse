<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed']);
    exit;
}

$name = trim((string) ($_POST['name'] ?? ''));
$category = trim((string) ($_POST['category'] ?? ''));
$unit = trim((string) ($_POST['unit'] ?? 'pcs'));
$cost = (float) ($_POST['cost_price'] ?? 0);
$selling = (float) ($_POST['selling_price'] ?? 0);
$description = trim((string) ($_POST['description'] ?? ''));

if ($name === '' || $category === '' || $unit === '' || $cost < 0 || $selling < 0) {
    echo json_encode(['ok' => false, 'message' => 'Invalid product data']);
    exit;
}

$stmt = db()->prepare('INSERT INTO products (name, category, unit, cost_price, selling_price, description, stock_qty) VALUES (?,?,?,?,?,?,0)');
$stmt->execute([$name, $category, $unit, $cost, $selling, $description !== '' ? $description : null]);
$id = (int) db()->lastInsertId();
echo json_encode([
    'ok' => true,
    'product' => ['id' => $id, 'name' => $name, 'unit' => $unit, 'cost_price' => $cost, 'selling_price' => $selling, 'stock_qty' => 0],
]);
