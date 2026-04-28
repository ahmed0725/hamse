<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/report_service.php';
require_login();

header('Content-Type: application/json');

$filters = report_parse_filters($_GET);
$result = report_build_data($filters);

echo json_encode([
    'filters' => $filters,
    'currency' => currency_config(),
    'summary' => $result['summary'],
    'rows' => $result['rows'],
], JSON_UNESCAPED_SLASHES);
