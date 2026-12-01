# Assumptions and Design Decisions

Every gap in the client brief ("a factory that produces physical products sold in boxes wants a loyalty reward system") was resolved with the explicit assumptions below:

1. **One unique code per sealed box:** Each factory-packaged box contains one unique 12-character code printed on an insert or inside flap. Customers claim it after unboxing.
2. **Proof of purchase without receipt OCR:** Possession of an unused code that was sealed inside the box is accepted as proof of purchase. No retailer POS integration or invoice photo upload is required.
3. **Single-use & hash-only storage:** A box code can be claimed exactly once. The database stores only the 64-character SHA-256 digest (`code_hash`), never the plaintext code, so even a read-only database leak cannot expose unredeemed codes.
4. **Offline print & packaging workflow:** The factory owner generates code batches (1–500 at a time) in the admin console and immediately downloads the CSV (`crateperks-box-codes.csv`) for printing and inserting into boxes.
5. **Flexible code entry UX:** Printed codes are formatted as `XXXX-XXXX-XXXX` for human readability, while `normalize_box_code()` strips hyphens and spaces so both `7CEB-1643-A952` and `7CEB1643A952` verify cleanly.
6. **Configurable points per SKU:** Each product defines its own `points_per_box` integer value, allowing higher-margin or larger boxes to award more points.
7. **Append-only points ledger:** Customer point balances are never stored as a mutable column on `users`. Instead, `points_balance()` computes `COALESCE(SUM(points_change), 0)` over `points_ledger` (positive for claims, negative for redemptions), ensuring auditability and preventing balance drift.
8. **Offline reward fulfillment:** Rewards have a `points_cost` and finite `stock`. When a customer redeems a reward, stock is decremented atomically and a redemption record is logged; physical shipping or voucher dispatch is handled offline by factory staff.
9. **Controlled admin onboarding:** Public registration always assigns `role = 'customer'`. The factory owner promotes their own admin account via a direct SQL update during setup so nobody can self-register as an admin.
10. **Account suspension as fraud response:** If an owner spots abnormal claim patterns in `admin/customers.php`, they can immediately toggle the customer's `status` to `blocked`, preventing login without deleting historical ledger/claim audit rows.
11. **Rate limiting scope:** A MySQL `rate_limits` table enforces basic sliding-window limits (10 login attempts per 10 minutes per IP; 8 claim attempts per 10 minutes per user/IP). Production deployments should add reverse-proxy/WAF throttling.
12. **No code expiration in v1:** Box codes do not expire in this release because retail shelf life varies by distributor. An `expires_at` column can be added to `product_codes` later if seasonal campaigns are introduced.
13. **Local XAMPP target environment:** The system targets PHP 8.0+ and MySQL/MariaDB in XAMPP with no external package manager or frontend build step, keeping setup deterministic and easy to inspect.
