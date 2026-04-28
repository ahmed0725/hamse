<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/header.php';

$products = db()->query('SELECT id, name, stock_qty, cost_price, selling_price FROM products ORDER BY name')->fetchAll();
$customers = db()->query('SELECT id, name, phone FROM customers ORDER BY name')->fetchAll();
$recentSales = db()->query("
    SELECT s.id, s.invoice_no, s.sale_date, s.total_amount, s.payment_type, c.name customer_name
    FROM sales s
    LEFT JOIN customers c ON c.id=s.customer_id
    ORDER BY s.id DESC
    LIMIT 20
")->fetchAll();
$prefix = app_setting('invoice_prefix', 'INV');
$nextNo = (int) app_setting('invoice_next_number', '1');
$invoiceNo = strtoupper($prefix) . '-' . str_pad((string) max(1, $nextNo), 6, '0', STR_PAD_LEFT);
$editId = (int) ($_GET['edit_id'] ?? 0);
$editingSale = null;
$editingItems = [];
if ($editId > 0) {
    $saleStmt = db()->prepare('SELECT * FROM sales WHERE id=?');
    $saleStmt->execute([$editId]);
    $editingSale = $saleStmt->fetch();
    if ($editingSale) {
        $itemStmt = db()->prepare('SELECT product_id, qty, unit_price FROM sales_items WHERE sale_id=? ORDER BY id');
        $itemStmt->execute([$editId]);
        $editingItems = $itemStmt->fetchAll();
        $invoiceNo = (string) $editingSale['invoice_no'];
    }
}
?>
<div class="grid gap-4 lg:grid-cols-12">
    <div class="lg:col-span-8 space-y-4">
        <div class="cf-card">
            <div class="cf-card-body">
                <h5 class="cf-page-title"><?= $editingSale ? 'Edit Sale' : 'Create Sale' ?></h5>
                <p class="cf-page-subtitle">Add items quickly and choose cash or credit payment.</p>
                <form method="post" action="sale_save.php" id="saleForm">
                    <input type="hidden" name="sale_id" value="<?= (int) ($editingSale['id'] ?? 0) ?>">
                    <div class="mb-3 grid gap-2 md:grid-cols-3">
                        <div>
                            <label class="cf-label">Invoice No</label>
                            <input type="text" name="invoice_no" class="cf-input" value="<?= e($invoiceNo) ?>" required>
                        </div>
                        <div>
                            <label class="cf-label">Date</label>
                            <input type="datetime-local" name="sale_date" class="cf-input" value="<?= e($editingSale ? date('Y-m-d\TH:i', strtotime((string) $editingSale['sale_date'])) : date('Y-m-d\TH:i')) ?>" required>
                        </div>
                        <div>
                            <label class="cf-label">Payment Type</label>
                            <select name="payment_type" id="paymentType" class="cf-select">
                                <option value="cash" <?= (($editingSale['payment_type'] ?? 'cash') === 'cash') ? 'selected' : '' ?>>Cash</option>
                                <option value="credit" <?= (($editingSale['payment_type'] ?? '') === 'credit') ? 'selected' : '' ?>>Credit</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3" id="customerWrap" style="<?= (($editingSale['payment_type'] ?? '') === 'credit') ? '' : 'display:none;' ?>">
                        <label class="cf-label">Customer (required for credit)</label>
                        <select name="customer_id" id="customerId" class="cf-select">
                            <option value="">-- Select customer --</option>
                            <?php foreach ($customers as $c): ?>
                                <option value="<?= (int) $c['id'] ?>" <?= ((int) ($editingSale['customer_id'] ?? 0) === (int) $c['id']) ? 'selected' : '' ?>><?= e($c['name']) ?> (<?= e($c['phone'] ?? '-') ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="cf-table-wrap">
                        <table class="cf-table" id="itemsTable">
                            <thead>
                            <tr>
                                <th style="width:45%;">Product</th>
                                <th style="width:15%;">Stock</th>
                                <th style="width:15%;">Price</th>
                                <th style="width:15%;">Qty</th>
                                <th style="width:10%;">Action</th>
                            </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                    <button type="button" class="cf-btn-outline mb-3 !px-3 !py-1.5" id="addRow">+ Add Item</button>
                    <div class="grid gap-2 md:grid-cols-4">
                        <div>
                            <label class="cf-label">Subtotal</label>
                            <input type="text" id="subtotalView" class="cf-input" value="0.00" readonly>
                            <input type="hidden" name="subtotal_amount" id="subtotalInput" value="0">
                        </div>
                        <div>
                            <label class="cf-label">Discount</label>
                            <input type="number" step="0.01" min="0" name="discount_amount" id="discountInput" class="cf-input" value="<?= e((string) ($editingSale['discount_amount'] ?? 0)) ?>">
                        </div>
                        <div>
                            <label class="cf-label">Tax</label>
                            <input type="number" step="0.01" min="0" name="tax_amount" id="taxInput" class="cf-input" value="<?= e((string) ($editingSale['tax_amount'] ?? 0)) ?>">
                        </div>
                        <div>
                            <label class="cf-label">Grand Total</label>
                            <input type="text" id="grandTotalView" class="cf-input font-semibold" value="0.00" readonly>
                        </div>
                    </div>
                    <p id="priceWarning" class="mt-1 hidden text-sm font-medium text-rose-700">Warning: One or more item prices are below cost price.</p>
                    <input type="hidden" name="grand_total" id="grandTotalInput" value="0">
                    <div class="mt-3">
                        <label class="cf-label">Notes</label>
                        <input type="text" name="notes" class="cf-input" value="<?= e((string) ($editingSale['notes'] ?? '')) ?>">
                    </div>
                    <div class="sticky bottom-0 mt-4 rounded-lg border border-slate-200 bg-white/95 p-3 backdrop-blur">
                        <div class="flex items-center justify-between gap-3">
                            <div class="text-sm text-slate-600">Review items and click save to post invoice.</div>
                            <div class="flex gap-2">
                                <?php if ($editingSale): ?>
                                    <a href="sales.php" class="cf-btn-outline">Cancel</a>
                                <?php endif; ?>
                                <button class="cf-btn-success"><?= $editingSale ? 'Update Sale' : 'Save Sale' ?></button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        <div class="cf-card">
            <div class="cf-card-body">
                <h6 class="cf-section-title mb-2">Recent Sales</h6>
                <div class="cf-table-wrap">
                    <table class="cf-table">
                        <thead><tr><th>Invoice</th><th>Date</th><th>Customer</th><th>Total</th><th>Action</th></tr></thead>
                        <tbody>
                        <?php foreach ($recentSales as $rs): ?>
                            <tr>
                                <td><?= e($rs['invoice_no']) ?></td>
                                <td><?= e((string) $rs['sale_date']) ?></td>
                                <td><?= e((string) ($rs['customer_name'] ?? 'Walk-in')) ?></td>
                                <td><?= format_money((float) $rs['total_amount']) ?></td>
                                <td class="space-x-2">
                                    <a href="invoice.php?id=<?= (int) $rs['id'] ?>" class="cf-btn-outline !px-3 !py-1.5">View</a>
                                    <a href="sales.php?edit_id=<?= (int) $rs['id'] ?>" class="cf-btn-primary !px-3 !py-1.5">Edit</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="lg:col-span-4">
        <div class="cf-card">
            <div class="cf-card-body">
                <h6 class="text-base font-semibold">How it works</h6>
                <ul class="space-y-1 text-sm text-slate-700">
                    <li>Cash sale: stock decreases and considered paid.</li>
                    <li>Credit sale: stock decreases and debt goes to AR.</li>
                    <li>Stock validation is checked before saving.</li>
                </ul>
                <?php if (count($customers) === 0): ?>
                    <a href="customers.php" class="cf-btn-outline mt-3 !px-3 !py-1.5">Add customer for credit sale</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
const products = <?= json_encode($products, JSON_UNESCAPED_UNICODE) ?>;
const editingItems = <?= json_encode($editingItems, JSON_UNESCAPED_UNICODE) ?>;
function optionsHtml() {
    let html = '<option value="">-- Select --</option>';
    products.forEach(p => {
        html += `<option value="${p.id}" data-price="${p.selling_price}" data-cost="${p.cost_price}" data-stock="${p.stock_qty}">${p.name}</option>`;
    });
    return html;
}
function recalc() {
    let total = 0;
    let hasBelowCost = false;
    $('#itemsTable tbody tr').each(function () {
        const priceEl = $(this).find('.price');
        const price = parseFloat(priceEl.val() || 0);
        const qty = parseInt($(this).find('.qty').val() || 0, 10);
        const cost = parseFloat($(this).find('.cost').val() || 0);
        const manuallyEdited = priceEl.attr('data-manual') === '1';
        if (manuallyEdited && price < cost) {
            hasBelowCost = true;
            priceEl.addClass('!border-rose-500 !ring-rose-200');
        } else {
            priceEl.removeClass('!border-rose-500 !ring-rose-200');
        }
        total += price * qty;
    });
    const discount = parseFloat($('#discountInput').val() || 0);
    const tax = parseFloat($('#taxInput').val() || 0);
    const grand = Math.max(0, total - discount + tax);
    $('#subtotalView').val(total.toFixed(2));
    $('#subtotalInput').val(total.toFixed(2));
    $('#grandTotalView').val(grand.toFixed(2));
    $('#grandTotalInput').val(grand.toFixed(2));
    if (hasBelowCost) {
        $('#priceWarning').removeClass('hidden');
    } else {
        $('#priceWarning').addClass('hidden');
    }
}
function addRow() {
    const row = `<tr>
        <td><select name="product_id[]" class="cf-select product" required>${optionsHtml()}</select></td>
        <td><input type="text" class="cf-input stock" readonly></td>
        <input type="hidden" class="cost" value="0">
        <td><input type="number" step="0.01" min="0" name="unit_price[]" class="cf-input price" data-manual="0" required></td>
        <td><input type="number" min="1" name="qty[]" class="cf-input qty" required></td>
        <td><button type="button" class="cf-btn-danger remove !px-2 !py-1">X</button></td>
    </tr>`;
    $('#itemsTable tbody').append(row);
}
function addRowWithData(item) {
    addRow();
    const row = $('#itemsTable tbody tr').last();
    row.find('.product').val(String(item.product_id)).trigger('change');
    row.find('.price').val(item.unit_price).attr('data-manual', '0');
    row.find('.qty').val(item.qty);
}
$(document).on('change', '.product', function () {
    const opt = $(this).find(':selected');
    const row = $(this).closest('tr');
    row.find('.price').val(opt.data('price') || 0).attr('data-manual', '0');
    row.find('.cost').val(opt.data('cost') || 0);
    row.find('.stock').val(opt.data('stock') || 0);
    recalc();
});
$(document).on('input', '.price', function () {
    $(this).attr('data-manual', '1');
    recalc();
});
$(document).on('input', '.qty', recalc);
$('#discountInput,#taxInput').on('input', recalc);
$(document).on('click', '.remove', function () {
    $(this).closest('tr').remove();
    recalc();
});
$('#addRow').on('click', addRow);
$('#paymentType').on('change', function () {
    if ($(this).val() === 'credit') {
        $('#customerWrap').show();
        $('#customerId').attr('required', true);
    } else {
        $('#customerWrap').hide();
        $('#customerId').attr('required', false).val('');
    }
});
$('#saleForm').on('submit', function () {
    if ($('#itemsTable tbody tr').length === 0) {
        alert('Add at least one item.');
        return false;
    }
    return true;
});
if (editingItems.length > 0) {
    editingItems.forEach(addRowWithData);
} else {
    addRow();
}
recalc();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
