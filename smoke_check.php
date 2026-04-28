<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

try {
    $pdo = db();
    echo "DB_OK\n";
} catch (Throwable $e) {
    echo "DB_FAIL: " . $e->getMessage() . "\n";
    exit(1);
}

$tables = ['users', 'products', 'customers', 'suppliers', 'sales', 'sales_items', 'purchases', 'purchase_items', 'payments', 'expenses'];
foreach ($tables as $t) {
    $stmt = $pdo->query('SHOW TABLES LIKE ' . $pdo->quote($t));
    echo $t . ':' . ($stmt->fetch() ? 'OK' : 'MISSING') . "\n";
}
