<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
require_login();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CityFurniture</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="assets/tailwind.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
</head>
<body class="cf-page">
<div class="cf-app">
    <aside class="cf-sidebar" id="appSidebar">
        <div class="cf-sidebar-inner">
            <a class="mb-5 flex items-center gap-2 text-lg font-bold text-emerald-300" href="index.php">
                <?php if (app_setting('shop_logo') !== ''): ?>
                    <img src="<?= e(app_setting('shop_logo')) ?>" alt="Logo" class="h-8 w-8 rounded object-cover">
                <?php endif; ?>
                <span><?= e(app_setting('shop_name', 'CityFurniture')) ?></span>
            </a>
            <nav>
                <div class="cf-nav-group">
                    <div class="cf-nav-title">Overview</div>
                    <a class="cf-nav-link <?= nav_is_active(['index.php']) ? 'cf-nav-link-active' : '' ?>" href="index.php"><i class="fa-solid fa-chart-line mr-2"></i>Dashboard</a>
                </div>
                <div class="cf-nav-group">
                    <div class="cf-nav-title">Operations</div>
                    <a class="cf-nav-link <?= nav_is_active(['sales.php']) ? 'cf-nav-link-active' : '' ?>" href="sales.php"><i class="fa-solid fa-cash-register mr-2"></i>Sales</a>
                    <a class="cf-nav-link <?= nav_is_active(['purchases.php']) ? 'cf-nav-link-active' : '' ?>" href="purchases.php"><i class="fa-solid fa-cart-plus mr-2"></i>Purchases</a>
                    <a class="cf-nav-link <?= nav_is_active(['payments.php']) ? 'cf-nav-link-active' : '' ?>" href="payments.php"><i class="fa-solid fa-money-bill-wave mr-2"></i>Payments</a>
                    <a class="cf-nav-link <?= nav_is_active(['expenses.php']) ? 'cf-nav-link-active' : '' ?>" href="expenses.php"><i class="fa-solid fa-receipt mr-2"></i>Expenses</a>
                </div>
                <div class="cf-nav-group">
                    <div class="cf-nav-title">Master Data</div>
                    <a class="cf-nav-link <?= nav_is_active(['products.php']) ? 'cf-nav-link-active' : '' ?>" href="products.php"><i class="fa-solid fa-boxes-stacked mr-2"></i>Products</a>
                    <a class="cf-nav-link <?= nav_is_active(['customers.php']) ? 'cf-nav-link-active' : '' ?>" href="customers.php"><i class="fa-solid fa-users mr-2"></i>Customers</a>
                    <a class="cf-nav-link <?= nav_is_active(['suppliers.php']) ? 'cf-nav-link-active' : '' ?>" href="suppliers.php"><i class="fa-solid fa-truck-field mr-2"></i>Suppliers</a>
                </div>
                <div class="cf-nav-group">
                    <div class="cf-nav-title">Insights</div>
                    <a class="cf-nav-link <?= nav_is_active(['reports.php']) ? 'cf-nav-link-active' : '' ?>" href="reports.php"><i class="fa-solid fa-chart-pie mr-2"></i>Reports</a>
                </div>
                <div class="cf-nav-group">
                    <div class="cf-nav-title">Administration</div>
                    <a class="cf-nav-link <?= nav_is_active(['settings.php']) ? 'cf-nav-link-active' : '' ?>" href="settings.php"><i class="fa-solid fa-gear mr-2"></i>Settings</a>
                    <a class="cf-nav-link <?= nav_is_active(['users.php']) ? 'cf-nav-link-active' : '' ?>" href="users.php"><i class="fa-solid fa-user-shield mr-2"></i>Users</a>
                    <a class="cf-nav-link <?= nav_is_active(['profile.php']) ? 'cf-nav-link-active' : '' ?>" href="profile.php"><i class="fa-solid fa-user mr-2"></i>Profile</a>
                </div>
            </nav>
            <div class="mt-6 border-t border-slate-700 pt-3">
                <div class="text-sm text-slate-300"><?= e(current_user_name()) ?></div>
                <a href="logout.php" class="mt-2 inline-flex w-full items-center justify-center rounded-lg border border-slate-600 px-3 py-1.5 text-sm text-slate-100 hover:bg-slate-800">Logout</a>
            </div>
        </div>
    </aside>
    <div class="cf-main">
        <header class="border-b border-slate-200 bg-white hidden md:block">
            <div class="cf-container py-3 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <button id="sidebarToggle" class="cf-btn-outline !px-3 !py-1.5" type="button"><i class="fa-solid fa-bars"></i></button>
                    <div class="relative">
                        <input id="globalSearch" type="text" class="cf-input !w-64" placeholder="Search pages...">
                    </div>
                </div>
                <div class="dropdown">
                    <button class="cf-btn-outline dropdown-toggle !px-3 !py-1.5" data-bs-toggle="dropdown" type="button">
                        <i class="fa-solid fa-circle-user mr-1"></i><?= e(current_user_name()) ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="profile.php">Profile</a></li>
                        <li><a class="dropdown-item" href="settings.php">Settings</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                    </ul>
                </div>
            </div>
        </header>
        <header class="cf-topbar md:hidden">
            <div class="cf-topbar-inner">
                <a class="flex items-center gap-2 text-lg font-bold text-emerald-700" href="index.php">
                    <?php if (app_setting('shop_logo') !== ''): ?>
                        <img src="<?= e(app_setting('shop_logo')) ?>" alt="Logo" class="h-8 w-8 rounded object-cover">
                    <?php endif; ?>
                    <span><?= e(app_setting('shop_name', 'CityFurniture')) ?></span>
                </a>
                <button id="menuToggle" type="button" class="cf-btn-outline">Menu</button>
            </div>
        </header>
        <div id="mobileMenu" class="hidden border-b border-slate-200 bg-white py-3 md:hidden">
            <div class="cf-container">
            <div class="grid gap-1">
                <a class="rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-100" href="index.php">Dashboard</a>
                <div class="my-1 px-3 text-xs uppercase tracking-wide text-slate-400">Operations</div>
                <a class="rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-100" href="sales.php">Sales</a>
                <a class="rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-100" href="purchases.php">Purchases</a>
                <a class="rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-100" href="payments.php">Payments</a>
                <a class="rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-100" href="expenses.php">Expenses</a>
                <div class="my-1 px-3 text-xs uppercase tracking-wide text-slate-400">Master Data</div>
                <a class="rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-100" href="products.php">Products</a>
                <a class="rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-100" href="customers.php">Customers</a>
                <a class="rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-100" href="suppliers.php">Suppliers</a>
                <a class="rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-100" href="reports.php">Reports</a>
                <div class="my-1 px-3 text-xs uppercase tracking-wide text-slate-400">Administration</div>
                <a class="rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-100" href="settings.php">Settings</a>
                <a class="rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-100" href="users.php">Users</a>
                <a class="rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-100" href="profile.php">Profile</a>
                <div class="mt-2 flex items-center justify-between border-t border-slate-200 pt-2">
                    <span class="text-sm text-slate-600"><?= e(current_user_name()) ?></span>
                    <a href="logout.php" class="cf-btn-outline !px-3 !py-1.5">Logout</a>
                </div>
            </div>
            </div>
        </div>
<main class="cf-container">
    <?php if ($ok = flash('ok')): ?>
        <div class="cf-alert-ok"><?= e($ok) ?></div>
    <?php endif; ?>
    <?php if ($error = flash('error')): ?>
        <div class="cf-alert-error"><?= e($error) ?></div>
    <?php endif; ?>
