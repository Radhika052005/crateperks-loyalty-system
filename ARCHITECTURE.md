# Architecture — CratePerks Loyalty Rewards System

## 1. Tech Stack Choice & Rationale

| Layer | Choice | Why Chosen |
|---|---|---|
| Server Runtime | **PHP 8.1+ (strict types)** | Zero-build server-rendered architecture, native `random_bytes()`, `hash('sha256', ...)`, `password_hash()`, and instant local execution on XAMPP. |
| Database | **MySQL 8.0 / MariaDB (InnoDB)** | Enforces foreign keys, unique hash indexes, and row-level locking (`SELECT ... FOR UPDATE`) needed to stop concurrent double-claims and reward overselling. |
| Data Access | **PDO (`ATTR_EMULATE_PREPARES => false`)** | Native prepared statements prevent SQL injection and provide explicit `beginTransaction()` / `commit()` / `rollBack()`. |
| Frontend | **Semantic HTML5 + Vanilla CSS** | Responsive split layouts, status badges, and accessible forms without Node/npm build complexity. |

---

## 2. Data Model

- `users`: Stores `customer` and `admin` accounts, `password_hash`, and `status` (`active` / `blocked`).
- `products`: Factory SKUs and `points_per_box` reward values.
- `product_codes`: One row per physical box; stores only the unique SHA-256 `code_hash`, `status` (`unused` / `claimed`), `claimed_by`, and `claimed_at`.
- `claims`: Audit table linking `user_id`, `product_id`, and `product_code_id` (`UNIQUE` constraint guarantees one claim per code).
- `points_ledger`: Append-only journal of `points_change` entries; user balance equals `SUM(points_change)`.
- `rewards`: Redeemable catalog items with `points_cost` and `stock`.
- `redemptions`: Records each customer reward redemption and `points_spent`.
- `rate_limits`: Tracks failed/repeated attempts per `(action_name, ip_address, user_id)` window.

---

## 3. Entity Relationship Diagram

```mermaid
erDiagram
    USERS ||--o{ CLAIMS : submits
    USERS ||--o{ POINTS_LEDGER : owns
    USERS ||--o{ REDEMPTIONS : places
    USERS ||--o{ PRODUCT_CODES : claims
    PRODUCTS ||--o{ PRODUCT_CODES : generates
    PRODUCTS ||--o{ CLAIMS : awards_points_for
    PRODUCT_CODES ||--o| CLAIMS : redeemed_once_in
    REWARDS ||--o{ REDEMPTIONS : fulfilled_by
```

---

## 4. Transactional Claim & Redemption Flow

```mermaid
sequenceDiagram
    actor Customer
    participant ClaimPage as customer/claim.php
    participant DB as MySQL (InnoDB)

    Customer->>ClaimPage: POST box code + CSRF token
    ClaimPage->>ClaimPage: csrf_check() & rate_limit('claim')
    ClaimPage->>ClaimPage: normalize_box_code() & SHA-256 hash
    ClaimPage->>DB: BEGIN TRANSACTION
    ClaimPage->>DB: SELECT * FROM product_codes WHERE code_hash=? FOR UPDATE
    alt Code missing or already claimed
        DB-->>ClaimPage: empty / status='claimed'
        ClaimPage->>DB: ROLLBACK
        ClaimPage-->>Customer: Error (invalid or already claimed)
    else Code is unused
        ClaimPage->>DB: UPDATE product_codes SET status='claimed'
        ClaimPage->>DB: INSERT INTO claims (...)
        ClaimPage->>DB: INSERT INTO points_ledger (+points)
        ClaimPage->>DB: COMMIT
        ClaimPage-->>Customer: Success message + updated balance
    end
```

### Reward Redemption Transaction (`customer/rewards.php`)
1. Validate CSRF token.
2. Begin transaction and lock both the `users` row and `rewards` row (`FOR UPDATE`).
3. Recompute customer balance inside the transaction via `points_balance($uid, $pdo)`.
4. Confirm reward exists, `stock >= 1`, and `balance >= points_cost`.
5. Insert row into `redemptions`, append `-cost` into `points_ledger`, and execute `UPDATE rewards SET stock = stock - 1 WHERE id = ? AND stock > 0` verifying `rowCount() === 1`.
6. Commit transaction (or roll back on any failure).

---

## 5. Security Boundaries & Future Hardening

- **Current scope:** Designed for academic demonstration on local XAMPP (`http://localhost`).
- **Production requirements:** Enforce HTTPS, set `session.cookie_secure=1` and `SameSite=Lax`, rotate CSRF tokens per sensitive action or session, move rate limiting to Redis/reverse-proxy, add batch metadata/expiry to `product_codes`, and log admin moderation actions to an immutable audit table.
