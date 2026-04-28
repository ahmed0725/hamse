<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/header.php';
$products = db()->query('SELECT id, name, stock_qty, cost_price, unit FROM products ORDER BY name')->fetchAll();
$suppliers = db()->query('SELECT id, name, phone, address FROM suppliers ORDER BY name')->fetchAll();
$recentPurchases = db()->query("
    SELECT p.id, p.purchase_date, p.total_amount, p.paid_amount, p.due_amount, s.name supplier_name
    FROM purchases p
    LEFT JOIN suppliers s ON s.id=p.supplier_id
    ORDER BY p.id DESC
    LIMIT 20
")->fetchAll();
$editId = (int) ($_GET['edit_id'] ?? 0);
$editingPurchase = null;
$editingItems = [];
if ($editId > 0) {
    $pstmt = db()->prepare('SELECT * FROM purchases WHERE id=?');
    $pstmt->execute([$editId]);
    $editingPurchase = $pstmt->fetch();
    if ($editingPurchase) {
        $it = db()->prepare('SELECT product_id, unit_cost, qty FROM purchase_items WHERE purchase_id=? ORDER BY id');
        $it->execute([$editId]);
        $editingItems = $it->fetchAll();
    }
}
?>
<div class="grid gap-4 lg:grid-cols-12">
    <div class="lg:col-span-8 space-y-4"><div class="cf-card"><div class="cf-card-body">
        <h5 class="cf-page-title"><?= $editingPurchase ? 'Edit Purchase' : 'Create Purchase' ?></h5>
        <p class="cf-page-subtitle">Add purchased items to increase stock and track AP.</p>
        <form method="post" action="purchase_save.php" id="purchaseForm">
            <input type="hidden" name="purchase_id" value="<?= (int) ($editingPurchase['id'] ?? 0) ?>">
            <div class="mb-3 grid gap-2 md:grid-cols-3">
                <div><label class="cf-label">Date</label><input type="datetime-local" name="purchase_date" class="cf-input" value="<?= e($editingPurchase ? date('Y-m-d\TH:i', strtotime((string) $editingPurchase['purchase_date'])) : date('Y-m-d\TH:i')) ?>" required></div>
                <div><label class="cf-label">Supplier</label><select name="supplier_id" id="supplierSelect" class="cf-select"><option value="">-- Optional --</option><?php foreach ($suppliers as $s): ?><option value="<?= (int) $s['id'] ?>" <?= ((int) ($editingPurchase['supplier_id'] ?? 0) === (int) $s['id']) ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
                <div><label class="cf-label">Payment</label><select name="is_paid" class="cf-select"><option value="1" <?= ((float) ($editingPurchase['paid_amount'] ?? 0) > 0 || !$editingPurchase) ? 'selected' : '' ?>>Paid</option><option value="0" <?= ($editingPurchase && (float) $editingPurchase['due_amount'] > 0) ? 'selected' : '' ?>>Unpaid (AP)</option></select></div>
            </div>
            <details class="mb-3 rounded-lg border border-slate-300 bg-slate-50 p-3">
                <summary class="cursor-pointer font-medium text-slate-800">+ Add New Supplier Instantly</summary>
                <div class="mt-3 grid gap-2 md:grid-cols-3">
                    <div><label class="cf-label">Supplier Name</label><input class="cf-input" id="newSupplierName"></div>
                    <div><label class="cf-label">Phone</label><input class="cf-input" id="newSupplierPhone"></div>
                    <div><label class="cf-label">Address</label><input class="cf-input" id="newSupplierAddress"></div>
                </div>
                <button type="button" id="saveSupplierAjax" class="cf-btn-primary mt-3">Save Supplier</button>
            </details>
            <details class="mb-3 rounded-lg border border-slate-300 bg-slate-50 p-3">
                <summary class="cursor-pointer font-medium text-slate-800">+ Add New Product Instantly</summary>
                <div class="mt-3 grid gap-2 md:grid-cols-2">
                    <div><label class="cf-label">Product Name</label><input class="cf-input" id="newProductName"></div>
                    <div><label class="cf-label">Category</label><input class="cf-input" id="newProductCategory"></div>
                    <div><label class="cf-label">Unit</label><input class="cf-input" id="newProductUnit" value="pcs"></div>
                    <div><label class="cf-label">Cost Price</label><input type="number" step="0.01" min="0" class="cf-input" id="newProductCost"></div>
                    <div><label class="cf-label">Selling Price</label><input type="number" step="0.01" min="0" class="cf-input" id="newProductSelling"></div>
                    <div><label class="cf-label">Initial Qty</label><input type="number" min="0" class="cf-input" name="new_product_stock_qty" value="0"></div>
                </div>
                <div class="mt-2"><label class="cf-label">Description</label><input class="cf-input" id="newProductDescription"></div>
                <button type="button" id="saveProductAjax" class="cf-btn-primary mt-3">Save Product</button>
            </details>
            <div class="cf-table-wrap"><table class="cf-table" id="purchaseItems"><thead><tr><th>Product</th><th>Unit Cost</th><th>Qty</th><th></th></tr></thead><tbody></tbody></table></div>
            <button type="button" class="cf-btn-outline mb-3 !px-3 !py-1.5" id="addPurchaseRow">+ Add Item</button>
            <h5 class="mt-2 text-xl font-semibold">Total: <?= e(app_setting('currency_symbol', 'Rp')) ?> <span id="purchaseTotal">0.00</span></h5>
            <div class="mt-3">
                <label class="cf-label">Notes</label>
                <input type="text" class="cf-input" name="notes" value="<?= e((string) ($editingPurchase['notes'] ?? '')) ?>">
            </div>
            <div class="sticky bottom-0 mt-4 rounded-lg border border-slate-200 bg-white/95 p-3 backdrop-blur">
                <div class="flex items-center justify-between gap-3">
                    <div class="text-sm text-slate-600">Save purchase to update stock and AP.</div>
                    <div class="flex gap-2">
                        <?php if ($editingPurchase): ?><a href="purchases.php" class="cf-btn-outline">Cancel</a><?php endif; ?>
                        <button class="cf-btn-success"><?= $editingPurchase ? 'Update Purchase' : 'Save Purchase' ?></button>
                    </div>
                </div>
            </div>
        </form>
    </div></div></div>
    <div class="cf-card lg:col-span-8"><div class="cf-card-body">
        <h6 class="cf-section-title mb-2">Recent Purchases</h6>
        <div class="cf-table-wrap"><table class="cf-table">
            <thead><tr><th>Date</th><th>Supplier</th><th>Total</th><th>Due</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($recentPurchases as $rp): ?>
                <tr>
                    <td><?= e((string) $rp['purchase_date']) ?></td>
                    <td><?= e((string) ($rp['supplier_name'] ?? '-')) ?></td>
                    <td><?= format_money((float) $rp['total_amount']) ?></td>
                    <td><?= format_money((float) $rp['due_amount']) ?></td>
                    <td><a href="purchases.php?edit_id=<?= (int) $rp['id'] ?>" class="cf-btn-primary !px-3 !py-1.5">Edit</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div></div>
    <div class="lg:col-span-4"><div class="cf-card"><div class="cf-card-body">
        <h6>Stock rule</h6><p class="text-sm text-slate-700">Saving purchase will increase product stock automatically.</p>
        <?php if (count($suppliers) === 0): ?>
            <a href="suppliers.php" class="cf-btn-outline mt-3 !px-3 !py-1.5">Add supplier</a>
        <?php endif; ?>
    </div></div></div>
</div>
<script>
const purchaseProducts = <?= json_encode($products, JSON_UNESCAPED_UNICODE) ?>;
const purchaseEditingItems = <?= json_encode($editingItems, JSON_UNESCAPED_UNICODE) ?>;
function pOpts(){let h='<option value="">-- Select --</option>';purchaseProducts.forEach(p=>h+=`<option value="${p.id}" data-cost="${p.cost_price}">${p.name} (${p.unit || 'pcs'})</option>`);return h;}
function pTotal(){let t=0;$('#purchaseItems tbody tr').each(function(){t+=parseFloat($(this).find('.cost').val()||0)*parseInt($(this).find('.qty').val()||0,10);});$('#purchaseTotal').text(t.toFixed(2));}
function pRow(){ $('#purchaseItems tbody').append(`<tr><td><select name="product_id[]" class="cf-select prod" required>${pOpts()}</select></td><td><input name="unit_cost[]" type="number" step="0.01" min="0" class="cf-input cost" required></td><td><input name="qty[]" type="number" min="1" class="cf-input qty" required></td><td><button type="button" class="cf-btn-danger rem !px-2 !py-1">X</button></td></tr>`);}
function pRowWithData(item) {
    pRow();
    const row = $('#purchaseItems tbody tr').last();
    row.find('.prod').val(String(item.product_id)).trigger('change');
    row.find('.cost').val(item.unit_cost);
    row.find('.qty').val(item.qty);
}
$(document).on('change','.prod',function(){const c=$(this).find(':selected').data('cost')||0;$(this).closest('tr').find('.cost').val(c);pTotal();});
$(document).on('input','.cost,.qty',pTotal);
$(document).on('click','.rem',function(){$(this).closest('tr').remove();pTotal();});
$('#addPurchaseRow').on('click',pRow);
if (purchaseEditingItems.length > 0) {
    purchaseEditingItems.forEach(pRowWithData);
} else {
    pRow();
}
pTotal();
$('#saveSupplierAjax').on('click', function () {
    $.post('ajax_supplier_create.php', {
        name: $('#newSupplierName').val(),
        phone: $('#newSupplierPhone').val(),
        address: $('#newSupplierAddress').val()
    }, function (res) {
        if (!res.ok) { alert(res.message || 'Failed'); return; }
        $('#supplierSelect').append(`<option value="${res.supplier.id}" selected>${res.supplier.name}</option>`).val(String(res.supplier.id));
        $('#newSupplierName,#newSupplierPhone,#newSupplierAddress').val('');
        alert('Supplier saved and selected.');
    }, 'json').fail(function(){ alert('Supplier save failed'); });
});
$('#saveProductAjax').on('click', function () {
    $.post('ajax_product_create.php', {
        name: $('#newProductName').val(),
        category: $('#newProductCategory').val(),
        unit: $('#newProductUnit').val(),
        cost_price: $('#newProductCost').val(),
        selling_price: $('#newProductSelling').val(),
        description: $('#newProductDescription').val()
    }, function (res) {
        if (!res.ok) { alert(res.message || 'Failed'); return; }
        purchaseProducts.push(res.product);
        $('#purchaseItems tbody .prod').each(function(){
            const val = $(this).val();
            $(this).html(pOpts()).val(val);
        });
        const last = $('#purchaseItems tbody .prod').last();
        if (last.length) {
            last.val(String(res.product.id)).trigger('change');
        }
        $('#newProductName,#newProductCategory,#newProductCost,#newProductSelling,#newProductDescription').val('');
        $('#newProductUnit').val('pcs');
        alert('Product saved and available in dropdown.');
    }, 'json').fail(function(){ alert('Product save failed'); });
});
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
