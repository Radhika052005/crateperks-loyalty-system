<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
require_admin();

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $targetId = (int)($_POST['user_id'] ?? 0);
    $newStatus = ($_POST['status'] ?? '') === 'blocked' ? 'blocked' : 'active';
    if ($targetId > 0) {
        $upd = db()->prepare("UPDATE users SET status = ? WHERE id = ? AND role = 'customer'");
        $upd->execute([$newStatus, $targetId]);
        $msg = $newStatus === 'blocked'
            ? 'Customer account suspended for review.'
            : 'Customer account reactivated.';
    }
}

$sql = "SELECT u.id, u.name, u.email, u.status, u.created_at,
               COALESCE((SELECT SUM(l.points_change) FROM points_ledger l WHERE l.user_id = u.id), 0) AS balance,
               (SELECT COUNT(*) FROM claims c WHERE c.user_id = u.id) AS claims,
               (SELECT COUNT(*) FROM redemptions rd WHERE rd.user_id = u.id) AS redemptions
        FROM users u
        WHERE u.role = 'customer'
        ORDER BY u.id DESC";
$rows = db()->query($sql)->fetchAll();

require ROOT_PATH . '/includes/header.php';
?>
<section class="page-hero">
    <div>
        <span class="eyebrow">Customer Monitoring</span>
        <h1>Registered Loyalty Members</h1>
        <p class="muted">Inspect point balances, claimed boxes, redemptions, and suspend suspicious accounts.</p>
    </div>
</section>

<?php if ($msg): ?><p class="alert alert-success"><?= e($msg) ?></p><?php endif; ?>

<section class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Email</th>
                    <th>Status</th>
                    <th>Points</th>
                    <th>Boxes Claimed</th>
                    <th>Redemptions</th>
                    <th>Joined</th>
                    <th>Control</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <?php $isBlocked = $r['status'] === 'blocked'; ?>
                <tr>
                    <td><strong><?= e($r['name']) ?></strong></td>
                    <td><?= e($r['email']) ?></td>
                    <td>
                        <span class="badge <?= $isBlocked ? 'badge-danger' : 'badge-success' ?>">
                            <?= e(ucfirst($r['status'])) ?>
                        </span>
                    </td>
                    <td><?= e($r['balance']) ?> pts</td>
                    <td><?= e($r['claims']) ?></td>
                    <td><?= e($r['redemptions']) ?></td>
                    <td><?= e($r['created_at']) ?></td>
                    <td>
                        <form method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="user_id" value="<?= e($r['id']) ?>">
                            <input type="hidden" name="status" value="<?= $isBlocked ? 'active' : 'blocked' ?>">
                            <button type="submit" class="button-sm <?= $isBlocked ? '' : 'button-danger' ?>">
                                <?= $isBlocked ? 'Unblock' : 'Block' ?>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
                <tr><td colspan="8" class="empty-state">No customers have registered yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
