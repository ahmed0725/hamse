<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $name = trim((string) ($_POST['name'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    if ($name === '') {
        flash('error', 'Customer name is required.');
        header('Location: customers.php');
        exit;
    }
    if ($id > 0) {
        db()->prepare('UPDATE customers SET name=?, phone=? WHERE id=?')->execute([$name, $phone ?: null, $id]);
        flash('ok', 'Customer updated.');
    } else {
        db()->prepare('INSERT INTO customers (name, phone) VALUES (?,?)')->execute([$name, $phone ?: null]);
        flash('ok', 'Customer added.');
    }
    header('Location: customers.php');
    exit;
}

if (isset($_GET['delete'])) {
    try {
        db()->prepare('DELETE FROM customers WHERE id=?')->execute([(int) $_GET['delete']]);
        flash('ok', 'Customer deleted.');
    } catch (Throwable $e) {
        flash('error', 'Cannot delete customer with related transactions.');
    }
    header('Location: customers.php');
    exit;
}
$editId = (int) ($_GET['edit'] ?? 0);
$editing = null;
if ($editId > 0) {
    $stmt = db()->prepare('SELECT * FROM customers WHERE id=?');
    $stmt->execute([$editId]);
    $editing = $stmt->fetch();
}

$rows = db()->query("
    SELECT c.*,
           COALESCE((SELECT SUM(total_amount) FROM sales s WHERE s.customer_id=c.id),0) total_purchased,
           COALESCE((SELECT SUM(amount) FROM payments p WHERE p.customer_id=c.id AND p.payment_type='customer_receipt'),0) total_paid,
           COALESCE((SELECT SUM(due_amount) FROM sales s WHERE s.customer_id=c.id),0) balance
    FROM customers c
    ORDER BY c.id DESC
")->fetchAll();
?>
<div class="grid gap-4 lg:grid-cols-12">
    <div class="lg:col-span-4">
        <div class="cf-card"><div class="cf-card-body">
            <h5><?= $editing ? 'Edit Customer' : 'Add Customer' ?></h5>
            <form method="post">
                <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
                <div class="mb-2"><label class="cf-label">Name</label><input class="cf-input" name="name" value="<?= e((string) ($editing['name'] ?? '')) ?>" required></div>
                <div class="mb-2"><label class="cf-label">Phone</label><input class="cf-input" name="phone" value="<?= e((string) ($editing['phone'] ?? '')) ?>"></div>
                <div class="flex gap-2">
                    <button class="cf-btn-primary"><?= $editing ? 'Update' : 'Save' ?></button>
                    <?php if ($editing): ?><a class="cf-btn-outline" href="customers.php">Cancel</a><?php endif; ?>
                </div>
            </form>
        </div></div>
    </div>
    <div class="lg:col-span-8">
        <div class="cf-card"><div class="cf-card-body">
            <h5>Customer AR</h5>
            <div class="cf-table-wrap">
                <table class="cf-table">
                    <thead><tr><th>Name</th><th>Phone</th><th>Purchased</th><th>Paid</th><th>Balance</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?= e($r['name']) ?></td><td><?= e($r['phone'] ?? '-') ?></td>
                            <td><?= number_format((float) $r['total_purchased'], 2) ?></td>
                            <td><?= number_format((float) $r['total_paid'], 2) ?></td>
                            <td><?= number_format((float) $r['balance'], 2) ?></td>
                            <td class="space-x-2">
                                <a href="customers.php?edit=<?= (int) $r['id'] ?>" class="cf-btn-primary !px-3 !py-1.5">Edit</a>
                                <a href="customers.php?delete=<?= (int) $r['id'] ?>" class="cf-btn-danger !px-3 !py-1.5" onclick="return confirm('Delete customer?')">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div></div>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
