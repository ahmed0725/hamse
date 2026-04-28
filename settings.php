<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/header.php';

$settings = [
    'shop_name' => app_setting('shop_name', 'CityFurniture'),
    'shop_phone' => app_setting('shop_phone', ''),
    'shop_address' => app_setting('shop_address', ''),
    'shop_logo' => app_setting('shop_logo', ''),
    'currency_symbol' => app_setting('currency_symbol', 'Rp'),
    'currency_code' => app_setting('currency_code', 'IDR'),
    'tax_percent' => app_setting('tax_percent', '0'),
    'number_decimals' => app_setting('number_decimals', '2'),
    'invoice_prefix' => app_setting('invoice_prefix', 'INV'),
    'invoice_next_number' => app_setting('invoice_next_number', '1'),
    'invoice_footer' => app_setting('invoice_footer', 'Thank you for your purchase.'),
];
$users = db()->query('SELECT id, username, full_name, created_at FROM users ORDER BY id ASC')->fetchAll();
?>
<div class="mb-4">
    <h1 class="cf-page-title">Settings</h1>
    <p class="cf-page-subtitle">Manage branding, currency, invoices, and account security.</p>
</div>
<div class="grid gap-4 lg:grid-cols-12">
    <div class="lg:col-span-8">
        <form method="post" action="settings_save.php" enctype="multipart/form-data" class="space-y-4">
            <div class="cf-card"><div class="cf-card-body">
                <h5 class="cf-section-title mb-1">Shop Profile</h5>
                <p class="cf-help mb-3">Business identity shown in navbar, reports, and invoice.</p>
                <div class="grid gap-3 md:grid-cols-2">
                    <div><label class="cf-label">Shop Name</label><input class="cf-input" name="shop_name" value="<?= e($settings['shop_name']) ?>" required></div>
                    <div><label class="cf-label">Phone</label><input class="cf-input" name="shop_phone" value="<?= e($settings['shop_phone']) ?>"></div>
                </div>
                <div class="mt-3"><label class="cf-label">Address</label><input class="cf-input" name="shop_address" value="<?= e($settings['shop_address']) ?>"></div>
            </div></div>

            <div class="cf-card"><div class="cf-card-body">
                <h5 class="cf-section-title mb-1">Branding</h5>
                <p class="cf-help mb-3">Use an image logo to improve professionalism.</p>
                <div class="mt-3">
                    <label class="cf-label">Upload Logo</label>
                    <input type="file" name="shop_logo_file" accept=".png,.jpg,.jpeg,.webp" class="cf-input">
                    <?php if ($settings['shop_logo'] !== ''): ?>
                        <img src="<?= e($settings['shop_logo']) ?>" alt="Current Logo" class="mt-2 h-12 w-12 rounded object-cover">
                    <?php endif; ?>
                </div>
                <div class="mt-3"><label class="cf-label">Logo URL/Path (optional override)</label><input class="cf-input" name="shop_logo" value="<?= e($settings['shop_logo']) ?>"></div>
            </div></div>

            <div class="cf-card"><div class="cf-card-body">
                <h5 class="cf-section-title mb-1">Currency and Tax</h5>
                <p class="cf-help mb-3">Controls amount formatting across pages and reports.</p>
                <div class="grid gap-3 md:grid-cols-4">
                    <div><label class="cf-label">Currency Symbol</label><input class="cf-input" name="currency_symbol" value="<?= e($settings['currency_symbol']) ?>"></div>
                    <div><label class="cf-label">Currency Code</label><input class="cf-input" name="currency_code" value="<?= e($settings['currency_code']) ?>"></div>
                    <div><label class="cf-label">Tax (%)</label><input type="number" step="0.01" min="0" class="cf-input" name="tax_percent" value="<?= e($settings['tax_percent']) ?>"></div>
                    <div><label class="cf-label">Decimals</label><input type="number" min="0" max="4" class="cf-input" name="number_decimals" value="<?= e($settings['number_decimals']) ?>"></div>
                </div>
            </div></div>

            <div class="cf-card"><div class="cf-card-body">
                <h5 class="cf-section-title mb-1">Invoice Settings</h5>
                <p class="cf-help mb-3">Set numbering rules and invoice footer text.</p>
                <div class="grid gap-3 md:grid-cols-2">
                    <div><label class="cf-label">Prefix</label><input class="cf-input" name="invoice_prefix" value="<?= e($settings['invoice_prefix']) ?>"></div>
                    <div><label class="cf-label">Next Number</label><input type="number" min="1" class="cf-input" name="invoice_next_number" value="<?= e($settings['invoice_next_number']) ?>"></div>
                </div>
                <div class="mt-3"><label class="cf-label">Invoice Footer</label><input class="cf-input" name="invoice_footer" value="<?= e($settings['invoice_footer']) ?>"></div>
            </div></div>

            <div class="sticky bottom-0 rounded-lg border border-slate-300 bg-white/95 p-3 backdrop-blur">
                <div class="flex items-center justify-between gap-3">
                    <p class="cf-help">Save to apply these settings across the system.</p>
                    <button class="cf-btn-primary">Save Settings</button>
                </div>
            </div>
        </form>
    </div>

    <div class="lg:col-span-4 space-y-4">
        <div class="cf-card"><div class="cf-card-body">
            <h5 class="cf-section-title mb-1">User Snapshot</h5>
            <p class="cf-help mb-3">Active users who can access this system.</p>
            <div class="cf-table-wrap">
                <table class="cf-table">
                    <thead><tr><th>User</th><th>Name</th></tr></thead>
                    <tbody><?php foreach ($users as $u): ?><tr><td><?= e($u['username']) ?></td><td><?= e($u['full_name']) ?></td></tr><?php endforeach; ?></tbody>
                </table>
            </div>
            <form method="post" action="settings_save.php" class="mt-3 space-y-2 rounded-lg border border-slate-300 bg-slate-50 p-3">
                <input type="hidden" name="action" value="change_password">
                <label class="cf-label">Change My Password</label>
                <input type="password" name="current_password" class="cf-input" placeholder="Current password" required>
                <input type="password" name="new_password" class="cf-input" placeholder="New password" required>
                <button class="cf-btn-primary w-full">Update Password</button>
            </form>
        </div></div>

        <div class="cf-card"><div class="cf-card-body">
            <h5 class="cf-section-title mb-1">Backup / Restore</h5>
            <p class="cf-help mb-3">Export SQL backup for safety before major changes.</p>
            <a class="cf-btn-success w-full" href="settings_save.php?action=backup">Download SQL Backup</a>
            <p class="mt-3 text-xs font-medium text-slate-700">To restore: open phpMyAdmin, select database, Import the downloaded SQL file.</p>
        </div></div>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
