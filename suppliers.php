<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $name = trim((string) ($_POST['name'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $address = trim((string) ($_POST['address'] ?? ''));
    if ($name !== '') {
        if ($id > 0) {
            db()->prepare('UPDATE suppliers SET name=?, phone=?, address=? WHERE id=?')->execute([$name, $phone ?: null, $address ?: null, $id]);
            flash('ok', 'Supplier updated.');
        } else {
            db()->prepare('INSERT INTO suppliers (name, phone, address) VALUES (?,?,?)')->execute([$name, $phone ?: null, $address ?: null]);
            flash('ok', 'Supplier added.');
        }
    }
    header('Location: suppliers.php');
    exit;
}
if (isset($_GET['delete'])) {
    try {
        db()->prepare('DELETE FROM suppliers WHERE id=?')->execute([(int) $_GET['delete']]);
        flash('ok', 'Supplier deleted.');
    } catch (Throwable $e) {
        flash('error', 'Cannot delete supplier with related purchases/payments.');
    }
    header('Location: suppliers.php');
    exit;
}
$rows = db()->query("
    SELECT s.*,
           COALESCE((SELECT SUM(due_amount) FROM purchases p WHERE p.supplier_id=s.id),0) amount_owed
    FROM suppliers s
    ORDER BY s.id DESC
")->fetchAll();
$editId = (int) ($_GET['edit'] ?? 0);
$editing = null;
if ($editId > 0) {
    $stmt = db()->prepare('SELECT * FROM suppliers WHERE id=?');
    $stmt->execute([$editId]);
    $editing = $stmt->fetch();
}
?>
<div class="grid gap-4 lg:grid-cols-12">
    <div class="lg:col-span-4"><div class="cf-card"><div class="cf-card-body">
        <h5><?= $editing ? 'Edit Supplier' : 'Add Supplier' ?></h5>
        <form method="post">
            <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
            <div class="mb-2"><label class="cf-label">Name</label><input class="cf-input" name="name" value="<?= e((string) ($editing['name'] ?? '')) ?>" required></div>
            <div class="mb-2"><label class="cf-label">Phone</label><input class="cf-input" name="phone" value="<?= e((string) ($editing['phone'] ?? '')) ?>"></div>
            <div class="mb-2"><label class="cf-label">Address</label><input class="cf-input" name="address" value="<?= e((string) ($editing['address'] ?? '')) ?>"></div>
            <div class="flex gap-2">
                <button class="cf-btn-primary"><?= $editing ? 'Update' : 'Save' ?></button>
                <?php if ($editing): ?><a href="suppliers.php" class="cf-btn-outline">Cancel</a><?php endif; ?>
            </div>
        </form>
    </div></div></div>
    <div class="lg:col-span-8"><div class="cf-card"><div class="cf-card-body">
        <h5>Suppliers</h5>
        <div class="cf-table-wrap"><table class="cf-table">
            <thead><tr><th>Name</th><th>Phone</th><th>Address</th><th>Amount Owed</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e($r['name']) ?></td><td><?= e($r['phone'] ?? '-') ?></td>
                    <td><?= e($r['address'] ?? '-') ?></td>
                    <td><?= number_format((float) $r['amount_owed'], 2) ?></td>
                    <td class="space-x-2">
                        <a href="suppliers.php?edit=<?= (int) $r['id'] ?>" class="cf-btn-primary !px-3 !py-1.5">Edit</a>
                        <a href="suppliers.php?delete=<?= (int) $r['id'] ?>" class="cf-btn-danger !px-3 !py-1.5" onclick="return confirm('Delete supplier?')">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div></div></div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
