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
$phone = trim((string) ($_POST['phone'] ?? ''));
$address = trim((string) ($_POST['address'] ?? ''));
if ($name === '') {
    echo json_encode(['ok' => false, 'message' => 'Supplier name is required']);
    exit;
}

$stmt = db()->prepare('INSERT INTO suppliers (name, phone, address) VALUES (?,?,?)');
$stmt->execute([$name, $phone !== '' ? $phone : null, $address !== '' ? $address : null]);
$id = (int) db()->lastInsertId();
echo json_encode(['ok' => true, 'supplier' => ['id' => $id, 'name' => $name]]);
