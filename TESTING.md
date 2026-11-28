# TESTING.md – Test Plan & Verification Results

This document records the testing strategy, test cases, automated test execution, security evaluations, and defect resolution for **RewardBox**.

---

## 1. Phase 1 Test Strategy

Phase 1 focuses on foundational stability, environment configuration, database connection diagnostics, routing accuracy, and security primitives.

Tests are executed across two modalities:
1. **Automated CLI Test Suite:** `tests/test_phase1.php` (can be run via `php tests/test_phase1.php`).
2. **Manual Web Inspection:** Direct browser verification on local XAMPP (`http://localhost/rewardbox-loyalty-system/public/`).

---

## 2. Automated Test Suite Execution

The automated regression test script `tests/test_phase1.php` exercises 9 foundational test cases:

```bash
php tests/test_phase1.php
```

### Actual Execution Output

```
=== Running RewardBox Phase 1 Verification Checks ===

 [PASS] Environment loader reads APP_NAME (Value: RewardBox)
 [PASS] Config reads database host (Host: 127.0.0.1)
 [PASS] Database::checkConnection returns structured array without leaking passwords (Database: rewardbox, Connected: false)
        Notice: Database is offline (expected prior to starting MySQL in XAMPP).
        Captured error message: Database connection failed: SQLSTATE[HY000] [2002] An attempt was made to access a socket in a way forbidden by its access permissions
 [PASS] View::render produces valid HTML layout
 [PASS] XSS helper e() escapes special characters
 [PASS] Router dispatches GET / successfully
 [PASS] Router dispatches JSON route with proper Content-Type
 [PASS] Router handles non-existent routes with 404 status code
 [PASS] Request normalizes XAMPP subfolder paths to root relative path (Path: /health)

=== Test Results: 9 / 9 Passed ===
All Phase 1 foundational components verified successfully.
```

---

## 3. Test Cases Specification

| Test ID | Component | Scenario / Input | Expected Result | Actual Result | Status |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **TC-01** | `Env.php` | Load `.env` file with key `APP_NAME=RewardBox` | `Config::get('app.name')` returns string `'RewardBox'` | Returned `'RewardBox'` | **PASS** |
| **TC-02** | `Config.php` | Read nested dot-notation key `database.host` | Returns `'127.0.0.1'` | Returned `'127.0.0.1'` | **PASS** |
| **TC-03** | `Database.php` | Execute `Database::checkConnection()` when MySQL is stopped | Returns structured array `['connected' => false, 'database' => 'rewardbox', ...]` without passwords | Returned safe array, zero credential leakage | **PASS** |
| **TC-04** | `View.php` | Render `home/index` inside layout `base` | Returns complete HTML document with `<!DOCTYPE html>` and navbar | Rendered complete HTML layout | **PASS** |
| **TC-05** | `functions.php` | Pass `<script>alert("xss")</script>` to `e()` helper | Returns `&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;` | Properly escaped all HTML entities | **PASS** |
| **TC-06** | `Router.php` | Dispatch `GET /` | Returns HTTP 200 with home view content | Status 200 with expected body | **PASS** |
| **TC-07** | `Router.php` | Dispatch `GET /api/health` | Returns HTTP 200/503 with JSON `Content-Type: application/json` | Returned JSON response | **PASS** |
| **TC-08** | `Router.php` | Request unregistered URI `GET /nonexistent-route` | Returns HTTP 404 with styled error page | Status 404 handled gracefully | **PASS** |
| **TC-09** | `Request.php` | Request URI containing XAMPP subfolder `/rewardbox-loyalty-system/public/health` | `Request::getPath()` strips subfolder prefix to return `/health` | Stripped subfolder, returned `/health` | **PASS** |

---

## 4. Security Verification

### 4.1 Sensitive File Protection (`.htaccess`)
- **Objective:** Verify that direct browser requests cannot access `.env`, `.sql`, or `.git` files.
- **Verification:**
  - `public/.htaccess` includes rules denying `.env`, `.sql`, `.log`, and `.md` requests.
  - Root `.htaccess` redirects root requests to `/public/` and denies direct access to `.env`.
  - `.gitignore` explicitly prevents `.env` and log files from entering version control.

### 4.2 Database Credential Leakage Prevention
- **Objective:** Ensure connection errors do not reveal the database password in error traces.
- **Verification:** In `Database.php`, the PDO connection block masks or sanitizes error messages and strips credentials. `Database::checkConnection()` catches all exceptions and returns a structured array with sanitized messages.

### 4.3 Output Escaping (XSS Prevention)
- **Objective:** Ensure all view variables are properly escaped.
- **Verification:** The global `e()` helper wraps `htmlspecialchars` with `ENT_QUOTES | ENT_SUBSTITUTE` and `UTF-8`. Verified in TC-05.

---

## 5. Defects Discovered & Corrections Applied

During Phase 1 automated testing, two real technical defects were discovered and corrected:

### Defect 1: Helper Functions Not Found When Defined Inside View Class File
- **Severity:** High (Crash)
- **Symptom:** `Fatal error: Uncaught Error: Call to undefined function url()` when rendering views.
- **Root Cause:** Procedural helper functions placed at the bottom of `src/Core/View.php` were not registered by the autoloader prior to view inclusion.
- **Correction:** Moved helper functions to a dedicated file `src/Helpers/functions.php` and added an explicit `require_once` in `src/bootstrap.php`.
- **Status:** **VERIFIED FIXED** (TC-04 passed).

### Defect 2: CLI Permission Warning on Session Start
- **Severity:** Medium (Runtime Warning)
- **Symptom:** `PHP Warning: session_start(): open(C:\xampp\tmp\sess_..., O_RDWR) failed: Permission denied (13)` in CLI mode.
- **Root Cause:** Headless CLI test runners do not have browser cookies and can encounter permission restrictions on Apache's `C:\xampp\tmp` directory.
- **Correction:** Wrapped `Session::start()` in `src/bootstrap.php` with a check `if (php_sapi_name() !== 'cli')`, added `!headers_sent()` guards, and used `@session_start()` error suppression in `Session.php`.
- **Status:** **VERIFIED FIXED** (CLI tests run cleanly without warnings).

---

## 6. Phase 2 Automated Test Suite (`tests/test_phase2.php`)

```bash
php tests/test_phase2.php
```

### Actual Execution Output
```
=== Running RewardBox Phase 2 Verification Checks ===

 [PASS] Password hashing uses BCRYPT algorithm
 [PASS] password_verify validates correct password
 [PASS] password_verify rejects incorrect password
 [PASS] Admin seed credential matches Admin@123
 [PASS] Customer seed credential matches Customer@123
 [PASS] CSRF token is generated as 64-character hex string
 [PASS] CSRF token is consistent within the same session
 [PASS] Csrf::validate accepts valid token
 [PASS] Csrf::validate rejects forged token
 [PASS] Csrf::validate rejects null/empty token
 [PASS] Csrf::field outputs valid hidden input
 [PASS] CsrfMiddleware blocks POST without CSRF token
 [PASS] CsrfMiddleware allows POST with valid CSRF token
 [PASS] AuthMiddleware redirects unauthenticated user away from /customer/dashboard
 [PASS] AuthMiddleware redirects unauthenticated user away from /admin/dashboard
 [PASS] Customer can access /customer/dashboard
 [PASS] Customer is blocked from accessing /admin/dashboard and redirected
 [PASS] Admin can access /admin/dashboard
 [PASS] Admin accessing /customer/dashboard is routed to /admin/dashboard
 [PASS] GuestMiddleware redirects authenticated admin away from /login
 [PASS] GuestMiddleware allows unauthenticated visitors on /login
 [PASS] Login view renders with CSRF token input
 [PASS] Register view renders with form fields
 [PASS] Customer dashboard renders with points balance and name
 [PASS] Admin console renders with admin sidebar and privileges badge
 [PASS] Router dispatches middleware pipeline and redirects unauthorized requests
 [PASS] Router dispatches authorized customer to dashboard handler

=== Test Results: 27 / 27 Passed ===
All Phase 2 foundational components verified successfully.
```

---

## 7. Phase 2 Test Cases Specification

| Test ID | Module | Scenario / Input | Expected Result | Actual Result | Status |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **TC-10** | `BCRYPT` | Hash password with `password_hash()` | Generates valid `$2y$10$` hash string | Verified valid BCRYPT prefix | **PASS** |
| **TC-11** | `BCRYPT` | Verify correct password with `password_verify()` | Returns `true` | Returned `true` | **PASS** |
| **TC-12** | `BCRYPT` | Verify wrong password with `password_verify()` | Returns `false` | Returned `false` | **PASS** |
| **TC-13** | Seed | Check Admin seed hash against `Admin@123` | Returns `true` | Matches seed hash in `seed.sql` | **PASS** |
| **TC-14** | Seed | Check Customer seed hash against `Customer@123` | Returns `true` | Matches seed hash in `seed.sql` | **PASS** |
| **TC-15** | `Csrf` | Generate session CSRF token | Generates 64-character hex string | Length exactly 64 chars | **PASS** |
| **TC-16** | `Csrf` | Multiple token calls in same session | Consistent token returned | Identity preserved | **PASS** |
| **TC-17** | `Csrf` | Validate correct token | Returns `true` | Returned `true` | **PASS** |
| **TC-18** | `Csrf` | Validate forged token | Returns `false` | Rejected forged token | **PASS** |
| **TC-19** | `Csrf` | Validate empty token string | Returns `false` | Rejected empty token | **PASS** |
| **TC-20** | `Csrf` | Call `Csrf::field()` | Outputs hidden input with token | Contains valid HTML input | **PASS** |
| **TC-21** | `CsrfMiddleware` | POST request without CSRF token | Returns HTTP 302 redirect with flash error | Intercepted & redirected | **PASS** |
| **TC-22** | `CsrfMiddleware` | POST request with valid CSRF token | Returns `null` (allows request to proceed) | Request proceeds | **PASS** |
| **TC-23** | `AuthMiddleware` | Guest requests `/customer/dashboard` | Redirects to `/login` with flash error | Redirected to `/login` | **PASS** |
| **TC-24** | `AuthMiddleware` | Guest requests `/admin/dashboard` | Redirects to `/login` with flash error | Redirected to `/login` | **PASS** |
| **TC-25** | `AuthMiddleware` | Customer requests `/customer/dashboard` | Allowed to proceed (returns `null`) | Permitted | **PASS** |
| **TC-26** | `AuthMiddleware` | Customer requests `/admin/dashboard` | Blocked, redirected to `/customer/dashboard` with 403 flash | Access denied, redirected | **PASS** |
| **TC-27** | `AuthMiddleware` | Admin requests `/admin/dashboard` | Allowed to proceed (returns `null`) | Permitted | **PASS** |
| **TC-28** | `AuthMiddleware` | Admin requests `/customer/dashboard` | Redirected to `/admin/dashboard` | Routed to admin console | **PASS** |
| **TC-29** | `GuestMiddleware` | Logged-in admin visits `/login` | Redirected to `/admin/dashboard` | Redirected | **PASS** |
| **TC-30** | `GuestMiddleware` | Unauthenticated visitor visits `/login` | Allowed to view login form | Permitted | **PASS** |
| **TC-31** | Views | Render `auth/login` | Includes CSRF token and demo account box | Rendered correctly | **PASS** |
| **TC-32** | Views | Render `auth/register` | Includes name, email, phone, password fields | Rendered correctly | **PASS** |
| **TC-33** | Views | Render `customer/dashboard` | Includes points badge and customer name | Rendered correctly | **PASS** |
| **TC-34** | Views | Render `admin/dashboard` | Includes admin sidebar and privileges badge | Rendered correctly | **PASS** |
| **TC-35** | Router | Dispatch pipeline with failing middleware | Returns middleware redirect response | Dispatched cleanly | **PASS** |
| **TC-36** | Router | Dispatch pipeline with passing middleware | Dispatches to final controller handler | Dispatched cleanly | **PASS** |
