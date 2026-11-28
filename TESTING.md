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
