<?php
declare(strict_types=1);

/**
 * Automated CLI verification tests for CratePerks core logic.
 * Run with: php tests/automated_tests.php
 */

require_once dirname(__DIR__) . '/includes/functions.php';

$passed = 0;
$failed = 0;

function assert_true(bool $condition, string $label): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label}\n";
    }
}

// 1. Box code normalization, formatting, and validation
assert_true(
    normalize_box_code(' 7ceb-1643-a952 ') === '7CEB1643A952',
    'normalize_box_code strips spaces/hyphens and uppercases'
);
assert_true(
    format_box_code('7CEB1643A952') === '7CEB-1643-A952',
    'format_box_code formats 12-char code into 4-char groups'
);
assert_true(
    is_valid_box_code_format('7CEB1643A952') === true,
    'is_valid_box_code_format accepts valid 12-char hex'
);
assert_true(
    is_valid_box_code_format('7CEB1643A95Z') === false,
    'is_valid_box_code_format rejects non-hex characters'
);
assert_true(
    is_valid_box_code_format('7CEB1643') === false,
    'is_valid_box_code_format rejects short codes'
);

// 2. HTML escaping helper
assert_true(
    e('<script>alert("xss")</script>') === '&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;',
    'e() escapes HTML special characters safely'
);

// 3. Cryptographic box code generation & SHA-256 uniqueness
$rawCodes = [];
$hashes = [];
for ($i = 0; $i < 50; $i++) {
    $raw = strtoupper(bin2hex(random_bytes(6)));
    $rawCodes[$raw] = true;
    $hashes[hash('sha256', $raw)] = true;
}
assert_true(count($rawCodes) === 50 && count($hashes) === 50, '50 generated codes produce 50 unique SHA-256 hashes');

// 4. SQLite in-memory simulation of ledger, duplicate-claim guard, and atomic stock decrement
$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('
    CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT);
    CREATE TABLE products (id INTEGER PRIMARY KEY, name TEXT, points_per_box INTEGER);
    CREATE TABLE product_codes (
        id INTEGER PRIMARY KEY,
        product_id INTEGER,
        code_hash TEXT UNIQUE,
        status TEXT DEFAULT "unused"
    );
    CREATE TABLE claims (
        id INTEGER PRIMARY KEY,
        user_id INTEGER,
        product_id INTEGER,
        product_code_id INTEGER UNIQUE,
        points_awarded INTEGER
    );
    CREATE TABLE points_ledger (
        id INTEGER PRIMARY KEY,
        user_id INTEGER,
        points_change INTEGER,
        description TEXT
    );
    CREATE TABLE rewards (
        id INTEGER PRIMARY KEY,
        name TEXT,
        points_cost INTEGER,
        stock INTEGER
    );
');

$pdo->exec("INSERT INTO users (id, name) VALUES (1, 'Test Customer')");
$pdo->exec("INSERT INTO products (id, name, points_per_box) VALUES (1, 'Artisan Spice Tin Set', 100)");
$testRaw = 'ABCDEF123456';
$testHash = hash('sha256', $testRaw);
$stmt = $pdo->prepare("INSERT INTO product_codes (id, product_id, code_hash, status) VALUES (1, 1, ?, 'unused')");
$stmt->execute([$testHash]);
$pdo->exec("INSERT INTO rewards (id, name, points_cost, stock) VALUES (1, 'Steel Flask', 80, 1)");

// Initial balance is 0
assert_true(points_balance(1, $pdo) === 0, 'Initial ledger balance is 0');

// Claim code once
$pdo->beginTransaction();
$upd = $pdo->prepare("UPDATE product_codes SET status = 'claimed' WHERE id = 1 AND status = 'unused'");
$upd->execute();
assert_true($upd->rowCount() === 1, 'First claim transitions unused code to claimed');
$pdo->exec("INSERT INTO claims (user_id, product_id, product_code_id, points_awarded) VALUES (1, 1, 1, 100)");
$pdo->exec("INSERT INTO points_ledger (user_id, points_change, description) VALUES (1, 100, 'Box claim: Artisan Spice Tin Set')");
$pdo->commit();

assert_true(points_balance(1, $pdo) === 100, 'Balance increases to 100 after box claim');

// Second claim on same code must fail
$dupUpd = $pdo->prepare("UPDATE product_codes SET status = 'claimed' WHERE id = 1 AND status = 'unused'");
$dupUpd->execute();
assert_true($dupUpd->rowCount() === 0, 'Duplicate claim attempt affects 0 rows');

// Redeem reward once (cost 80, stock 1 -> 0)
$pdo->beginTransaction();
$balance = points_balance(1, $pdo);
$reward = $pdo->query('SELECT * FROM rewards WHERE id = 1')->fetch(PDO::FETCH_ASSOC);
assert_true($balance >= (int)$reward['points_cost'] && (int)$reward['stock'] === 1, 'Redemption preconditions pass');
$pdo->exec("INSERT INTO points_ledger (user_id, points_change, description) VALUES (1, -80, 'Redeemed: Steel Flask')");
$stockUpd = $pdo->prepare('UPDATE rewards SET stock = stock - 1 WHERE id = 1 AND stock > 0');
$stockUpd->execute();
assert_true($stockUpd->rowCount() === 1, 'Reward stock decrements atomically to 0');
$pdo->commit();

assert_true(points_balance(1, $pdo) === 20, 'Remaining balance after redemption is 20');

// Out-of-stock reward cannot decrement below 0
$stockRetry = $pdo->prepare('UPDATE rewards SET stock = stock - 1 WHERE id = 1 AND stock > 0');
$stockRetry->execute();
assert_true($stockRetry->rowCount() === 0, 'Out-of-stock reward prevents negative inventory');

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
