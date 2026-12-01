<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

$currentScript = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$navActive = static function (string $needle) use ($currentScript): string {
    return str_contains($currentScript, $needle) ? ' class="is-active"' : '';
};
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(APP_NAME) ?> · Factory Box Loyalty Portal</title>
    <link rel="stylesheet" href="<?= e(url('assets/style.css')) ?>">
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <a class="brand" href="<?= e(url('index.php')) ?>">
            <span class="brand-mark" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/>
                    <path d="m3.3 7 8.7 5 8.7-5"/>
                    <path d="M12 22V12"/>
                </svg>
            </span>
            <span class="brand-text">
                <strong><?= e(APP_NAME) ?></strong>
                <small>Factory Loyalty</small>
            </span>
        </a>

        <nav class="topnav" aria-label="Main navigation">
            <?php if (is_logged_in()): ?>
                <?php if (is_admin()): ?>
                    <a<?= $navActive('/admin/index.php') ?> href="<?= e(url('admin/index.php')) ?>">Overview</a>
                    <a<?= $navActive('/admin/products.php') ?> href="<?= e(url('admin/products.php')) ?>">Products</a>
                    <a<?= $navActive('/admin/codes.php') ?> href="<?= e(url('admin/codes.php')) ?>">Box Codes</a>
                    <a<?= $navActive('/admin/rewards.php') ?> href="<?= e(url('admin/rewards.php')) ?>">Rewards</a>
                    <a<?= $navActive('/admin/customers.php') ?> href="<?= e(url('admin/customers.php')) ?>">Customers</a>
                <?php else: ?>
                    <a<?= $navActive('/customer/dashboard.php') ?> href="<?= e(url('customer/dashboard.php')) ?>">Dashboard</a>
                    <a<?= $navActive('/customer/claim.php') ?> href="<?= e(url('customer/claim.php')) ?>">Claim Code</a>
                    <a<?= $navActive('/customer/rewards.php') ?> href="<?= e(url('customer/rewards.php')) ?>">Rewards</a>
                <?php endif; ?>
                <span class="nav-user">
                    <span class="role-pill"><?= is_admin() ? 'Owner' : 'Member' ?></span>
                    <a class="logout-link" href="<?= e(url('auth/logout.php')) ?>">Sign Out</a>
                </span>
            <?php else: ?>
                <a<?= $navActive('/auth/login.php') ?> href="<?= e(url('auth/login.php')) ?>">Sign In</a>
                <a class="nav-cta" href="<?= e(url('auth/register.php')) ?>">Join Program</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="container">
