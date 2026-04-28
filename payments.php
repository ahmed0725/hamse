<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = (string) ($_POST['type'] ?? '');
    $amount = (float) ($_POST['amount'] ?? 0);
    $date = normalize_datetime_input((string) ($_POST['payment_date'] ?? date('Y-m-d H:i:s')));
    $notes = trim((string) ($_POST['notes'] ?? ''));
    $conn = db();
    try {
        $conn->beginTransaction();
        if ($type === 'customer') {
            $customerId = (int) ($_POST['customer_id'] ?? 0);
            if ($customerId <= 0 || $amount <= 0) { throw new RuntimeException('Invalid customer payment.'); }
            $conn->prepare("INSERT INTO payments (payment_date,payment_type,customer_id,amount,notes) VALUES (?,?,?,?,?)")
                ->execute([$date, 'customer_receipt', $customerId, $amount, $notes ?: null]);
            $remain = $amount;
            $sales = $conn->prepare("SELECT id,due_amount,paid_amount FROM sales WHERE customer_id=? AND due_amount>0 ORDER BY sale_date ASC");
            $sales->execute([$customerId]);
            foreach ($sales->fetchAll() as $s) {
                if ($remain <= 0) { break; }
                $take = min($remain, (float) $s['due_amount']);
                $conn->prepare("UPDATE sales SET paid_amount=paid_amount+?, due_amount=due_amount-? WHERE id=?")->execute([$take,$take,$s['id']]);
                $remain -= $take;
            }
        } elseif ($type === 'supplier') {
            $supplierId = (int) ($_POST['supplier_id'] ?? 0);
            if ($supplierId <= 0 || $amount <= 0) { throw new RuntimeException('Invalid supplier payment.'); }
            $conn->prepare("INSERT INTO payments (payment_date,payment_type,supplier_id,amount,notes) VALUES (?,?,?,?,?)")
                ->execute([$date, 'supplier_payment', $supplierId, $amount, $notes ?: null]);
            $remain = $amount;
            $rows = $conn->prepare("SELECT id,due_amount FROM purchases WHERE supplier_id=? AND due_amount>0 ORDER BY purchase_date ASC");
            $rows->execute([$supplierId]);
            foreach ($rows->fetchAll() as $p) {
                if ($remain <= 0) { break; }
                $take = min($remain, (float) $p['due_amount']);
                $conn->prepare("UPDATE purchases SET paid_amount=paid_amount+?, due_amount=due_amount-? WHERE id=?")->execute([$take,$take,$p['id']]);
                $remain -= $take;
            }
        } else {
            throw new RuntimeException('Invalid payment type.');
        }
        $conn->commit(); flash('ok', 'Payment recorded.');
    } catch (Throwable $e) {
        if ($conn->inTransaction()) { $conn->rollBack(); }
        flash('error', 'Payment failed: ' . $e->getMessage());
    }
    header('Location: payments.php'); exit;
}

$customers = db()->query("SELECT id,name FROM customers ORDER BY name")->fetchAll();
$suppliers = db()->query("SELECT id,name FROM suppliers ORDER BY name")->fetchAll();
$recent = db()->query("
    SELECT p.*, c.name customer_name, s.name supplier_name
    FROM payments p
    LEFT JOIN customers c ON c.id = p.customer_id
    LEFT JOIN suppliers s ON s.id = p.supplier_id
    ORDER BY p.payment_date DESC, p.id DESC
    LIMIT 50
")->fetchAll();
?>
<div class="grid gap-4 lg:grid-cols-12">
    <div class="lg:col-span-6"><div class="cf-card"><div class="cf-card-body">
        <h5>Receive from Customer</h5>
        <form method="post">
            <input type="hidden" name="type" value="customer">
            <div class="mb-2"><label class="cf-label">Date</label><input type="datetime-local" name="payment_date" class="cf-input" value="<?= date('Y-m-d\TH:i') ?>" required></div>
            <div class="mb-2"><label class="cf-label">Customer</label><select name="customer_id" class="cf-select" required><option value="">-- Select --</option><?php foreach ($customers as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
            <div class="mb-2"><label class="cf-label">Amount</label><input type="number" step="0.01" min="0.01" name="amount" class="cf-input" required></div>
            <div class="mb-2"><label class="cf-label">Notes</label><input name="notes" class="cf-input"></div>
            <button class="cf-btn-success">Record Receipt</button>
        </form>
    </div></div></div>
    <div class="lg:col-span-6"><div class="cf-card"><div class="cf-card-body">
        <h5>Pay Supplier</h5>
        <form method="post">
            <input type="hidden" name="type" value="supplier">
            <div class="mb-2"><label class="cf-label">Date</label><input type="datetime-local" name="payment_date" class="cf-input" value="<?= date('Y-m-d\TH:i') ?>" required></div>
            <div class="mb-2"><label class="cf-label">Supplier</label><select name="supplier_id" class="cf-select" required><option value="">-- Select --</option><?php foreach ($suppliers as $s): ?><option value="<?= (int) $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
            <div class="mb-2"><label class="cf-label">Amount</label><input type="number" step="0.01" min="0.01" name="amount" class="cf-input" required></div>
            <div class="mb-2"><label class="cf-label">Notes</label><input name="notes" class="cf-input"></div>
            <button class="cf-btn-primary">Record Payment</button>
        </form>
    </div></div></div>
    <div class="lg:col-span-12"><div class="cf-card"><div class="cf-card-body">
        <h5>Recent Payments</h5>
        <div class="cf-table-wrap"><table class="cf-table"><thead><tr><th>Date</th><th>Type</th><th>Customer</th><th>Supplier</th><th>Amount</th><th>Notes</th></tr></thead><tbody>
        <?php foreach ($recent as $r): ?>
            <tr><td><?= e($r['payment_date']) ?></td><td><?= e($r['payment_type']) ?></td><td><?= e($r['customer_name'] ?? '-') ?></td><td><?= e($r['supplier_name'] ?? '-') ?></td><td><?= number_format((float) $r['amount'], 2) ?></td><td><?= e($r['notes'] ?? '-') ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    </div></div></div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
