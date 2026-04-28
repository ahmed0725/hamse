<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/report_service.php';
header('Content-Type: application/json');
if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}
$filters = report_parse_filters($_GET);
$filters['report_type'] = (string) ($_GET['report_type'] ?? 'profit_loss');
$allowed = ['profit_loss', 'cash_flow', 'expense_report'];
if (!in_array($filters['report_type'], $allowed, true)) {
    $filters['report_type'] = 'profit_loss';
}
$result = report_build_data($filters);
echo json_encode(['filters' => $filters, 'currency' => currency_config(), 'summary' => $result['summary'], 'rows' => $result['rows']], JSON_UNESCAPED_SLASHES);
