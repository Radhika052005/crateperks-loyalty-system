<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
require_login();
if (is_admin()) {
    redirect('admin/index.php');
}

$uid = (int)$_SESSION['user_id'];
$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $rid = (int)($_POST['reward_id'] ?? 0);
    $pdo = db();

    try {
        $pdo->beginTransaction();

        $lock = $pdo->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE');
        $lock->execute([$uid]);

        $s = $pdo->prepare('SELECT * FROM rewards WHERE id = ? FOR UPDATE');
        $s->execute([$rid]);
        $reward = $s->fetch();

        $balance = points_balance($uid, $pdo);

        if (!$reward || (int)$reward['stock'] < 1 || $balance < (int)$reward['points_cost']) {
            $pdo->rollBack();
            $err = 'Insufficient points or this reward is currently out of stock.';
        } else {
            $cost = (int)$reward['points_cost'];

            $pdo->prepare('INSERT INTO redemptions (user_id, reward_id, points_spent) VALUES (?, ?, ?)')
                ->execute([$uid, $rid, $cost]);

            $pdo->prepare('INSERT INTO points_ledger (user_id, points_change, description) VALUES (?, ?, ?)')
                ->execute([$uid, -$cost, 'Redeemed: ' . $reward['name']]);

            $upd = $pdo->prepare('UPDATE rewards SET stock = stock - 1 WHERE id = ? AND stock > 0');
            $upd->execute([$rid]);
            if ($upd->rowCount() !== 1) {
                throw new RuntimeException('Reward stock changed during redemption.');
            }

            $pdo->commit();
            $msg = sprintf('Redeemed "%s" for %d points! Factory staff will fulfill your reward.', $reward['name'], $cost);
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Redemption error: ' . $e->getMessage());
        $err = 'Unable to complete redemption right now. Please try again.';
    }
}

$rewards = db()->query('SELECT * FROM rewards ORDER BY points_cost ASC')->fetchAll();
$balance = points_balance($uid);

$s = db()->prepare(
    'SELECT r.name AS reward_name, rd.points_spent, rd.created_at
     FROM redemptions rd
     JOIN rewards r ON r.id = rd.reward_id
     WHERE rd.user_id = ?
     ORDER BY rd.id DESC
     LIMIT 6'
);
$s->execute([$uid]);
$myRedemptions = $s->fetchAll();

require ROOT_PATH . '/includes/header.php';
?>
<section class="page-hero">
    <div>
        <span class="eyebrow">Rewards Catalog</span>
        <h1>Redeem Your Loyalty Points</h1>
        <p class="muted">Select an available factory perk below. Points are deducted atomically from your ledger.</p>
    </div>
    <div class="balance-pill">Available Balance: <strong><?= e($balance) ?> pts</strong></div>
</section>

<?php if ($msg): ?>
    <p class="alert alert-success"><?= e($msg) ?></p>
<?php endif; ?>
<?php if ($err): ?>
    <p class="alert alert-error"><?= e($err) ?></p>
<?php endif; ?>

<?php if (!$rewards): ?>
    <div class="card"><p class="empty-state">No rewards have been published by the factory yet. Check back soon.</p></div>
<?php else: ?>
    <div class="cards">
        <?php foreach ($rewards as $r): ?>
            <?php
            $stock = (int)$r['stock'];
            $cost = (int)$r['points_cost'];
            $outOfStock = $stock < 1;
            $cantAfford = $balance < $cost;
            $disabled = $outOfStock || $cantAfford;
            ?>
            <article class="card reward-card">
                <div class="reward-top">
                    <h3><?= e($r['name']) ?></h3>
                    <?php if ($outOfStock): ?>
                        <span class="badge badge-danger">Out of Stock</span>
                    <?php elseif ($stock <= 5): ?>
                        <span class="badge badge-warn"><?= e($stock) ?> left</span>
                    <?php else: ?>
                        <span class="badge badge-success"><?= e($stock) ?> in stock</span>
                    <?php endif; ?>
                </div>
                <p class="reward-desc"><?= e($r['description'] ?: 'Official CratePerks factory loyalty reward.') ?></p>
                <div class="reward-footer">
                    <strong class="cost"><?= e($cost) ?> <span>pts</span></strong>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="reward_id" value="<?= e($r['id']) ?>">
                        <button type="submit" <?= $disabled ? 'disabled' : '' ?>>
                            <?php if ($outOfStock): ?>
                                Unavailable
                            <?php elseif ($cantAfford): ?>
                                Need <?= e($cost - $balance) ?> more
                            <?php else: ?>
                                Redeem Reward
                            <?php endif; ?>
                        </button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<section class="card">
    <h2>Your Redemption History</h2>
    <?php if (!$myRedemptions): ?>
        <p class="empty-state">You have not redeemed any rewards yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Reward</th>
                        <th>Points Spent</th>
                        <th>Redeemed On</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($myRedemptions as $item): ?>
                    <tr>
                        <td><?= e($item['reward_name']) ?></td>
                        <td><span class="badge badge-warn">-<?= e($item['points_spent']) ?> pts</span></td>
                        <td><?= e($item['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
