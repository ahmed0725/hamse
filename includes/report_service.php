<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

function report_parse_filters(array $source): array
{
    $range = (string) ($source['range'] ?? 'month');
    $from = (string) ($source['from'] ?? date('Y-m-01'));
    $to = (string) ($source['to'] ?? date('Y-m-d'));
    if ($range === 'today') {
        $from = date('Y-m-d');
        $to = date('Y-m-d');
    } elseif ($range === 'month') {
        $from = date('Y-m-01');
        $to = date('Y-m-d');
    } elseif ($range === 'year') {
        $from = date('Y-01-01');
        $to = date('Y-m-d');
    }

    return [
        'report_type' => (string) ($source['report_type'] ?? 'sales'),
        'range' => $range,
        'from' => $from,
        'to' => $to,
        'period' => (string) ($source['period'] ?? 'daily'),
        'customer_id' => max(0, (int) ($source['customer_id'] ?? 0)),
        'supplier_id' => max(0, (int) ($source['supplier_id'] ?? 0)),
        'product_id' => max(0, (int) ($source['product_id'] ?? 0)),
        'category' => trim((string) ($source['category'] ?? '')),
    ];
}

function report_build_data(array $filters): array
{
    $reportType = $filters['report_type'];
    $from = $filters['from'];
    $to = $filters['to'];
    $period = $filters['period'];
    $customerId = $filters['customer_id'];
    $supplierId = $filters['supplier_id'];
    $productId = $filters['product_id'];
    $category = $filters['category'];

    $rows = [];
    $summary = ['total' => 0.0, 'count' => 0, 'balance' => 0.0];

    if ($reportType === 'sales') {
        $groupExpr = $period === 'yearly' ? "DATE_FORMAT(s.sale_date, '%Y')" : ($period === 'monthly' ? "DATE_FORMAT(s.sale_date, '%Y-%m')" : "DATE(s.sale_date)");
        $sql = "
            SELECT {$groupExpr} period_label,
                   COALESCE(SUM(si.qty),0) qty_total,
                   COALESCE(SUM(si.line_total),0) subtotal_total,
                   COALESCE(SUM(s.discount_amount),0) discount_total,
                   COALESCE(SUM(s.tax_amount),0) tax_total,
                   COALESCE(SUM(s.total_amount),0) grand_total
            FROM sales s
            JOIN sales_items si ON si.sale_id=s.id
            JOIN products p ON p.id=si.product_id
            WHERE DATE(s.sale_date) BETWEEN ? AND ?
        ";
        $params = [$from, $to];
        if ($customerId > 0) { $sql .= " AND s.customer_id=?"; $params[] = $customerId; }
        if ($productId > 0) { $sql .= " AND si.product_id=?"; $params[] = $productId; }
        if ($category !== '') { $sql .= " AND p.category=?"; $params[] = $category; }
        $sql .= " GROUP BY period_label ORDER BY period_label";
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        foreach ($rows as $r) { $summary['total'] += (float) $r['grand_total']; $summary['count']++; }
    } elseif ($reportType === 'purchases') {
        $sql = "
            SELECT DATE(p.purchase_date) period_label,
                   COALESCE(SUM(pi.qty),0) qty_total,
                   COALESCE(SUM(pi.line_total),0) total_amount
            FROM purchases p
            JOIN purchase_items pi ON pi.purchase_id=p.id
            JOIN products pr ON pr.id=pi.product_id
            WHERE DATE(p.purchase_date) BETWEEN ? AND ?
        ";
        $params = [$from, $to];
        if ($supplierId > 0) { $sql .= " AND p.supplier_id=?"; $params[] = $supplierId; }
        if ($productId > 0) { $sql .= " AND pi.product_id=?"; $params[] = $productId; }
        if ($category !== '') { $sql .= " AND pr.category=?"; $params[] = $category; }
        $sql .= " GROUP BY period_label ORDER BY period_label";
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        foreach ($rows as $r) { $summary['total'] += (float) $r['total_amount']; $summary['count']++; }
    } elseif ($reportType === 'profit_loss') {
        $sales = db()->prepare("SELECT COALESCE(SUM(total_amount),0) v FROM sales WHERE DATE(sale_date) BETWEEN ? AND ?");
        $sales->execute([$from, $to]);
        $purchases = db()->prepare("SELECT COALESCE(SUM(total_amount),0) v FROM purchases WHERE DATE(purchase_date) BETWEEN ? AND ?");
        $purchases->execute([$from, $to]);
        $expenses = db()->prepare("SELECT COALESCE(SUM(amount),0) v FROM expenses WHERE expense_date BETWEEN ? AND ?");
        $expenses->execute([$from, $to]);
        $salesAmt = (float) ($sales->fetch()['v'] ?? 0);
        $purchaseAmt = (float) ($purchases->fetch()['v'] ?? 0);
        $expenseAmt = (float) ($expenses->fetch()['v'] ?? 0);
        $rows = [
            ['line' => 'Sales', 'amount' => $salesAmt],
            ['line' => 'Purchases', 'amount' => -$purchaseAmt],
            ['line' => 'Expenses', 'amount' => -$expenseAmt],
            ['line' => 'Net Profit', 'amount' => $salesAmt - $purchaseAmt - $expenseAmt],
        ];
        $summary['total'] = $salesAmt - $purchaseAmt - $expenseAmt;
        $summary['count'] = 4;
    } elseif ($reportType === 'inventory') {
        $sql = "SELECT name, category, unit, stock_qty, cost_price, selling_price, stock_qty * cost_price stock_value FROM products WHERE 1=1";
        $params = [];
        if ($productId > 0) { $sql .= " AND id=?"; $params[] = $productId; }
        if ($category !== '') { $sql .= " AND category=?"; $params[] = $category; }
        $sql .= " ORDER BY stock_qty ASC";
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        foreach ($rows as $r) { $summary['total'] += (float) $r['stock_value']; $summary['count']++; }
    } elseif ($reportType === 'customer_balance') {
        if ($customerId > 0) {
            $stmt = db()->prepare("SELECT c.name, COALESCE(SUM(s.total_amount),0) purchased, COALESCE(SUM(s.paid_amount),0) paid, COALESCE(SUM(s.due_amount),0) balance
                FROM customers c LEFT JOIN sales s ON s.customer_id=c.id WHERE c.id=? GROUP BY c.id");
            $stmt->execute([$customerId]);
            $rows = $stmt->fetchAll();
        } else {
            $rows = db()->query("SELECT c.name, COALESCE(SUM(s.total_amount),0) purchased, COALESCE(SUM(s.paid_amount),0) paid, COALESCE(SUM(s.due_amount),0) balance
                FROM customers c LEFT JOIN sales s ON s.customer_id=c.id
                GROUP BY c.id HAVING balance <> 0 ORDER BY balance DESC")->fetchAll();
        }
        foreach ($rows as $r) { $summary['balance'] += (float) $r['balance']; $summary['count']++; }
    } elseif ($reportType === 'supplier_balance') {
        if ($supplierId > 0) {
            $stmt = db()->prepare("SELECT s.name, COALESCE(SUM(p.total_amount),0) purchased, COALESCE(SUM(p.paid_amount),0) paid, COALESCE(SUM(p.due_amount),0) balance
                FROM suppliers s LEFT JOIN purchases p ON p.supplier_id=s.id WHERE s.id=? GROUP BY s.id");
            $stmt->execute([$supplierId]);
            $rows = $stmt->fetchAll();
        } else {
            $rows = db()->query("SELECT s.name, COALESCE(SUM(p.total_amount),0) purchased, COALESCE(SUM(p.paid_amount),0) paid, COALESCE(SUM(p.due_amount),0) balance
                FROM suppliers s LEFT JOIN purchases p ON p.supplier_id=s.id
                GROUP BY s.id HAVING balance <> 0 ORDER BY balance DESC")->fetchAll();
        }
        foreach ($rows as $r) { $summary['balance'] += (float) $r['balance']; $summary['count']++; }
    } elseif ($reportType === 'sales_by_product') {
        $sql = "SELECT p.name product_name, COALESCE(SUM(si.qty),0) qty_sold, COALESCE(SUM(si.line_total),0) total_sales
                FROM sales_items si
                JOIN sales s ON s.id=si.sale_id
                JOIN products p ON p.id=si.product_id
                WHERE DATE(s.sale_date) BETWEEN ? AND ?";
        $params = [$from, $to];
        if ($productId > 0) { $sql .= " AND p.id=?"; $params[] = $productId; }
        if ($category !== '') { $sql .= " AND p.category=?"; $params[] = $category; }
        $sql .= " GROUP BY p.id ORDER BY total_sales DESC";
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        foreach ($rows as $r) { $summary['total'] += (float) $r['total_sales']; $summary['count']++; }
    } elseif ($reportType === 'sales_by_customer') {
        $sql = "SELECT c.name customer_name, COALESCE(SUM(s.total_amount),0) total_sales, COALESCE(SUM(s.paid_amount),0) paid_amount, COALESCE(SUM(s.due_amount),0) due_amount
                FROM sales s
                LEFT JOIN customers c ON c.id=s.customer_id
                WHERE DATE(s.sale_date) BETWEEN ? AND ?";
        $params = [$from, $to];
        if ($customerId > 0) { $sql .= " AND s.customer_id=?"; $params[] = $customerId; }
        $sql .= " GROUP BY s.customer_id ORDER BY total_sales DESC";
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        foreach ($rows as $r) { $summary['total'] += (float) $r['total_sales']; $summary['balance'] += (float) $r['due_amount']; $summary['count']++; }
    } elseif ($reportType === 'purchase_by_supplier') {
        $sql = "SELECT sp.name supplier_name, COALESCE(SUM(p.total_amount),0) total_purchase, COALESCE(SUM(p.paid_amount),0) paid_amount, COALESCE(SUM(p.due_amount),0) due_amount
                FROM purchases p
                LEFT JOIN suppliers sp ON sp.id=p.supplier_id
                WHERE DATE(p.purchase_date) BETWEEN ? AND ?";
        $params = [$from, $to];
        if ($supplierId > 0) { $sql .= " AND p.supplier_id=?"; $params[] = $supplierId; }
        $sql .= " GROUP BY p.supplier_id ORDER BY total_purchase DESC";
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        foreach ($rows as $r) { $summary['total'] += (float) $r['total_purchase']; $summary['balance'] += (float) $r['due_amount']; $summary['count']++; }
    } elseif ($reportType === 'purchase_history') {
        $sql = "SELECT p.id purchase_id, p.purchase_date, sp.name supplier_name, p.total_amount, p.paid_amount, p.due_amount
                FROM purchases p
                LEFT JOIN suppliers sp ON sp.id=p.supplier_id
                WHERE DATE(p.purchase_date) BETWEEN ? AND ?";
        $params = [$from, $to];
        if ($supplierId > 0) { $sql .= " AND p.supplier_id=?"; $params[] = $supplierId; }
        $sql .= " ORDER BY p.purchase_date DESC";
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        foreach ($rows as $r) { $summary['total'] += (float) $r['total_amount']; $summary['balance'] += (float) $r['due_amount']; $summary['count']++; }
    } elseif ($reportType === 'cost_analysis') {
        $sql = "SELECT pr.name product_name, COALESCE(SUM(pi.qty),0) qty_bought, COALESCE(AVG(pi.unit_cost),0) avg_cost, COALESCE(SUM(pi.line_total),0) total_cost
                FROM purchase_items pi
                JOIN purchases p ON p.id=pi.purchase_id
                JOIN products pr ON pr.id=pi.product_id
                WHERE DATE(p.purchase_date) BETWEEN ? AND ?";
        $params = [$from, $to];
        if ($productId > 0) { $sql .= " AND pr.id=?"; $params[] = $productId; }
        if ($category !== '') { $sql .= " AND pr.category=?"; $params[] = $category; }
        $sql .= " GROUP BY pr.id ORDER BY total_cost DESC";
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        foreach ($rows as $r) { $summary['total'] += (float) $r['total_cost']; $summary['count']++; }
    } elseif ($reportType === 'low_stock') {
        $rows = db()->query("SELECT name, category, unit, stock_qty, cost_price, selling_price FROM products WHERE stock_qty <= 5 ORDER BY stock_qty ASC")->fetchAll();
        $summary['count'] = count($rows);
    } elseif ($reportType === 'stock_movement') {
        $rows = db()->prepare("
            SELECT DATE(s.sale_date) movement_date, 'OUT' movement_type, p.name product_name, SUM(si.qty) qty
            FROM sales_items si
            JOIN sales s ON s.id=si.sale_id
            JOIN products p ON p.id=si.product_id
            WHERE DATE(s.sale_date) BETWEEN ? AND ?
            GROUP BY DATE(s.sale_date), p.id
            UNION ALL
            SELECT DATE(pu.purchase_date) movement_date, 'IN' movement_type, pr.name product_name, SUM(pi.qty) qty
            FROM purchase_items pi
            JOIN purchases pu ON pu.id=pi.purchase_id
            JOIN products pr ON pr.id=pi.product_id
            WHERE DATE(pu.purchase_date) BETWEEN ? AND ?
            GROUP BY DATE(pu.purchase_date), pr.id
            ORDER BY movement_date DESC
        ");
        $rows->execute([$from, $to, $from, $to]);
        $rows = $rows->fetchAll();
        $summary['count'] = count($rows);
    } elseif ($reportType === 'cash_flow') {
        $rows = db()->prepare("
            SELECT DATE(payment_date) period_label,
                   COALESCE(SUM(CASE WHEN payment_type='customer_receipt' THEN amount ELSE 0 END),0) cash_in,
                   COALESCE(SUM(CASE WHEN payment_type='supplier_payment' THEN amount ELSE 0 END),0) cash_out
            FROM payments
            WHERE DATE(payment_date) BETWEEN ? AND ?
            GROUP BY DATE(payment_date)
            ORDER BY period_label
        ");
        $rows->execute([$from, $to]);
        $rows = $rows->fetchAll();
        foreach ($rows as $r) { $summary['total'] += (float) $r['cash_in']; $summary['balance'] += (float) $r['cash_in'] - (float) $r['cash_out']; $summary['count']++; }
    } elseif ($reportType === 'expense_report') {
        $rows = db()->prepare("SELECT expense_date, description, amount FROM expenses WHERE expense_date BETWEEN ? AND ? ORDER BY expense_date DESC");
        $rows->execute([$from, $to]);
        $rows = $rows->fetchAll();
        foreach ($rows as $r) { $summary['total'] += (float) $r['amount']; $summary['count']++; }
    } elseif ($reportType === 'customer_payment_history') {
        $sql = "SELECT p.payment_date, c.name customer_name, p.amount, p.notes
                FROM payments p
                LEFT JOIN customers c ON c.id=p.customer_id
                WHERE p.payment_type='customer_receipt' AND DATE(p.payment_date) BETWEEN ? AND ?";
        $params = [$from, $to];
        if ($customerId > 0) { $sql .= " AND p.customer_id=?"; $params[] = $customerId; }
        $sql .= " ORDER BY p.payment_date DESC";
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        foreach ($rows as $r) { $summary['total'] += (float) $r['amount']; $summary['count']++; }
    } elseif ($reportType === 'supplier_payment_history') {
        $sql = "SELECT p.payment_date, s.name supplier_name, p.amount, p.notes
                FROM payments p
                LEFT JOIN suppliers s ON s.id=p.supplier_id
                WHERE p.payment_type='supplier_payment' AND DATE(p.payment_date) BETWEEN ? AND ?";
        $params = [$from, $to];
        if ($supplierId > 0) { $sql .= " AND p.supplier_id=?"; $params[] = $supplierId; }
        $sql .= " ORDER BY p.payment_date DESC";
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        foreach ($rows as $r) { $summary['total'] += (float) $r['amount']; $summary['count']++; }
    }

    return ['rows' => $rows, 'summary' => $summary];
}
