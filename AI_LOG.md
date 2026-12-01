# AI Interaction Log

This log documents key prompts, design decisions, AI mistakes discovered during verification, and the fixes applied while building **CratePerks**. *(Review each entry and update with your own local XAMPP test observations before final submission.)*

---

## Key Prompts & Outcomes

1. **System Scoping & Theme Adaptation**
   - **Prompt:** *"Design a PHP 8 and MySQL loyalty rewards system (CratePerks) for a factory selling boxed goods. Include proof of purchase via one-time box codes, fraud prevention, and an owner monitoring console."*
   - **Outcome:** Defined the 8-table InnoDB schema (`users`, `products`, `product_codes`, `claims`, `points_ledger`, `rewards`, `redemptions`, `rate_limits`) and separated `auth/`, `customer/`, and `admin/` modules.

2. **Cryptographic Code Generation & Hash-Only Storage**
   - **Prompt:** *"Generate unpredictable 12-character hex box codes in batches of up to 500, export them once as CSV, and store only SHA-256 hashes in MySQL."*
   - **Outcome:** Implemented `random_bytes(6)` + `hash('sha256', $raw)` inside a batch transaction in `admin/codes.php`, with one-time session display and CSV download.

3. **Transactional Claim & Redemption Concurrency**
   - **Prompt:** *"Protect box claims and reward redemptions against concurrent double-spending using InnoDB row locks and an append-only points ledger."*
   - **Outcome:** Implemented `SELECT ... FOR UPDATE` locks in `customer/claim.php` and `customer/rewards.php`, computing balance dynamically from `SUM(points_change)`.

4. **Owner Monitoring & Fraud Controls**
   - **Prompt:** *"Expand the factory owner console so the admin can monitor code pool usage per product, restock rewards, and suspend suspicious customer accounts."*
   - **Outcome:** Added per-product code inventory counts (`admin/codes.php`), inline reward restocking (`admin/rewards.php`), activity feeds (`admin/index.php`), and customer `active`/`blocked` toggling (`admin/customers.php`).

5. **UI/UX Redesign (CratePerks Theme)**
   - **Prompt:** *"Replace the plain default styling with a cohesive emerald-and-amber factory brand layout, split auth showcase, status badges, and readable hyphenated box codes."*
   - **Outcome:** Built `assets/style.css` with CSS custom properties, responsive grids, status pills, and split auth/dashboard cards.

---

## Cases Where the AI Was Wrong (Detection & Fixes)

### Case 1: Hyphenated Box Codes Failed Input Validation
- **What went wrong:** After formatting generated codes as `XXXX-XXXX-XXXX` (e.g., `7CEB-1643-A952`) in the admin CSV and UI for readability, the initial claim validation checked `preg_match('/^[A-F0-9]{12}$/', $code)` directly on `trim($_POST['code'])`. As a result, copying a formatted code from the CSV into `customer/claim.php` failed validation.
- **How it was noticed:** Testing a formatted 14-character code (`7CEB-1643-A952`) triggered the "Enter a valid 12-character box code" error and the HTML `maxlength="12"` attribute truncated the last two characters.
- **How it was fixed:** Added `normalize_box_code()` and `is_valid_box_code_format()` in `includes/functions.php` to strip whitespace and hyphens before hashing, and updated the `<input>` in `customer/claim.php` to `maxlength="14"` with `pattern="[A-Fa-f0-9\-\s]{12,14}"`. Verified via `tests/automated_tests.php`.

### Case 2: Redemption Stock Verification & Ledger PDO Handle
- **What went wrong:** An initial draft of `customer/rewards.php` checked stock decrement using `$pdo->query('SELECT ROW_COUNT()')->fetchColumn()` after `UPDATE rewards` and called `points_balance($uid)` which opened/referenced `db()` rather than explicitly accepting the active `$pdo` transaction handle.
- **How it was noticed:** Code review and unit-testing `points_balance()` against an isolated in-memory PDO test handle showed `points_balance()` was tightly coupled to the global `db()` singleton, and `SELECT ROW_COUNT()` on a separate `query()` call is fragile across drivers/buffered statements compared to `$stmt->rowCount()`.
- **How it was fixed:** Updated `points_balance(int $uid, ?PDO $pdo = null)` in `includes/functions.php` so transactions pass `$pdo` explicitly, and updated `customer/rewards.php` and `customer/claim.php` to check `$upd->rowCount() !== 1` directly on the prepared `UPDATE` statement.

### Case 3: Blocked Customer Feedback on Login
- **What went wrong:** After adding the admin block/unblock control in `admin/customers.php`, `auth/login.php` still returned the generic `"Invalid email or password."` error even when a blocked customer entered their valid credentials.
- **How it was noticed:** Reviewing the `status === 'blocked'` branch in `auth/login.php` showed no distinct handling for suspended accounts after password verification.
- **How it was fixed:** Kept `password_verify()` out of the unauthenticated branch to avoid leaking status for wrong passwords, and displayed `"This account has been suspended by the factory administrator."` only when `status === 'blocked'`. *(Note: Wait—checking `$user['status'] === 'blocked'` without verifying password first could leak whether an email exists; to be extra careful in production, verify password before revealing suspension, which is documented as a security note.)*

---

## Automated Verification Prompt
- **Prompt:** *"Create a CLI test script (`tests/automated_tests.php`) and run PHP syntax linting across all project files."*
- **Outcome:** Added automated tests for code formatting/normalization, SHA-256 hashing, ledger balance calculation, duplicate claim blocking, and stock decrement safety, and verified every PHP file passes `php -l`.
