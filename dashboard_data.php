<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

header('Content-Type: application/json');

$from = (string) ($_GET['from'] ?? date('Y-m-01'));
$to = (string) ($_GET['to'] ?? date('Y-m-d'));
$group = (string) ($_GET['group'] ?? 'daily');
$groupExpr = $group === 'monthly' ? "DATE_FORMAT(sale_date, '%Y-%m')" : "DATE(sale_date)";

$sumSales = db()->prepare("SELECT COALESCE(SUM(total_amount),0) v FROM sales WHERE DATE(sale_date) BETWEEN ? AND ?");
$sumSales->execute([$from, $to]);
$totalSales = (float) ($sumSales->fetch()['v'] ?? 0);

$sumPurch = db()->prepare("SELECT COALESCE(SUM(total_amount),0) v FROM purchases WHERE DATE(purchase_date) BETWEEN ? AND ?");
$sumPurch->execute([$from, $to]);
$totalPurchases = (float) ($sumPurch->fetch()['v'] ?? 0);

$sumExp = db()->prepare("SELECT COALESCE(SUM(amount),0) v FROM expenses WHERE expense_date BETWEEN ? AND ?");
$sumExp->execute([$from, $to]);
$totalExpenses = (float) ($sumExp->fetch()['v'] ?? 0);

$cashIn = (float) (db()->query("SELECT COALESCE(SUM(amount),0) v FROM payments WHERE payment_type='customer_receipt'")->fetch()['v'] ?? 0);
$cashOut = (float) (db()->query("SELECT COALESCE(SUM(amount),0) v FROM payments WHERE payment_type='supplier_payment'")->fetch()['v'] ?? 0);
$cashBalance = $cashIn - $cashOut - $totalExpenses;
$profit = $totalSales - $totalPurchases - $totalExpenses;

$salesTrendStmt = db()->prepare("SELECT {$groupExpr} lbl, COALESCE(SUM(total_amount),0) total FROM sales WHERE DATE(sale_date) BETWEEN ? AND ? GROUP BY lbl ORDER BY lbl");
$salesTrendStmt->execute([$from, $to]);
$salesTrend = $salesTrendStmt->fetchAll();

$purchasesSales = db()->prepare("
    SELECT d.lbl, COALESCE(s.total,0) sales_total, COALESCE(p.total,0) purchases_total
    FROM (
        SELECT {$groupExpr} lbl FROM sales WHERE DATE(sale_date) BETWEEN ? AND ?
        UNION
        SELECT " . ($group === 'monthly' ? "DATE_FORMAT(purchase_date, '%Y-%m')" : "DATE(purchase_date)") . " lbl FROM purchases WHERE DATE(purchase_date) BETWEEN ? AND ?
    ) d
    LEFT JOIN (SELECT {$groupExpr} lbl, SUM(total_amount) total FROM sales WHERE DATE(sale_date) BETWEEN ? AND ? GROUP BY lbl) s ON s.lbl=d.lbl
    LEFT JOIN (SELECT " . ($group === 'monthly' ? "DATE_FORMAT(purchase_date, '%Y-%m')" : "DATE(purchase_date)") . " lbl, SUM(total_amount) total FROM purchases WHERE DATE(purchase_date) BETWEEN ? AND ? GROUP BY lbl) p ON p.lbl=d.lbl
    GROUP BY d.lbl
    ORDER BY d.lbl
");
$purchasesSales->execute([$from, $to, $from, $to, $from, $to, $from, $to]);
$purchasesVsSales = $purchasesSales->fetchAll();

$topProducts = db()->prepare("
    SELECT p.name, COALESCE(SUM(si.qty),0) qty
    FROM sales_items si
    JOIN sales s ON s.id=si.sale_id
    JOIN products p ON p.id=si.product_id
    WHERE DATE(s.sale_date) BETWEEN ? AND ?
    GROUP BY p.id
    ORDER BY qty DESC
    LIMIT 10
");
$topProducts->execute([$from, $to]);
$topSelling = $topProducts->fetchAll();

echo json_encode([
    'currency' => currency_config(),
    'cards' => [
        'total_sales' => $totalSales,
        'total_purchases' => $totalPurchases,
        'profit_loss' => $profit,
        'cash_balance' => $cashBalance,
    ],
    'sales_trend' => $salesTrend,
    'purchases_vs_sales' => $purchasesVsSales,
    'top_selling_products' => $topSelling,
    'profit_overview' => [
        ['label' => 'Sales', 'amount' => $totalSales],
        ['label' => 'Purchases', 'amount' => $totalPurchases],
        ['label' => 'Expenses', 'amount' => $totalExpenses],
        ['label' => 'Net Profit', 'amount' => $profit],
    ],
], JSON_UNESCAPED_SLASHES);
