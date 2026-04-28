<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: purchases.php'); exit; }
$date = normalize_datetime_input((string) ($_POST['purchase_date'] ?? date('Y-m-d H:i:s')));
$purchaseId = (int) ($_POST['purchase_id'] ?? 0);
$supplierId = (int) ($_POST['supplier_id'] ?? 0);
$isPaid = (int) ($_POST['is_paid'] ?? 1) === 1;
$productIds = $_POST['product_id'] ?? [];
$costs = $_POST['unit_cost'] ?? [];
$qtys = $_POST['qty'] ?? [];
$notes = trim((string) ($_POST['notes'] ?? ''));
$newSupplierName = trim((string) ($_POST['new_supplier_name'] ?? ''));
$newSupplierPhone = trim((string) ($_POST['new_supplier_phone'] ?? ''));
$newSupplierAddress = trim((string) ($_POST['new_supplier_address'] ?? ''));
$newProductName = trim((string) ($_POST['new_product_name'] ?? ''));
$newProductCategory = trim((string) ($_POST['new_product_category'] ?? ''));
$newProductUnit = trim((string) ($_POST['new_product_unit'] ?? 'pcs'));
$newProductCost = (float) ($_POST['new_product_cost_price'] ?? 0);
$newProductSell = (float) ($_POST['new_product_selling_price'] ?? 0);
$newProductStock = (int) ($_POST['new_product_stock_qty'] ?? 0);
$newProductDesc = trim((string) ($_POST['new_product_description'] ?? ''));

$conn = db();
$transactionStarted = false;
try {
    $transactionStarted = $conn->beginTransaction();

    if ($newSupplierName !== '') {
        $insSupplier = $conn->prepare('INSERT INTO suppliers (name, phone, address) VALUES (?,?,?)');
        $insSupplier->execute([$newSupplierName, $newSupplierPhone !== '' ? $newSupplierPhone : null, $newSupplierAddress !== '' ? $newSupplierAddress : null]);
        $supplierId = (int) $conn->lastInsertId();
    }

    if ($newProductName !== '') {
        if ($newProductCategory === '' || $newProductCost < 0 || $newProductSell < 0 || $newProductStock < 0) {
            throw new RuntimeException('New product details are incomplete.');
        }
        $insProduct = $conn->prepare('INSERT INTO products (name, category, unit, cost_price, selling_price, description, stock_qty) VALUES (?,?,?,?,?,?,?)');
        $insProduct->execute([
            $newProductName,
            $newProductCategory,
            $newProductUnit !== '' ? $newProductUnit : 'pcs',
            $newProductCost,
            $newProductSell,
            $newProductDesc !== '' ? $newProductDesc : null,
            0,
        ]);
        $newProductId = (int) $conn->lastInsertId();
        if ($newProductStock > 0) {
            $productIds[] = $newProductId;
            $qtys[] = $newProductStock;
            $costs[] = $newProductCost;
        }
    }

    if ((!is_array($productIds) || count($productIds) === 0) && $newProductName === '') {
        throw new RuntimeException('Purchase items required.');
    }

    $items = []; $total = 0.0;
    for ($i=0; $i<count($productIds); $i++) {
        $pid = (int) ($productIds[$i] ?? 0); $qty = (int) ($qtys[$i] ?? 0); $cost = (float) ($costs[$i] ?? 0);
        if ($pid <= 0 || $qty <= 0 || $cost < 0) { throw new RuntimeException('Invalid row.'); }
        $line = $qty * $cost; $total += $line; $items[] = [$pid,$qty,$cost,$line];
    }
    $paid = $isPaid ? $total : 0.0; $due = $total - $paid;
    if ($purchaseId > 0) {
        $oldPurchaseStmt = $conn->prepare('SELECT id FROM purchases WHERE id=? FOR UPDATE');
        $oldPurchaseStmt->execute([$purchaseId]);
        if (!$oldPurchaseStmt->fetch()) {
            throw new RuntimeException('Purchase not found for update.');
        }

        $oldItemsStmt = $conn->prepare('SELECT product_id, qty FROM purchase_items WHERE purchase_id=? FOR UPDATE');
        $oldItemsStmt->execute([$purchaseId]);
        $oldItems = $oldItemsStmt->fetchAll();
        $stockCheck = $conn->prepare('SELECT stock_qty, name FROM products WHERE id=? FOR UPDATE');
        $reverse = $conn->prepare('UPDATE products SET stock_qty = stock_qty - ? WHERE id=?');
        foreach ($oldItems as $old) {
            $stockCheck->execute([(int) $old['product_id']]);
            $p = $stockCheck->fetch();
            if (!$p) {
                throw new RuntimeException('Product missing while updating purchase.');
            }
            if ((int) $p['stock_qty'] < (int) $old['qty']) {
                throw new RuntimeException('Cannot edit purchase. Current stock for ' . $p['name'] . ' is lower than original purchase quantity.');
            }
            $reverse->execute([(int) $old['qty'], (int) $old['product_id']]);
        }
        $conn->prepare('DELETE FROM purchase_items WHERE purchase_id=?')->execute([$purchaseId]);
        $conn->prepare('DELETE FROM payments WHERE purchase_id=?')->execute([$purchaseId]);

        $conn->prepare('UPDATE purchases SET purchase_date=?, supplier_id=?, total_amount=?, paid_amount=?, due_amount=?, notes=? WHERE id=?')
            ->execute([$date, $supplierId > 0 ? $supplierId : null, $total, $paid, $due, $notes !== '' ? $notes : null, $purchaseId]);
    } else {
        $conn->prepare('INSERT INTO purchases (purchase_date, supplier_id, total_amount, paid_amount, due_amount, notes) VALUES (?,?,?,?,?,?)')
            ->execute([$date, $supplierId > 0 ? $supplierId : null, $total, $paid, $due, $notes !== '' ? $notes : null]);
        $purchaseId = (int) $conn->lastInsertId();
    }
    $ins = $conn->prepare('INSERT INTO purchase_items (purchase_id, product_id, qty, unit_cost, line_total) VALUES (?,?,?,?,?)');
    $upd = $conn->prepare('UPDATE products SET stock_qty = stock_qty + ?, cost_price=? WHERE id=?');
    foreach ($items as $it) {
        $ins->execute([$purchaseId,$it[0],$it[1],$it[2],$it[3]]);
        $upd->execute([$it[1],$it[2],$it[0]]);
    }
    if ($isPaid && $total > 0) {
        $conn->prepare("INSERT INTO payments (payment_date,payment_type,supplier_id,purchase_id,amount,notes) VALUES (?,?,?,?,?,?)")
            ->execute([date('Y-m-d H:i:s'),'supplier_payment',$supplierId > 0 ? $supplierId : null,$purchaseId,$total,'Auto paid purchase']);
    }
    if ($transactionStarted && $conn->inTransaction()) {
        $conn->commit();
    }
    flash('ok', (int) ($_POST['purchase_id'] ?? 0) > 0 ? 'Purchase updated.' : 'Purchase saved.');
} catch (Throwable $e) {
    if ($transactionStarted && $conn->inTransaction()) { $conn->rollBack(); }
    flash('error', 'Failed: ' . $e->getMessage());
}
header('Location: purchases.php'); exit;
