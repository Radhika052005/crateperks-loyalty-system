<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
require_admin();

$err = '';
$codes = $_SESSION['new_codes'] ?? [];

if (isset($_GET['download']) && $codes) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="crateperks-box-codes.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Box Code', 'Formatted Code']);
    foreach ($codes as $c) {
        fputcsv($out, [$c, format_box_code($c)]);
    }
    fclose($out);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $pid = (int)($_POST['product_id'] ?? 0);
    $qty = (int)($_POST['quantity'] ?? 0);

    $s = db()->prepare('SELECT id FROM products WHERE id = ?');
    $s->execute([$pid]);

    if (!$s->fetch() || $qty < 1 || $qty > 500) {
        $err = 'Select a valid product and enter a batch size between 1 and 500.';
    } else {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $insert = $pdo->prepare("INSERT INTO product_codes (product_id, code_hash, status) VALUES (?, ?, 'unused')");
            $generated = [];
            for ($i = 0; $i < $qty; $i++) {
                $raw = strtoupper(bin2hex(random_bytes(6)));
                $insert->execute([$pid, hash('sha256', $raw)]);
                $generated[] = $raw;
            }
            $pdo->commit();
            $_SESSION['new_codes'] = $generated;
            redirect('admin/codes.php?generated=1');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $err = 'Code generation failed. Please try again.';
        }
    }
}

if (isset($_GET['generated'])) {
    $codes = $_SESSION['new_codes'] ?? [];
}

$products = db()->query('SELECT * FROM products ORDER BY name ASC')->fetchAll();
$inventory = db()->query(
    "SELECT p.name, p.sku,
            COUNT(pc.id) AS total_codes,
            SUM(CASE WHEN pc.status = 'unused' THEN 1 ELSE 0 END) AS unused_codes,
            SUM(CASE WHEN pc.status = 'claimed' THEN 1 ELSE 0 END) AS claimed_codes
     FROM products p
     LEFT JOIN product_codes pc ON pc.product_id = p.id
     GROUP BY p.id
     ORDER BY p.name ASC"
)->fetchAll();

require ROOT_PATH . '/includes/header.php';
?>
<section class="page-hero">
    <div>
        <span class="eyebrow">Packaging Security</span>
        <h1>Generate Box Codes</h1>
        <p class="muted">Codes are generated using cryptographic randomness and stored strictly as SHA-256 hashes. Export and print them before leaving this session.</p>
    </div>
</section>

<?php if ($err): ?><p class="alert alert-error"><?= e($err) ?></p><?php endif; ?>

<div class="split-grid">
    <section class="panel">
        <h2>New Batch</h2>
        <?php if (!$products): ?>
            <p class="empty-state">Add at least one product in <a href="<?= e(url('admin/products.php')) ?>">Manage Products</a> before generating codes.</p>
        <?php else: ?>
            <form method="post">
                <?= csrf_field() ?>
                <label>
                    Product
                    <select name="product_id" required>
                        <?php foreach ($products as $p): ?>
                            <option value="<?= e($p['id']) ?>"><?= e($p['name']) ?> (<?= e($p['sku']) ?> &middot; <?= e($p['points_per_box']) ?> pts)</option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    Batch quantity (1–500)
                    <input type="number" name="quantity" min="1" max="500" value="10" required>
                </label>
                <button type="submit">Generate Secure Codes</button>
            </form>
        <?php endif; ?>
    </section>

    <section class="card">
        <h2>Code Pool by Product</h2>
        <?php if (!$inventory): ?>
            <p class="empty-state">No products configured yet.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Total</th>
                            <th>Unused</th>
                            <th>Claimed</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($inventory as $item): ?>
                        <tr>
                            <td><?= e($item['name']) ?> <small class="muted">(<?= e($item['sku']) ?>)</small></td>
                            <td><?= e((int)$item['total_codes']) ?></td>
                            <td><span class="badge badge-success"><?= e((int)$item['unused_codes']) ?></span></td>
                            <td><span class="badge badge-neutral"><?= e((int)$item['claimed_codes']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php if ($codes): ?>
    <section class="card">
        <div class="section-head">
            <div>
                <h2>Newly Generated Codes (Shown Once)</h2>
                <p class="muted">Download the CSV and insert these codes inside physical product boxes.</p>
            </div>
            <a class="button" href="<?= e(url('admin/codes.php?download=1')) ?>">Download CSV</a>
        </div>
        <div class="code-grid">
            <?php foreach ($codes as $c): ?>
                <div class="code-chip">
                    <code><?= e(format_box_code($c)) ?></code>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
