<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/header.php';

$products = db()->query('SELECT * FROM products ORDER BY id DESC')->fetchAll();
$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$editing = null;
if ($editId > 0) {
    $stmt = db()->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$editId]);
    $editing = $stmt->fetch();
}
?>
<div class="grid gap-4 lg:grid-cols-12">
    <div class="lg:col-span-4">
        <div class="cf-card">
            <div class="cf-card-body">
                <h5><?= $editing ? 'Edit Product' : 'Add Product' ?></h5>
                <form method="post" action="product_save.php">
                    <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
                    <div class="mb-2">
                        <label class="cf-label">Name</label>
                        <input type="text" name="name" class="cf-input" value="<?= e($editing['name'] ?? '') ?>" required>
                    </div>
                    <div class="mb-2">
                        <label class="cf-label">Category</label>
                        <input type="text" name="category" class="cf-input" value="<?= e($editing['category'] ?? '') ?>" required>
                    </div>
                    <div class="mb-2">
                        <label class="cf-label">Unit</label>
                        <input type="text" name="unit" class="cf-input" value="<?= e($editing['unit'] ?? 'pcs') ?>" required>
                    </div>
                    <div class="mb-2">
                        <label class="cf-label">Cost Price</label>
                        <input type="number" step="0.01" min="0" name="cost_price" class="cf-input" value="<?= e((string) ($editing['cost_price'] ?? '0')) ?>" required>
                    </div>
                    <div class="mb-2">
                        <label class="cf-label">Selling Price</label>
                        <input type="number" step="0.01" min="0" name="selling_price" class="cf-input" value="<?= e((string) ($editing['selling_price'] ?? '0')) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="cf-label">Quantity in Stock</label>
                        <input type="number" min="0" name="stock_qty" class="cf-input" value="<?= e((string) ($editing['stock_qty'] ?? '0')) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="cf-label">Description</label>
                        <input type="text" name="description" class="cf-input" value="<?= e($editing['description'] ?? '') ?>">
                    </div>
                    <button class="cf-btn-primary"><?= $editing ? 'Update' : 'Save' ?></button>
                    <?php if ($editing): ?>
                        <a href="products.php" class="cf-btn-secondary">Cancel</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
    <div class="lg:col-span-8">
        <div class="cf-card">
            <div class="cf-card-body">
                <h5>Product List</h5>
                <div class="cf-table-wrap">
                    <table class="cf-table">
                        <thead>
                        <tr>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Unit</th>
                            <th>Cost</th>
                            <th>Selling</th>
                            <th>Stock</th>
                            <th>Action</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($products as $p): ?>
                            <tr>
                                <td><?= e($p['name']) ?></td>
                                <td><?= e($p['category']) ?></td>
                                <td><?= e($p['unit'] ?? 'pcs') ?></td>
                                <td><?= number_format((float) $p['cost_price'], 2) ?></td>
                                <td><?= number_format((float) $p['selling_price'], 2) ?></td>
                                <td><?= (int) $p['stock_qty'] ?></td>
                                <td>
                                    <a href="products.php?edit=<?= (int) $p['id'] ?>" class="cf-btn-outline !px-3 !py-1.5">Edit</a>
                                    <a href="product_delete.php?id=<?= (int) $p['id'] ?>" class="cf-btn-danger !px-3 !py-1.5" onclick="return confirm('Delete this product?')">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$products): ?>
                            <tr><td colspan="7" class="py-6 text-center text-slate-500">No products yet.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
