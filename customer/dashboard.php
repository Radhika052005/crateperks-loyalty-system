<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
require_login();
if (is_admin()) {
    redirect('admin/index.php');
}

$uid = (int)$_SESSION['user_id'];
$balance = points_balance($uid);

$s = db()->prepare('SELECT COUNT(*) FROM claims WHERE user_id = ?');
$s->execute([$uid]);
$claimsCount = (int)$s->fetchColumn();

$s = db()->prepare('SELECT COUNT(*) FROM redemptions WHERE user_id = ?');
$s->execute([$uid]);
$redemptionsCount = (int)$s->fetchColumn();

$s = db()->prepare(
    'SELECT c.points_awarded, p.name AS product_name, p.sku, c.created_at
     FROM claims c
     JOIN products p ON p.id = c.product_id
     WHERE c.user_id = ?
     ORDER BY c.id DESC
     LIMIT 6'
);
$s->execute([$uid]);
$recentClaims = $s->fetchAll();

$s = db()->prepare(
    'SELECT points_change, description, created_at
     FROM points_ledger
     WHERE user_id = ?
     ORDER BY id DESC
     LIMIT 8'
);
$s->execute([$uid]);
$ledger = $s->fetchAll();

require ROOT_PATH . '/includes/header.php';
?>
<section class="page-hero">
    <div>
        <span class="eyebrow">Member Dashboard</span>
        <h1>Welcome back, <?= e($_SESSION['user_name']) ?></h1>
        <p class="muted">Track your verified factory box purchases, points balance, and reward redemptions.</p>
    </div>
    <div class="hero-actions">
        <a class="button" href="<?= e(url('customer/claim.php')) ?>">Claim a Box Code</a>
        <a class="button button-secondary" href="<?= e(url('customer/rewards.php')) ?>">Browse Rewards</a>
    </div>
</section>

<section class="stats">
    <div class="stat stat-highlight">
        <span>Available Points</span>
        <strong><?= e($balance) ?></strong>
    </div>
    <div class="stat">
        <span>Verified Boxes Claimed</span>
        <strong><?= e($claimsCount) ?></strong>
    </div>
    <div class="stat">
        <span>Rewards Redeemed</span>
        <strong><?= e($redemptionsCount) ?></strong>
    </div>
</section>

<div class="split-grid">
    <section class="card">
        <div class="section-head">
            <h2>Recent Box Claims</h2>
            <a class="text-link" href="<?= e(url('customer/claim.php')) ?>">+ Claim new box</a>
        </div>
        <?php if (!$recentClaims): ?>
            <p class="empty-state">No boxes claimed yet. Open a CratePerks box and <a href="<?= e(url('customer/claim.php')) ?>">enter your first code</a>.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>SKU</th>
                            <th>Points</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($recentClaims as $row): ?>
                        <tr>
                            <td><?= e($row['product_name']) ?></td>
                            <td><code><?= e($row['sku']) ?></code></td>
                            <td><span class="badge badge-success">+<?= e($row['points_awarded']) ?></span></td>
                            <td><?= e($row['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="card">
        <div class="section-head">
            <h2>Points Ledger</h2>
            <a class="text-link" href="<?= e(url('customer/rewards.php')) ?>">Spend points</a>
        </div>
        <?php if (!$ledger): ?>
            <p class="empty-state">Your points ledger is empty. Claim a product code to start earning.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Activity</th>
                            <th>Change</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($ledger as $entry): ?>
                        <?php $delta = (int)$entry['points_change']; ?>
                        <tr>
                            <td><?= e($entry['description']) ?></td>
                            <td>
                                <span class="badge <?= $delta >= 0 ? 'badge-success' : 'badge-warn' ?>">
                                    <?= $delta >= 0 ? '+' . $delta : (string)$delta ?>
                                </span>
                            </td>
                            <td><?= e($entry['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
