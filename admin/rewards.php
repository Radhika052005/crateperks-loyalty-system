<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
require_admin();

$err = '';
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? 'create';

    if ($action === 'restock') {
        $rid = (int)($_POST['reward_id'] ?? 0);
        $addStock = (int)($_POST['add_stock'] ?? 0);
        if ($rid < 1 || $addStock < 1) {
            $err = 'Enter a valid positive restock quantity.';
        } else {
            $upd = db()->prepare('UPDATE rewards SET stock = stock + ? WHERE id = ?');
            $upd->execute([$addStock, $rid]);
            $msg = 'Reward stock updated.';
        }
    } else {
        $name = trim($_POST['name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $cost = (int)($_POST['points_cost'] ?? 0);
        $stock = (int)($_POST['stock'] ?? 0);

        if ($name === '' || $cost < 1 || $stock < 0) {
            $err = 'Enter a reward name, positive points cost, and non-negative initial stock.';
        } else {
            db()->prepare('INSERT INTO rewards (name, description, points_cost, stock) VALUES (?, ?, ?, ?)')
                ->execute([$name, $desc, $cost, $stock]);
            $msg = sprintf('Reward "%s" added to the catalog.', $name);
        }
    }
}

$rows = db()->query(
    'SELECT r.*, COUNT(rd.id) AS total_redeemed
     FROM rewards r
     LEFT JOIN redemptions rd ON rd.reward_id = r.id
     GROUP BY r.id
     ORDER BY r.points_cost ASC'
)->fetchAll();

require ROOT_PATH . '/includes/header.php';
?>
<section class="page-hero">
    <div>
        <span class="eyebrow">Perk Inventory</span>
        <h1>Manage Loyalty Rewards</h1>
        <p class="muted">Create redeemable items, track redemptions, and restock available inventory.</p>
    </div>
</section>

<?php if ($err): ?><p class="alert alert-error"><?= e($err) ?></p><?php endif; ?>
<?php if ($msg): ?><p class="alert alert-success"><?= e($msg) ?></p><?php endif; ?>

<div class="split-grid">
    <section class="panel">
        <h2>Add Reward</h2>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <label>
                Reward name
                <input name="name" required placeholder="e.g. Insulated Steel Flask">
            </label>
            <label>
                Description
                <input name="description" placeholder="e.g. 750ml matte emerald factory gift bottle">
            </label>
            <label>
                Points cost
                <input type="number" name="points_cost" min="1" value="250" required>
            </label>
            <label>
                Initial stock
                <input type="number" name="stock" min="0" value="20" required>
            </label>
            <button type="submit">Add Reward</button>
        </form>
    </section>

    <section class="card">
        <h2>Active Rewards</h2>
        <?php if (!$rows): ?>
            <p class="empty-state">No rewards configured yet.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Reward</th>
                            <th>Cost</th>
                            <th>Stock</th>
                            <th>Redeemed</th>
                            <th>Restock</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td>
                                <strong><?= e($r['name']) ?></strong>
                                <?php if (!empty($r['description'])): ?>
                                    <br><small class="muted"><?= e($r['description']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?= e($r['points_cost']) ?> pts</td>
                            <td>
                                <span class="badge <?= (int)$r['stock'] > 0 ? 'badge-success' : 'badge-danger' ?>">
                                    <?= e($r['stock']) ?>
                                </span>
                            </td>
                            <td><?= e((int)$r['total_redeemed']) ?></td>
                            <td>
                                <form method="post" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="restock">
                                    <input type="hidden" name="reward_id" value="<?= e($r['id']) ?>">
                                    <input type="number" name="add_stock" min="1" max="1000" value="5" aria-label="Add stock quantity">
                                    <button type="submit" class="button-sm">+ Add</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
