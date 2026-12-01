<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
require_guest();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass = $_POST['password'] ?? '';

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8) {
        $error = 'Please enter your full name, a valid email address, and a password of at least 8 characters.';
    } else {
        try {
            $s = db()->prepare("INSERT INTO users (name, email, password_hash, role, status) VALUES (?, ?, ?, 'customer', 'active')");
            $s->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
            flash('success', 'Your CratePerks account is ready. Please sign in.');
            redirect('auth/login.php');
        } catch (PDOException $e) {
            $error = $e->getCode() === '23000'
                ? 'An account with this email already exists.'
                : 'Registration failed. Please try again.';
        }
    }
}

require ROOT_PATH . '/includes/header.php';
?>
<section class="auth-layout">
    <div class="auth-showcase">
        <span class="eyebrow">Customer Membership</span>
        <h1>Join CratePerks and start collecting box points.</h1>
        <p class="lead">Every CratePerks factory box ships with a single-use cryptographic code inside the packaging. Create your free account to register claims and track your points.</p>
        <ul class="perk-steps">
            <li><strong>Single-Use Protection</strong><span>Each code is SHA-256 hashed and locked after first claim.</span></li>
            <li><strong>Instant Ledger Credit</strong><span>Watch your points update immediately upon verification.</span></li>
            <li><strong>Zero Paperwork</strong><span>No receipt uploads required—just the code inside the box.</span></li>
        </ul>
    </div>

    <div class="panel auth-card">
        <h2>Create customer account</h2>
        <p class="muted">Register once to claim codes from any CratePerks product line.</p>

        <?php if ($error): ?>
            <p class="alert alert-error"><?= e($error) ?></p>
        <?php endif; ?>

        <form method="post">
            <?= csrf_field() ?>
            <label>
                Full name
                <input name="name" required maxlength="120" placeholder="Aarav Sharma">
            </label>
            <label>
                Email address
                <input type="email" name="email" required placeholder="aarav@example.com">
            </label>
            <label>
                Password <span class="hint">(min. 8 characters)</span>
                <input type="password" name="password" minlength="8" required placeholder="Create a strong password">
            </label>
            <button type="submit" class="btn-full">Create Account</button>
        </form>

        <p class="auth-switch">Already registered? <a href="<?= e(url('auth/login.php')) ?>">Sign in here</a></p>
    </div>
</section>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
