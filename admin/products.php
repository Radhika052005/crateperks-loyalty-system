<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
require_admin();

$err = '';
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? '');
    $sku = strtoupper(trim($_POST['sku'] ?? ''));
    $pts = (int)($_POST['points_per_box'] ?? 0);

    if ($name === '' || $sku === '' || $pts < 1) {
        $err = 'Enter a product name, unique SKU, and positive points value.';
    } else {
        try {
            db()->prepare('INSERT INTO products (name, sku, points_per_box) VALUES (?, ?, ?)')
                ->execute([$name, $sku, $pts]);
            $msg = sprintf('Product "%s" (%s) added with %d pts/box.', $name, $sku, $pts);
        } catch (Throwable $e) {
            $err = 'Could not add product. Ensure the SKU is unique.';
        }
    }
}

$rows = db()->query(
    "SELECT p.*,
            COUNT(pc.id) AS total_codes,
            SUM(CASE WHEN pc.status = 'claimed' THEN 1 ELSE 0 END) AS claimed_codes
     FROM products p
     LEFT JOIN product_codes pc ON pc.product_id = p.id
     GROUP BY p.id
     ORDER BY p.id DESC"
)->fetchAll();

require ROOT_PATH . '/includes/header.php';
?>
<section class="page-hero">
    <div>
        <span class="eyebrow">Catalog Setup</span>
        <h1>Manage Factory Products</h1>
        <p class="muted">Configure packaged goods and how many loyalty points each sealed box awards.</p>
    </div>
</section>

<?php if ($err): ?><p class="alert alert-error"><?= e($err) ?></p><?php endif; ?>
<?php if ($msg): ?><p class="alert alert-success"><?= e($msg) ?></p><?php endif; ?>

<div class="split-grid">
    <section class="panel">
        <h2>Add Product</h2>
        <form method="post">
            <?= csrf_field() ?>
            <label>
                Product name
                <input name="name" required placeholder="e.g. Artisan Spice Tin Set">
            </label>
            <label>
                SKU
                <input name="sku" required placeholder="e.g. CP-SPICE-01">
            </label>
            <label>
                Points per box
                <input type="number" name="points_per_box" min="1" value="50" required>
            </label>
            <button type="submit">Add Product</button>
        </form>
    </section>

    <section class="card">
        <h2>Product Catalog</h2>
        <?php if (!$rows): ?>
            <p class="empty-state">No products added yet. Create your first product on the left.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>SKU</th>
                            <th>Points / Box</th>
                            <th>Codes (Claimed / Total)</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><strong><?= e($r['name']) ?></strong></td>
                            <td><code><?= e($r['sku']) ?></code></td>
                            <td><?= e($r['points_per_box']) ?> pts</td>
                            <td><?= e((int)$r['claimed_codes']) ?> / <?= e((int)$r['total_codes']) ?></td>
                            <td><?= e($r['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
