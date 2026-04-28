<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/header.php';
?>
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="cf-page-title">Dashboard</h1>
        <p class="cf-page-subtitle">Track performance with charts, balances, and profitability.</p>
    </div>
    <form id="dashboardFilters" class="grid gap-2 sm:grid-cols-2 md:grid-cols-4">
        <input type="date" class="cf-input" name="from" value="<?= e(date('Y-m-01')) ?>">
        <input type="date" class="cf-input" name="to" value="<?= e(date('Y-m-d')) ?>">
        <select class="cf-select" name="group">
            <option value="daily">Daily</option>
            <option value="monthly">Monthly</option>
        </select>
        <button class="cf-btn-outline"><i class="fa-solid fa-filter mr-1"></i> Apply</button>
    </form>
    <div class="hidden gap-2 lg:flex">
        <a href="sales.php" class="cf-btn-primary">New Sale</a>
        <a href="purchases.php" class="cf-btn-outline">New Purchase</a>
    </div>
</div>
<div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4 mb-4">
    <div class="cf-stat-card"><h6 class="cf-stat-label">Total Sales</h6><h4 class="cf-stat-value" id="cardTotalSales">-</h4></div>
    <div class="cf-stat-card"><h6 class="cf-stat-label">Total Purchases</h6><h4 class="cf-stat-value" id="cardTotalPurchases">-</h4></div>
    <div class="cf-stat-card"><h6 class="cf-stat-label">Profit/Loss</h6><h4 class="cf-stat-value" id="cardProfitLoss">-</h4></div>
    <div class="cf-stat-card"><h6 class="cf-stat-label">Cash Balance</h6><h4 class="cf-stat-value" id="cardCashBalance">-</h4></div>
</div>

<div class="grid gap-4 lg:grid-cols-12">
    <div class="cf-card lg:col-span-8"><div class="cf-card-body"><h6 class="cf-section-title mb-3">Sales Trend</h6><canvas id="salesTrendChart" height="110"></canvas></div></div>
    <div class="cf-card lg:col-span-4"><div class="cf-card-body"><h6 class="cf-section-title mb-3">Profit Overview</h6><canvas id="profitOverviewChart" height="110"></canvas></div></div>
    <div class="cf-card lg:col-span-6"><div class="cf-card-body"><h6 class="cf-section-title mb-3">Purchases vs Sales</h6><canvas id="purchaseSalesChart" height="120"></canvas></div></div>
    <div class="cf-card lg:col-span-6"><div class="cf-card-body"><h6 class="cf-section-title mb-3">Top Selling Products</h6><canvas id="topSellingChart" height="120"></canvas></div></div>
</div>

<script>
let salesTrendChart;
let purchaseSalesChart;
let topSellingChart;
let profitOverviewChart;

function fmtMoney(value, currency) {
    const decimals = parseInt(currency.decimals || 2, 10);
    return `${currency.symbol} ${Number(value || 0).toLocaleString(undefined, {minimumFractionDigits: decimals, maximumFractionDigits: decimals})}`;
}

function drawOrUpdateChart(ref, id, config) {
    if (ref) {
        ref.destroy();
    }
    return new Chart(document.getElementById(id), config);
}

function loadDashboard() {
    const params = $('#dashboardFilters').serialize();
    $.getJSON(`dashboard_data.php?${params}`, function (res) {
        $('#cardTotalSales').text(fmtMoney(res.cards.total_sales, res.currency));
        $('#cardTotalPurchases').text(fmtMoney(res.cards.total_purchases, res.currency));
        $('#cardProfitLoss').text(fmtMoney(res.cards.profit_loss, res.currency));
        $('#cardCashBalance').text(fmtMoney(res.cards.cash_balance, res.currency));

        salesTrendChart = drawOrUpdateChart(salesTrendChart, 'salesTrendChart', {
            type: 'line',
            data: {
                labels: res.sales_trend.map(r => r.lbl),
                datasets: [{label: 'Sales', data: res.sales_trend.map(r => Number(r.total || 0)), borderColor: '#0d6efd', backgroundColor: 'rgba(13,110,253,.2)', fill: true, tension: .3}]
            }
        });
        purchaseSalesChart = drawOrUpdateChart(purchaseSalesChart, 'purchaseSalesChart', {
            type: 'bar',
            data: {
                labels: res.purchases_vs_sales.map(r => r.lbl),
                datasets: [
                    {label: 'Sales', data: res.purchases_vs_sales.map(r => Number(r.sales_total || 0)), backgroundColor: 'rgba(25,135,84,.7)'},
                    {label: 'Purchases', data: res.purchases_vs_sales.map(r => Number(r.purchases_total || 0)), backgroundColor: 'rgba(13,110,253,.7)'}
                ]
            }
        });
        topSellingChart = drawOrUpdateChart(topSellingChart, 'topSellingChart', {
            type: 'bar',
            data: {
                labels: res.top_selling_products.map(r => r.name),
                datasets: [{label: 'Qty Sold', data: res.top_selling_products.map(r => Number(r.qty || 0)), backgroundColor: 'rgba(255,193,7,.8)'}]
            },
            options: {indexAxis: 'y'}
        });
        profitOverviewChart = drawOrUpdateChart(profitOverviewChart, 'profitOverviewChart', {
            type: 'doughnut',
            data: {
                labels: res.profit_overview.map(r => r.label),
                datasets: [{data: res.profit_overview.map(r => Number(r.amount || 0)), backgroundColor: ['#198754', '#0d6efd', '#dc3545', '#6f42c1']}]
            }
        });
    });
}

$('#dashboardFilters').on('submit', function (e) {
    e.preventDefault();
    loadDashboard();
});
loadDashboard();
</script>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
