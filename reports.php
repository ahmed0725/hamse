<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/header.php';
$customers = db()->query('SELECT id, name FROM customers ORDER BY name')->fetchAll();
$suppliers = db()->query('SELECT id, name FROM suppliers ORDER BY name')->fetchAll();
$products = db()->query('SELECT id, name, category FROM products ORDER BY name')->fetchAll();
?>
<div class="cf-card mb-4"><div class="cf-card-body">
    <ul class="nav nav-tabs mb-3">
        <li class="nav-item"><button type="button" class="nav-link active report-tab" data-category="sales">Sales</button></li>
        <li class="nav-item"><button type="button" class="nav-link report-tab" data-category="purchases">Purchases</button></li>
        <li class="nav-item"><button type="button" class="nav-link report-tab" data-category="inventory">Inventory</button></li>
        <li class="nav-item"><button type="button" class="nav-link report-tab" data-category="financial">Financial</button></li>
        <li class="nav-item"><button type="button" class="nav-link report-tab" data-category="customer">Customer</button></li>
        <li class="nav-item"><button type="button" class="nav-link report-tab" data-category="supplier">Supplier</button></li>
    </ul>
    <form id="reportsFilterForm" class="grid gap-3 md:grid-cols-8">
        <div>
            <label class="cf-label">Report Type</label>
            <select name="report_type" class="cf-select" id="reportTypeSelect"></select>
        </div>
        <div>
            <label class="cf-label">Range</label>
            <select name="range" class="cf-select">
                <option value="today">Today</option>
                <option value="month" selected>This Month</option>
                <option value="year">This Year</option>
                <option value="custom">Custom</option>
            </select>
        </div>
        <div>
            <label class="cf-label">Period</label>
            <select name="period" class="cf-select">
                <option value="daily">Daily</option>
                <option value="monthly">Monthly</option>
                <option value="yearly">Yearly</option>
            </select>
        </div>
        <div><label class="cf-label">From</label><input type="date" class="cf-input" name="from" value="<?= e(date('Y-m-01')) ?>"></div>
        <div><label class="cf-label">To</label><input type="date" class="cf-input" name="to" value="<?= e(date('Y-m-d')) ?>"></div>
        <div>
            <label class="cf-label">Customer</label>
            <select name="customer_id" class="cf-select"><option value="">All</option><?php foreach ($customers as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select>
        </div>
        <div>
            <label class="cf-label">Supplier</label>
            <select name="supplier_id" class="cf-select"><option value="">All</option><?php foreach ($suppliers as $s): ?><option value="<?= (int) $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select>
        </div>
        <div>
            <label class="cf-label">Product</label>
            <select name="product_id" class="cf-select"><option value="">All Products</option><?php foreach ($products as $p): ?><option value="<?= (int) $p['id'] ?>"><?= e($p['name']) ?></option><?php endforeach; ?></select>
        </div>
        <div><label class="cf-label">Category</label><input type="text" class="cf-input" name="category"></div>
        <div class="flex items-end"><button class="cf-btn-primary w-full">Apply</button></div>
        <div class="flex items-end"><button type="button" id="exportExcelBtn" class="cf-btn-success w-full">Export Excel</button></div>
        <div class="flex items-end"><button type="button" id="exportPdfBtn" class="cf-btn-outline w-full">Export PDF</button></div>
        <div class="flex items-end"><button type="button" id="printBtn" class="cf-btn-outline w-full">Print</button></div>
    </form>
</div></div>

<div class="mb-4 grid gap-3 md:grid-cols-3">
    <div class="cf-card"><div class="cf-card-body"><h6 class="text-sm text-slate-600">Rows</h6><h4 class="text-2xl font-semibold" id="sumRows">0</h4></div></div>
    <div class="cf-card"><div class="cf-card-body"><h6 class="text-sm text-slate-600">Total</h6><h4 class="text-2xl font-semibold" id="sumTotal">-</h4></div></div>
    <div class="cf-card"><div class="cf-card-body"><h6 class="text-sm text-slate-600">Balance</h6><h4 class="text-2xl font-semibold" id="sumBalance">-</h4></div></div>
</div>
<div class="cf-card"><div class="cf-card-body">
    <h5 class="mb-3" id="reportTitle">Report</h5>
    <div class="cf-table-wrap">
        <table class="cf-table">
            <thead id="reportHead"></thead>
            <tbody id="reportBody"></tbody>
        </table>
    </div>
</div>

<script>
let latestRows = [];
let latestReportType = 'sales';
let latestCurrency = {symbol: '$', decimals: 2};
let currentCategory = 'sales';
const categoryConfig = {
    sales: {endpoint: 'ajax/reports/sales.php', types: [{id: 'sales', label: 'Daily/Monthly Sales'}, {id: 'sales_by_product', label: 'Sales by Product'}, {id: 'sales_by_customer', label: 'Sales by Customer'}]},
    purchases: {endpoint: 'ajax/reports/purchases.php', types: [{id: 'purchases', label: 'Purchases Summary'}, {id: 'purchase_by_supplier', label: 'Purchases by Supplier'}, {id: 'purchase_history', label: 'Purchase History'}, {id: 'cost_analysis', label: 'Cost Analysis'}]},
    inventory: {endpoint: 'ajax/reports/inventory.php', types: [{id: 'inventory', label: 'Stock Levels'}, {id: 'low_stock', label: 'Low Stock Items'}, {id: 'stock_movement', label: 'Stock Movement'}]},
    financial: {endpoint: 'ajax/reports/financial.php', types: [{id: 'profit_loss', label: 'Profit & Loss'}, {id: 'cash_flow', label: 'Cash Flow'}, {id: 'expense_report', label: 'Expense Report'}]},
    customer: {endpoint: 'ajax/reports/customer.php', types: [{id: 'customer_balance', label: 'Customer Balances'}, {id: 'customer_payment_history', label: 'Payment History'}]},
    supplier: {endpoint: 'ajax/reports/supplier.php', types: [{id: 'supplier_balance', label: 'Supplier Balances'}, {id: 'supplier_payment_history', label: 'Payment History'}]}
};

function fmtMoney(v) {
    const n = Number(v || 0);
    return `${latestCurrency.symbol} ${n.toLocaleString(undefined, {minimumFractionDigits: Number(latestCurrency.decimals || 2), maximumFractionDigits: Number(latestCurrency.decimals || 2)})}`;
}
function setReportOptions(category) {
    const cfg = categoryConfig[category];
    const $type = $('#reportTypeSelect');
    $type.empty();
    cfg.types.forEach((t) => $type.append(`<option value="${t.id}">${t.label}</option>`));
}
function renderTable(rows) {
    const $head = $('#reportHead');
    const $body = $('#reportBody');
    $head.empty();
    $body.empty();
    if (!rows.length) {
        $head.append('<tr><th>No data</th></tr>');
        $body.append('<tr><td class="text-center text-slate-500">No records found for selected filters.</td></tr>');
        return;
    }
    const columns = Object.keys(rows[0]);
    $head.append(`<tr>${columns.map(c => `<th>${c}</th>`).join('')}</tr>`);
    rows.forEach((row) => {
        const tds = columns.map((c) => {
            const val = row[c];
            if (!Number.isNaN(Number(val)) && !['qty_total', 'stock_qty', 'qty', 'qty_sold', 'qty_bought'].includes(c)) return `<td>${fmtMoney(val)}</td>`;
            return `<td>${val ?? ''}</td>`;
        }).join('');
        $body.append(`<tr>${tds}</tr>`);
    });
}
function loadReport() {
    const endpoint = categoryConfig[currentCategory].endpoint;
    const params = $('#reportsFilterForm').serialize();
    $.getJSON(`${endpoint}?${params}`, function (res) {
        latestRows = res.rows || [];
        latestReportType = res.filters.report_type;
        latestCurrency = res.currency || latestCurrency;
        $('#reportTitle').text(latestReportType.replaceAll('_', ' ').toUpperCase());
        $('#sumRows').text(res.summary.count || 0);
        $('#sumTotal').text(fmtMoney(res.summary.total || 0));
        $('#sumBalance').text(fmtMoney(res.summary.balance || 0));
        renderTable(latestRows);
    });
}

$('#reportsFilterForm').on('submit', function (e) { e.preventDefault(); loadReport(); });
$('.report-tab').on('click', function () {
    $('.report-tab').removeClass('active');
    $(this).addClass('active');
    currentCategory = $(this).data('category');
    setReportOptions(currentCategory);
    loadReport();
});
$('#exportExcelBtn').on('click', function () {
    const ws = XLSX.utils.json_to_sheet(latestRows);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'Report');
    XLSX.writeFile(wb, `report-${latestReportType}-${Date.now()}.xlsx`);
});
$('#exportPdfBtn').on('click', function () {
    const doc = new jspdf.jsPDF();
    doc.setFontSize(14);
    doc.text(`Report: ${latestReportType.replaceAll('_', ' ')}`, 14, 15);
    doc.setFontSize(9);
    const lines = latestRows.slice(0, 40).map(r => JSON.stringify(r));
    doc.text(lines, 14, 25);
    doc.save(`report-${latestReportType}-${Date.now()}.pdf`);
});
$('#printBtn').on('click', function () { window.print(); });

setReportOptions(currentCategory);
loadReport();
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
