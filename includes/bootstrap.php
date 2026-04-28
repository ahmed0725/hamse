<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        // MySQL error 1049 = unknown database. Auto-create and bootstrap from schema.sql.
        if ((int) ($e->errorInfo[1] ?? 0) !== 1049) {
            throw $e;
        }

        $serverDsn = 'mysql:host=' . DB_HOST . ';charset=utf8mb4';
        $serverPdo = new PDO($serverDsn, DB_USER, DB_PASS, $options);
        $serverPdo->exec(
            'CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '``', DB_NAME) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
        );

        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        initialize_schema($pdo);
    }
    ensure_settings_seeded($pdo);
    return $pdo;
}

function initialize_schema(PDO $pdo): void
{
    $schemaPath = __DIR__ . '/../schema.sql';
    if (!is_file($schemaPath)) {
        return;
    }

    $schema = file_get_contents($schemaPath);
    if ($schema === false || trim($schema) === '') {
        return;
    }

    // Remove "USE ..." to keep execution on the current DB connection.
    $schema = preg_replace('/^\s*USE\s+[^;]+;\s*$/mi', '', $schema) ?? $schema;

    $statements = array_filter(array_map('trim', explode(';', $schema)));
    foreach ($statements as $statement) {
        if ($statement === '') {
            continue;
        }
        $pdo->exec($statement);
    }
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function is_logged_in(): bool
{
    return isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] > 0;
}

function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function flash(string $key, ?string $value = null): ?string
{
    if ($value !== null) {
        $_SESSION['flash'][$key] = $value;
        return null;
    }

    if (!isset($_SESSION['flash'][$key])) {
        return null;
    }

    $msg = $_SESSION['flash'][$key];
    unset($_SESSION['flash'][$key]);
    return (string) $msg;
}

function current_user_name(): string
{
    return $_SESSION['full_name'] ?? 'User';
}

function normalize_datetime_input(string $value): string
{
    $raw = trim($value);
    if ($raw === '') {
        return date('Y-m-d H:i:s');
    }
    $normalized = str_replace('T', ' ', $raw);
    if (preg_match('/^\d{4}-\d{2}-\d{2}\s\d{2}:\d{2}$/', $normalized) === 1) {
        return $normalized . ':00';
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}\s\d{2}:\d{2}:\d{2}$/', $normalized) === 1) {
        return $normalized;
    }
    return date('Y-m-d H:i:s');
}

function ensure_settings_seeded(PDO $conn): void
{
    try {
        $conn->exec("ALTER TABLE users ADD COLUMN role ENUM('admin','staff') NOT NULL DEFAULT 'staff'");
    } catch (Throwable $e) {
    }
    try {
        $conn->exec("ALTER TABLE users ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
    } catch (Throwable $e) {
    }
    try {
        $conn->exec("ALTER TABLE suppliers ADD COLUMN address VARCHAR(255) NULL");
    } catch (Throwable $e) {
    }
    try {
        $conn->exec("ALTER TABLE products ADD COLUMN unit VARCHAR(40) NOT NULL DEFAULT 'pcs'");
    } catch (Throwable $e) {
    }
    try {
        $conn->exec("ALTER TABLE products ADD COLUMN description TEXT NULL");
    } catch (Throwable $e) {
    }
    try {
        $conn->exec("ALTER TABLE sales ADD COLUMN subtotal_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00");
    } catch (Throwable $e) {
    }
    try {
        $conn->exec("ALTER TABLE sales ADD COLUMN discount_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00");
    } catch (Throwable $e) {
    }
    try {
        $conn->exec("ALTER TABLE sales ADD COLUMN tax_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00");
    } catch (Throwable $e) {
    }
    $conn->exec("
        CREATE TABLE IF NOT EXISTS journal_entries (
            id INT AUTO_INCREMENT PRIMARY KEY,
            entry_date DATETIME NOT NULL,
            ref_type VARCHAR(40) NOT NULL,
            ref_id INT NOT NULL,
            account_name VARCHAR(80) NOT NULL,
            debit DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            credit DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            notes VARCHAR(255) DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $conn->exec("
        CREATE TABLE IF NOT EXISTS app_settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            setting_key VARCHAR(80) NOT NULL UNIQUE,
            setting_value TEXT NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ");

    $defaults = [
        'shop_name' => 'CityFurniture',
        'shop_phone' => '',
        'shop_address' => '',
        'shop_logo' => '',
        'currency_symbol' => 'Rp',
        'currency_code' => 'IDR',
        'tax_percent' => '0',
        'number_decimals' => '2',
        'invoice_prefix' => 'INV',
        'invoice_next_number' => '1',
        'invoice_footer' => 'Thank you for your purchase.',
    ];

    $stmt = $conn->prepare("INSERT IGNORE INTO app_settings (setting_key, setting_value) VALUES (?, ?)");
    foreach ($defaults as $k => $v) {
        $stmt->execute([$k, $v]);
    }

    $conn->exec("UPDATE users SET role='admin' WHERE username='admin'");
}

function app_setting(string $key, string $default = ''): string
{
    static $cache = null;
    if (!is_array($cache)) {
        $conn = db();
        $rows = $conn->query('SELECT setting_key, setting_value FROM app_settings')->fetchAll();
        $cache = [];
        foreach ($rows as $row) {
            $cache[$row['setting_key']] = (string) ($row['setting_value'] ?? '');
        }
    }
    return $cache[$key] ?? $default;
}

function set_app_setting(string $key, string $value): void
{
    $conn = db();
    $stmt = $conn->prepare("
        INSERT INTO app_settings (setting_key, setting_value)
        VALUES (?, ?)
        ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
    ");
    $stmt->execute([$key, $value]);
}

function format_money(float $amount): string
{
    $symbol = app_setting('currency_symbol', 'Rp');
    $decimals = (int) app_setting('number_decimals', '2');
    return $symbol . ' ' . number_format($amount, $decimals, '.', ',');
}

function currency_config(): array
{
    return [
        'symbol' => app_setting('currency_symbol', '$'),
        'code' => strtoupper(app_setting('currency_code', 'USD')),
        'decimals' => (int) app_setting('number_decimals', '2'),
    ];
}

function nav_link_class(array $pages): string
{
    $current = basename((string) ($_SERVER['PHP_SELF'] ?? ''));
    $active = in_array($current, $pages, true);
    if ($active) {
        return 'rounded-lg bg-blue-100 px-3 py-2 text-sm font-medium text-blue-700';
    }
    return 'rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-100';
}

function nav_is_active(array $pages): bool
{
    $current = basename((string) ($_SERVER['PHP_SELF'] ?? ''));
    return in_array($current, $pages, true);
}

function current_user_role(): string
{
    if (isset($_SESSION['role'])) {
        return (string) $_SESSION['role'];
    }
    if (!isset($_SESSION['user_id'])) {
        return 'staff';
    }
    $stmt = db()->prepare('SELECT role FROM users WHERE id=?');
    $stmt->execute([(int) $_SESSION['user_id']]);
    $role = (string) (($stmt->fetch()['role'] ?? 'staff'));
    $_SESSION['role'] = $role;
    return $role;
}

function require_admin(): void
{
    if (current_user_role() !== 'admin') {
        flash('error', 'Admin access required.');
        header('Location: index.php');
        exit;
    }
}
