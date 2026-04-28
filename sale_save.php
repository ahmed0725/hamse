<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: sales.php');
    exit;
}

$invoiceNo = trim((string) ($_POST['invoice_no'] ?? ''));
$saleId = (int) ($_POST['sale_id'] ?? 0);
$saleDate = (string) ($_POST['sale_date'] ?? '');
$paymentType = (string) ($_POST['payment_type'] ?? 'cash');
$customerId = (int) ($_POST['customer_id'] ?? 0);
$notes = trim((string) ($_POST['notes'] ?? ''));
$productIds = $_POST['product_id'] ?? [];
$unitPrices = $_POST['unit_price'] ?? [];
$qtys = $_POST['qty'] ?? [];
$discountAmount = (float) ($_POST['discount_amount'] ?? 0);
$taxAmount = (float) ($_POST['tax_amount'] ?? 0);

if ($invoiceNo === '' || $saleDate === '' || !in_array($paymentType, ['cash', 'credit'], true)) {
    flash('error', 'Invalid sale data.');
    header('Location: sales.php');
    exit;
}
if ($paymentType === 'credit' && $customerId <= 0) {
    flash('error', 'Customer is required for credit sales.');
    header('Location: sales.php');
    exit;
}
if (!is_array($productIds) || count($productIds) === 0) {
    flash('error', 'At least one product is required.');
    header('Location: sales.php');
    exit;
}
if ($discountAmount < 0 || $taxAmount < 0) {
    flash('error', 'Discount and tax must be non-negative.');
    header('Location: sales.php');
    exit;
}
$saleDate = normalize_datetime_input($saleDate);

$conn = db();
$transactionStarted = false;
try {
    $transactionStarted = $conn->beginTransaction();
    $oldQtyMap = [];
    if ($saleId > 0) {
        $oldQtyStmt = $conn->prepare('SELECT product_id, qty FROM sales_items WHERE sale_id=?');
        $oldQtyStmt->execute([$saleId]);
        foreach ($oldQtyStmt->fetchAll() as $oldRow) {
            $pid = (int) $oldRow['product_id'];
            $oldQtyMap[$pid] = ($oldQtyMap[$pid] ?? 0) + (int) $oldRow['qty'];
        }
    }

    $total = 0.0;
    $items = [];
    for ($i = 0; $i < count($productIds); $i++) {
        $pid = (int) ($productIds[$i] ?? 0);
        $qty = (int) ($qtys[$i] ?? 0);
        $price = (float) ($unitPrices[$i] ?? 0);
        if ($pid <= 0 || $qty <= 0 || $price <= 0) {
            throw new RuntimeException('Invalid product row.');
        }

        $check = $conn->prepare('SELECT name, stock_qty FROM products WHERE id=? FOR UPDATE');
        $check->execute([$pid]);
        $product = $check->fetch();
        if (!$product) {
            throw new RuntimeException('Product not found.');
        }
        $available = (int) $product['stock_qty'] + (int) ($oldQtyMap[$pid] ?? 0);
        if ($qty > $available) {
            throw new RuntimeException('Stock not enough for ' . $product['name']);
        }
        $lineTotal = $qty * $price;
        $total += $lineTotal;
        $items[] = ['pid' => $pid, 'qty' => $qty, 'price' => $price, 'line' => $lineTotal];
    }

    $subtotal = $total;
    $grandTotal = max(0, $subtotal - $discountAmount + $taxAmount);
    $paid = $paymentType === 'cash' ? $grandTotal : 0.0;
    $due = $grandTotal - $paid;

    $exists = $conn->prepare('SELECT id FROM sales WHERE invoice_no = ? LIMIT 1');
    $exists->execute([$invoiceNo]);
    $existingInvoice = $exists->fetch();
    if ($existingInvoice && (int) $existingInvoice['id'] !== $saleId) {
        throw new RuntimeException('Invoice number already exists.');
    }

    if ($saleId > 0) {
        $oldSaleStmt = $conn->prepare('SELECT id FROM sales WHERE id=? FOR UPDATE');
        $oldSaleStmt->execute([$saleId]);
        if (!$oldSaleStmt->fetch()) {
            throw new RuntimeException('Sale not found for update.');
        }

        $oldItemsStmt = $conn->prepare('SELECT product_id, qty FROM sales_items WHERE sale_id=? FOR UPDATE');
        $oldItemsStmt->execute([$saleId]);
        $oldItems = $oldItemsStmt->fetchAll();

        $restoreStock = $conn->prepare('UPDATE products SET stock_qty = stock_qty + ? WHERE id = ?');
        foreach ($oldItems as $oldItem) {
            $restoreStock->execute([(int) $oldItem['qty'], (int) $oldItem['product_id']]);
        }

        $conn->prepare('DELETE FROM sales_items WHERE sale_id=?')->execute([$saleId]);
        $conn->prepare('DELETE FROM payments WHERE sale_id=?')->execute([$saleId]);
        $conn->prepare("DELETE FROM journal_entries WHERE ref_type='sale' AND ref_id=?")->execute([$saleId]);

        $updSale = $conn->prepare('UPDATE sales SET invoice_no=?, sale_date=?, customer_id=?, payment_type=?, subtotal_amount=?, discount_amount=?, tax_amount=?, total_amount=?, paid_amount=?, due_amount=?, notes=? WHERE id=?');
        $updSale->execute([
            $invoiceNo,
            $saleDate,
            $customerId > 0 ? $customerId : null,
            $paymentType,
            $subtotal,
            $discountAmount,
            $taxAmount,
            $grandTotal,
            $paid,
            $due,
            $notes !== '' ? $notes : null,
            $saleId,
        ]);
    } else {
        $insSale = $conn->prepare('INSERT INTO sales (invoice_no, sale_date, customer_id, payment_type, subtotal_amount, discount_amount, tax_amount, total_amount, paid_amount, due_amount, notes, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
        $insSale->execute([
            $invoiceNo,
            $saleDate,
            $customerId > 0 ? $customerId : null,
            $paymentType,
            $subtotal,
            $discountAmount,
            $taxAmount,
            $grandTotal,
            $paid,
            $due,
            $notes !== '' ? $notes : null,
            (int) $_SESSION['user_id'],
        ]);
        $saleId = (int) $conn->lastInsertId();
    }

    $insItem = $conn->prepare('INSERT INTO sales_items (sale_id, product_id, qty, unit_price, line_total) VALUES (?,?,?,?,?)');
    $updStock = $conn->prepare('UPDATE products SET stock_qty = stock_qty - ? WHERE id = ?');

    foreach ($items as $it) {
        $insItem->execute([$saleId, $it['pid'], $it['qty'], $it['price'], $it['line']]);
        $updStock->execute([$it['qty'], $it['pid']]);
    }

    if ($saleId <= 0) {
        throw new RuntimeException('Failed to save sale.');
    }

    if ($paymentType === 'credit' && (int) ($_POST['sale_id'] ?? 0) <= 0) {
        $nextNo = (int) app_setting('invoice_next_number', '1');
        set_app_setting('invoice_next_number', (string) max(1, $nextNo + 1));
    }

    if ($paymentType === 'cash' && $grandTotal > 0) {
        $insPay = $conn->prepare('INSERT INTO payments (payment_date, payment_type, customer_id, sale_id, amount, notes) VALUES (?,?,?,?,?,?)');
        $insPay->execute([date('Y-m-d H:i:s'), 'customer_receipt', null, $saleId, $grandTotal, 'Auto cash sale receipt']);
        if ((int) ($_POST['sale_id'] ?? 0) <= 0) {
            $nextNo = (int) app_setting('invoice_next_number', '1');
            set_app_setting('invoice_next_number', (string) max(1, $nextNo + 1));
        }
    }

    // Simple accounting entries: DR Cash/AR, CR Revenue.
    $accountDebit = $paymentType === 'cash' ? 'Cash' : 'Accounts Receivable';
    $insJ = $conn->prepare('INSERT INTO journal_entries (entry_date, ref_type, ref_id, account_name, debit, credit, notes) VALUES (?,?,?,?,?,?,?)');
    $insJ->execute([$saleDate, 'sale', $saleId, $accountDebit, $grandTotal, 0, 'Sale invoice ' . $invoiceNo]);
    $insJ->execute([$saleDate, 'sale', $saleId, 'Revenue', 0, $grandTotal, 'Sale invoice ' . $invoiceNo]);

    if ($transactionStarted && $conn->inTransaction()) {
        $conn->commit();
    }
    flash('ok', $saleId > 0 && (int) ($_POST['sale_id'] ?? 0) > 0 ? 'Sale updated successfully.' : 'Sale saved successfully.');
    header('Location: invoice.php?id=' . $saleId);
    exit;
} catch (Throwable $e) {
    if ($transactionStarted && $conn->inTransaction()) {
        $conn->rollBack();
    }
    flash('error', 'Sale failed: ' . $e->getMessage());
}

header('Location: sales.php');
exit;
