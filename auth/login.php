<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
require_guest();

$error = flash('error') ?? '';
$success = flash('success') ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!rate_limit('login', 0, 10, 10)) {
        $error = 'Too many sign-in attempts. Please wait a few minutes and try again.';
    } else {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $pass = $_POST['password'] ?? '';

        $s = db()->prepare('SELECT id, name, email, password_hash, role, status FROM users WHERE email = ? LIMIT 1');
        $s->execute([$email]);
        $user = $s->fetch();

        if ($user && password_verify($pass, $user['password_hash'])) {
            if ($user['status'] !== 'active') {
                $error = 'This account has been suspended by the factory administrator.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['role'] = $user['role'];
                redirect($user['role'] === 'admin' ? 'admin/index.php' : 'customer/dashboard.php');
            }
        } else {
            $error = 'Invalid email or password.';
        }
    }
}

require ROOT_PATH . '/includes/header.php';
?>
<section class="auth-layout">
    <div class="auth-showcase">
        <span class="eyebrow">Factory Box Rewards</span>
        <h1>Turn every sealed CratePerks box into real perks.</h1>
        <p class="lead">Purchased one of our packaged goods? Scratch or locate the 12-character verification code printed inside your box to collect loyalty points and unlock curated rewards.</p>
        <ul class="perk-steps">
            <li><strong>1. Verify Purchase</strong><span>Enter the unique code printed inside your sealed factory carton.</span></li>
            <li><strong>2. Earn Points</strong><span>Points are credited atomically to your personal loyalty ledger.</span></li>
            <li><strong>3. Redeem Rewards</strong><span>Exchange points for gift kits, vouchers, and factory merchandise.</span></li>
        </ul>
    </div>

    <div class="panel auth-card">
        <h2>Sign in to your account</h2>
        <p class="muted">Access your points balance, box claims, or factory owner console.</p>

        <?php if ($success): ?>
            <p class="alert alert-success"><?= e($success) ?></p>
        <?php endif; ?>
        <?php if ($error): ?>
            <p class="alert alert-error"><?= e($error) ?></p>
        <?php endif; ?>

        <form method="post" autocomplete="on">
            <?= csrf_field() ?>
            <label>
                Email address
                <input type="email" name="email" placeholder="you@example.com" required>
            </label>
            <label>
                Password
                <input type="password" name="password" placeholder="Enter your password" required>
            </label>
            <button type="submit" class="btn-full">Sign In</button>
        </form>

        <p class="auth-switch">New to CratePerks? <a href="<?= e(url('auth/register.php')) ?>">Create a customer account</a></p>
    </div>
</section>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
