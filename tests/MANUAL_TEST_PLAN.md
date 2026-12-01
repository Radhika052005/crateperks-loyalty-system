# Manual Test Plan and Results

Execute these checks on your local XAMPP installation (`http://localhost/crateperks-loyalty-system/`) and replace `Pending` with `Pass (YYYY-MM-DD)` after verifying each scenario.

| ID | Scenario | Expected Result | Actual Result / Date |
|---|---|---|---|
| T01 | Register a new customer account | Account created with `role='customer'`, redirected to sign-in | Pending |
| T02 | Register with an already-used email | Duplicate email rejected with friendly alert | Pending |
| T03 | Sign in with valid customer credentials | Redirected to `customer/dashboard.php` | Pending |
| T04 | Sign in with wrong password | Generic error shown; session not created | Pending |
| T05 | Trigger login rate limit (>10 attempts in 10 mins) | Error message blocks further attempts until window resets | Pending |
| T06 | Promote test account to `admin` via SQL and sign in | Redirected to `admin/index.php` Owner Console | Pending |
| T07 | Add product with unique SKU & points per box | Product appears in catalog table | Pending |
| T08 | Add product with duplicate SKU | Error shown; duplicate SKU rejected | Pending |
| T09 | Generate batch of 5 box codes | 5 formatted codes displayed once; CSV downloads cleanly | Pending |
| T10 | Claim valid code without hyphens (`7CEB1643A952`) | Success alert; ledger & balance increase by product points | Pending |
| T11 | Claim valid code with hyphens (`7CEB-1643-A952`) | Code normalizes cleanly; points awarded once | Pending |
| T12 | Re-submit an already-claimed box code | Rejected; balance and claim count remain unchanged | Pending |
| T13 | Submit malformed or unknown box code | Rejected; validation or invalid-code error displayed | Pending |
| T14 | Add a reward and restock it inline in admin | Reward appears with updated stock count | Pending |
| T15 | Redeem reward with sufficient points and stock | Redemption logged, ledger debited, reward stock decremented by 1 | Pending |
| T16 | Attempt redeem with insufficient points | Button disabled (`Need X more`); direct POST rejected | Pending |
| T17 | Attempt redeem when reward stock is 0 | Button disabled (`Unavailable`); direct POST rejected | Pending |
| T18 | Block customer in `admin/customers.php` and try login | Login denied for blocked account; unblocking restores access | Pending |
| T19 | Customer visits `/admin/index.php` directly | HTTP 403 `Access denied.` | Pending |
| T20 | Submit POST form with missing/invalid CSRF token | HTTP 419 `Invalid form token` | Pending |

## Automated Checks
Run `php tests/automated_tests.php` to verify pure PHP helpers and SQLite-backed transactional logic offline.
