<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$action = (string) ($_REQUEST['action'] ?? 'save');

if ($action === 'backup') {
    $dbName = DB_NAME;
    $filename = 'cityfurniture-backup-' . date('Ymd-His') . '.sql';
    header('Content-Type: application/sql');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $tables = db()->query('SHOW TABLES')->fetchAll(PDO::FETCH_NUM);
    echo "SET FOREIGN_KEY_CHECKS=0;\n\n";
    foreach ($tables as $row) {
        $table = $row[0];
        $create = db()->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM);
        echo "DROP TABLE IF EXISTS `$table`;\n";
        echo $create[1] . ";\n\n";
        $data = db()->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($data as $d) {
            $cols = array_map(static fn($c) => "`$c`", array_keys($d));
            $vals = array_map(static fn($v) => $v === null ? 'NULL' : db()->quote((string) $v), array_values($d));
            echo "INSERT INTO `$table` (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ");\n";
        }
        echo "\n";
    }
    echo "SET FOREIGN_KEY_CHECKS=1;\n";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: settings.php');
    exit;
}

if ($action === 'change_password') {
    $current = (string) ($_POST['current_password'] ?? '');
    $new = (string) ($_POST['new_password'] ?? '');
    if (strlen($new) < 6) {
        flash('error', 'New password must be at least 6 characters.');
        header('Location: settings.php');
        exit;
    }
    $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
    $stmt->execute([(int) $_SESSION['user_id']]);
    $row = $stmt->fetch();
    if (!$row || !password_verify($current, (string) $row['password_hash'])) {
        flash('error', 'Current password is incorrect.');
        header('Location: settings.php');
        exit;
    }
    db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
        ->execute([password_hash($new, PASSWORD_DEFAULT), (int) $_SESSION['user_id']]);
    flash('ok', 'Password updated.');
    header('Location: settings.php');
    exit;
}

$keys = [
    'shop_name', 'shop_phone', 'shop_address', 'shop_logo',
    'currency_symbol', 'currency_code', 'tax_percent', 'number_decimals',
    'invoice_prefix', 'invoice_next_number', 'invoice_footer',
];
foreach ($keys as $key) {
    $value = trim((string) ($_POST[$key] ?? ''));
    if ($key === 'invoice_next_number') {
        $value = (string) max(1, (int) $value);
    }
    if ($key === 'number_decimals') {
        $value = (string) min(4, max(0, (int) $value));
    }
    if ($key === 'tax_percent') {
        $value = (string) max(0, (float) $value);
    }
    set_app_setting($key, $value);
}

if (isset($_FILES['shop_logo_file']) && (int) ($_FILES['shop_logo_file']['error'] ?? 4) !== 4) {
    $file = $_FILES['shop_logo_file'];
    if ((int) $file['error'] === 0) {
        $allowed = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
        $tmp = (string) $file['tmp_name'];
        $mime = mime_content_type($tmp) ?: '';
        if (!isset($allowed[$mime])) {
            flash('error', 'Invalid logo format. Use PNG, JPG, or WEBP.');
            header('Location: settings.php');
            exit;
        }
        $uploadDir = __DIR__ . '/uploads';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }
        $filename = 'logo-' . date('YmdHis') . '.' . $allowed[$mime];
        $target = $uploadDir . '/' . $filename;
        if (!move_uploaded_file($tmp, $target)) {
            flash('error', 'Failed to upload logo.');
            header('Location: settings.php');
            exit;
        }
        set_app_setting('shop_logo', 'uploads/' . $filename);
    }
}

flash('ok', 'Settings saved.');
header('Location: settings.php');
exit;
