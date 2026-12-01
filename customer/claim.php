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
    $code = normalize_box_code((string)($_POST['code'] ?? ''));

    if (!rate_limit('claim', $uid, 8, 10)) {
        $err = 'Too many claim attempts in a short period. Please wait 10 minutes before trying again.';
    } elseif (!is_valid_box_code_format($code)) {
        $err = 'Enter a valid 12-character hexadecimal box code (e.g., 7CEB-1643-A952 or 7CEB1643A952).';
    } else {
        $pdo = db();
        try {
            $pdo->beginTransaction();

            $s = $pdo->prepare('SELECT id, product_id, status FROM product_codes WHERE code_hash = ? FOR UPDATE');
            $s->execute([hash('sha256', $code)]);
            $codeRow = $s->fetch();

            if (!$codeRow || $codeRow['status'] !== 'unused') {
                $pdo->rollBack();
                $err = 'This box code is invalid or has already been claimed.';
            } else {
                $p = $pdo->prepare('SELECT id, name, points_per_box FROM products WHERE id = ?');
                $p->execute([$codeRow['product_id']]);
                $product = $p->fetch();

                if (!$product) {
                    $pdo->rollBack();
                    $err = 'The product linked to this code could not be found.';
                } else {
                    $points = (int)$product['points_per_box'];

                    $upd = $pdo->prepare("UPDATE product_codes SET status = 'claimed', claimed_at = NOW(), claimed_by = ? WHERE id = ? AND status = 'unused'");
                    $upd->execute([$uid, $codeRow['id']]);
                    if ($upd->rowCount() !== 1) {
                        throw new RuntimeException('Code status changed concurrently.');
                    }

                    $pdo->prepare('INSERT INTO claims (user_id, product_id, product_code_id, points_awarded) VALUES (?, ?, ?, ?)')
                        ->execute([$uid, $product['id'], $codeRow['id'], $points]);

                    $pdo->prepare('INSERT INTO points_ledger (user_id, points_change, description) VALUES (?, ?, ?)')
                        ->execute([$uid, $points, 'Box claim: ' . $product['name']]);

                    $pdo->commit();
                    $msg = sprintf('Verified! %s added %d points to your balance.', $product['name'], $points);
                }
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Claim error: ' . $e->getMessage());
            $err = 'Unable to verify this code right now. Please try again.';
        }
    }
}

$balance = points_balance($uid);
require ROOT_PATH . '/includes/header.php';
?>
<section class="page-hero">
    <div>
        <span class="eyebrow">Proof of Purchase</span>
        <h1>Claim a Factory Box Code</h1>
        <p class="muted">Enter the 12-character security code printed inside your sealed CratePerks packaging.</p>
    </div>
    <div class="balance-pill">Current Balance: <strong><?= e($balance) ?> pts</strong></div>
</section>

<div class="split-grid">
    <section class="panel">
        <h2>Enter Box Code</h2>
        <?php if ($msg): ?>
            <p class="alert alert-success"><?= e($msg) ?></p>
        <?php endif; ?>
        <?php if ($err): ?>
            <p class="alert alert-error"><?= e($err) ?></p>
        <?php endif; ?>

        <form method="post">
            <?= csrf_field() ?>
            <label>
                12-character box code
                <input
                    name="code"
                    maxlength="14"
                    minlength="12"
                    pattern="[A-Fa-f0-9\-\s]{12,14}"
                    required
                    placeholder="e.g. 7CEB-1643-A952"
                    class="code-input"
                >
            </label>
            <button type="submit">Verify &amp; Claim Points</button>
        </form>
    </section>

    <aside class="card info-card">
        <h3>How Verification Works</h3>
        <ul class="info-list">
            <li><strong>One-Time Use:</strong> Each code is permanently marked as claimed on first verification.</li>
            <li><strong>Hash-Only Storage:</strong> Raw codes are never saved in the database; only SHA-256 digests are compared.</li>
            <li><strong>Format Tip:</strong> Hyphens are optional—you can type <code>7CEB1643A952</code> or <code>7CEB-1643-A952</code>.</li>
            <li><strong>Abuse Guard:</strong> Up to 8 claim attempts per 10-minute window are permitted per account.</li>
        </ul>
    </aside>
</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
