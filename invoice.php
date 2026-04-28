<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/header.php';

$saleId = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare("
    SELECT s.*, c.name customer_name, c.phone customer_phone
    FROM sales s
    LEFT JOIN customers c ON c.id = s.customer_id
    WHERE s.id = ?
");
$stmt->execute([$saleId]);
$sale = $stmt->fetch();
if (!$sale) {
    flash('error', 'Invoice not found.');
    header('Location: sales.php');
    exit;
}
$itemsStmt = db()->prepare("
    SELECT si.*, p.name product_name
    FROM sales_items si
    JOIN products p ON p.id = si.product_id
    WHERE si.sale_id = ?
");
$itemsStmt->execute([$saleId]);
$items = $itemsStmt->fetchAll();
?>
<div class="mx-auto max-w-3xl">
    <div class="cf-card"><div class="cf-card-body">
        <div class="mb-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <?php if (app_setting('shop_logo') !== ''): ?>
                    <img src="<?= e(app_setting('shop_logo')) ?>" alt="Logo" class="h-12 w-12 rounded object-cover">
                <?php endif; ?>
                <div>
                    <h4 class="text-xl font-semibold"><?= e(app_setting('shop_name', 'CityFurniture')) ?></h4>
                    <p class="text-sm text-slate-500"><?= e(app_setting('shop_address', '')) ?></p>
                </div>
            </div>
            <div class="flex gap-2">
                <a href="sales.php?edit_id=<?= (int) $saleId ?>" class="cf-btn-success">Edit Invoice</a>
                <button type="button" onclick="window.print()" class="cf-btn-outline">🖨️ Print</button>
                <button type="button" onclick="window.print()" class="cf-btn-primary">Export PDF</button>
            </div>
        </div>
        <div class="mb-4 grid gap-2 md:grid-cols-2 text-sm">
            <div><strong>Invoice:</strong> <?= e($sale['invoice_no']) ?></div>
            <div><strong>Date:</strong> <?= e($sale['sale_date']) ?></div>
            <div><strong>Customer:</strong> <?= e($sale['customer_name'] ?? 'Walk-in') ?></div>
            <div><strong>Payment:</strong> <?= e(strtoupper($sale['payment_type'])) ?></div>
        </div>
        <div class="cf-table-wrap">
            <table class="cf-table">
                <thead><tr><th>Item</th><th>Qty</th><th>Price</th><th>Total</th></tr></thead>
                <tbody>
                <?php foreach ($items as $it): ?>
                    <tr>
                        <td><?= e($it['product_name']) ?></td>
                        <td><?= (int) $it['qty'] ?></td>
                        <td><?= format_money((float) $it['unit_price']) ?></td>
                        <td><?= format_money((float) $it['line_total']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="mt-4 text-right">
            <p><strong>Subtotal:</strong> <?= format_money((float) ($sale['subtotal_amount'] ?? $sale['total_amount'])) ?></p>
            <p><strong>Discount:</strong> <?= format_money((float) ($sale['discount_amount'] ?? 0)) ?></p>
            <p><strong>Tax:</strong> <?= format_money((float) ($sale['tax_amount'] ?? 0)) ?></p>
            <p><strong>Total:</strong> <?= format_money((float) $sale['total_amount']) ?></p>
            <p><strong>Paid:</strong> <?= format_money((float) $sale['paid_amount']) ?></p>
            <p><strong>Due:</strong> <?= format_money((float) $sale['due_amount']) ?></p>
        </div>
        <p class="mt-6 text-center text-sm text-slate-500"><?= e(app_setting('invoice_footer', 'Thank you for your purchase.')) ?></p>
    </div></div>
</div>
<style>
@media print {
    .cf-sidebar, .cf-topbar, #mobileMenu, .cf-alert-ok, .cf-alert-error, button { display: none !important; }
    .cf-main, .cf-container { padding: 0 !important; max-width: 100% !important; }
    body { background: #fff !important; }
}
</style>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
