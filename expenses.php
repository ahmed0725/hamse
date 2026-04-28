<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date = (string) ($_POST['expense_date'] ?? date('Y-m-d'));
    $desc = trim((string) ($_POST['description'] ?? ''));
    $amount = (float) ($_POST['amount'] ?? 0);
    if ($desc !== '' && $amount > 0) {
        db()->prepare('INSERT INTO expenses (expense_date, description, amount) VALUES (?,?,?)')->execute([$date, $desc, $amount]);
        flash('ok', 'Expense saved.');
    } else {
        flash('error', 'Invalid expense data.');
    }
    header('Location: expenses.php');
    exit;
}
$rows = db()->query('SELECT * FROM expenses ORDER BY expense_date DESC, id DESC LIMIT 100')->fetchAll();
?>
<div class="grid gap-4 lg:grid-cols-12">
    <div class="lg:col-span-4"><div class="cf-card"><div class="cf-card-body">
        <h5>Add Expense</h5>
        <form method="post">
            <div class="mb-2"><label class="cf-label">Date</label><input type="date" class="cf-input" name="expense_date" value="<?= date('Y-m-d') ?>" required></div>
            <div class="mb-2"><label class="cf-label">Description</label><input class="cf-input" name="description" required></div>
            <div class="mb-2"><label class="cf-label">Amount</label><input type="number" step="0.01" min="0.01" class="cf-input" name="amount" required></div>
            <button class="cf-btn-primary">Save</button>
        </form>
    </div></div></div>
    <div class="lg:col-span-8"><div class="cf-card"><div class="cf-card-body">
        <h5>Recent Expenses</h5>
        <div class="cf-table-wrap"><table class="cf-table">
            <thead><tr><th>Date</th><th>Description</th><th>Amount</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr><td><?= e($r['expense_date']) ?></td><td><?= e($r['description']) ?></td><td><?= number_format((float) $r['amount'], 2) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div></div></div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
