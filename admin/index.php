<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
require_admin();

$pdo = db();
$stats = [
    'customers' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn(),
    'products' => (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),
    'unused_codes' => (int)$pdo->query("SELECT COUNT(*) FROM product_codes WHERE status = 'unused'")->fetchColumn(),
    'claims' => (int)$pdo->query('SELECT COUNT(*) FROM claims')->fetchColumn(),
    'redemptions' => (int)$pdo->query('SELECT COUNT(*) FROM redemptions')->fetchColumn(),
];

$recentClaims = $pdo->query(
    'SELECT u.name AS customer_name, p.name AS product_name, c.points_awarded, c.created_at
     FROM claims c
     JOIN users u ON u.id = c.user_id
     JOIN products p ON p.id = c.product_id
     ORDER BY c.id DESC
     LIMIT 6'
)->fetchAll();

$recentRedemptions = $pdo->query(
    'SELECT u.name AS customer_name, r.name AS reward_name, rd.points_spent, rd.created_at
     FROM redemptions rd
     JOIN users u ON u.id = rd.user_id
     JOIN rewards r ON r.id = rd.reward_id
     ORDER BY rd.id DESC
     LIMIT 6'
)->fetchAll();

require ROOT_PATH . '/includes/header.php';
?>
<section class="page-hero">
    <div>
        <span class="eyebrow">Factory Owner Console</span>
        <h1>CratePerks Operations Overview</h1>
        <p class="muted">Welcome, <?= e($_SESSION['user_name']) ?>. Monitor box code claims, reward stock, and customer loyalty.</p>
    </div>
    <div class="hero-actions">
        <a class="button" href="<?= e(url('admin/codes.php')) ?>">Generate Box Codes</a>
    </div>
</section>

<section class="stats">
    <div class="stat">
        <span>Customers</span>
        <strong><?= e($stats['customers']) ?></strong>
    </div>
    <div class="stat">
        <span>Products</span>
        <strong><?= e($stats['products']) ?></strong>
    </div>
    <div class="stat">
        <span>Unused Box Codes</span>
        <strong><?= e($stats['unused_codes']) ?></strong>
    </div>
    <div class="stat stat-highlight">
        <span>Verified Claims</span>
        <strong><?= e($stats['claims']) ?></strong>
    </div>
    <div class="stat">
        <span>Redemptions</span>
        <strong><?= e($stats['redemptions']) ?></strong>
    </div>
</section>

<h2>Management Modules</h2>
<div class="cards action-cards">
    <a class="card action-card" href="<?= e(url('admin/products.php')) ?>">
        <h3>Manage Products</h3>
        <p>Define factory SKUs and set points awarded per sealed box.</p>
    </a>
    <a class="card action-card" href="<?= e(url('admin/codes.php')) ?>">
        <h3>Generate Box Codes</h3>
        <p>Create SHA-256 protected batches and download printable CSV sheets.</p>
    </a>
    <a class="card action-card" href="<?= e(url('admin/rewards.php')) ?>">
        <h3>Manage Rewards</h3>
        <p>Add loyalty perks, set point costs, and restock inventory.</p>
    </a>
    <a class="card action-card" href="<?= e(url('admin/customers.php')) ?>">
        <h3>Monitor Customers</h3>
        <p>Inspect customer balances, claim counts, and account status.</p>
    </a>
</div>

<div class="split-grid">
    <section class="card">
        <div class="section-head">
            <h2>Latest Box Claims</h2>
            <a class="text-link" href="<?= e(url('admin/customers.php')) ?>">All customers</a>
        </div>
        <?php if (!$recentClaims): ?>
            <p class="empty-state">No box codes have been claimed yet.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Product</th>
                            <th>Points</th>
                            <th>Time</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($recentClaims as $c): ?>
                        <tr>
                            <td><?= e($c['customer_name']) ?></td>
                            <td><?= e($c['product_name']) ?></td>
                            <td><span class="badge badge-success">+<?= e($c['points_awarded']) ?></span></td>
                            <td><?= e($c['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="card">
        <div class="section-head">
            <h2>Latest Redemptions</h2>
            <a class="text-link" href="<?= e(url('admin/rewards.php')) ?>">Reward stock</a>
        </div>
        <?php if (!$recentRedemptions): ?>
            <p class="empty-state">No rewards have been redeemed yet.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Reward</th>
                            <th>Spent</th>
                            <th>Time</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($recentRedemptions as $rd): ?>
                        <tr>
                            <td><?= e($rd['customer_name']) ?></td>
                            <td><?= e($rd['reward_name']) ?></td>
                            <td><span class="badge badge-warn">-<?= e($rd['points_spent']) ?></span></td>
                            <td><?= e($rd['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
