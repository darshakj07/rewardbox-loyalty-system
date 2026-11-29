# ARCHITECTURE.md – Technical Architecture & Design Specification

This document details the architectural design, component responsibilities, data flows, security controls, and database design for **RewardBox**.

---

## 1. Architecture Overview

RewardBox is structured as a **Pure Core PHP 8.2+ Model-View-Controller (MVC)** web application with a dedicated **Service-Repository Layer** for business logic and an **Immutable Points Ledger** for transaction integrity.

The system is designed to run natively on **XAMPP (Apache + MariaDB)** without requiring external frameworks, CLI compilers, or Node/Composer tooling.

```mermaid
flowchart TD
    Client["Client Web Browser (Desktop / Mobile)"] -->|HTTP / HTTPS| WebServer["Apache Web Server (XAMPP)"]
    WebServer -->|Rewrite via .htaccess| FrontController["public/index.php (Front Controller)"]
    
    subgraph CoreFramework["Core Engine (src/Core/)"]
        FrontController --> Bootstrap["bootstrap.php (Autoloader, Env, Session)"]
        Bootstrap --> Router["Router.php"]
        Router --> Request["Request.php (Path Normalization)"]
    end

    subgraph MiddlewareLayer["Security & Middleware Layer"]
        Router --> Csrf["CsrfMiddleware (Tokens)"]
        Router --> RateLimit["RateLimitMiddleware (Anti-Brute Force)"]
        Router --> AuthGuard["AuthMiddleware (Role Guard)"]
    end

    subgraph ControllersLayer["Controllers (src/Controllers/)"]
        AuthGuard --> AuthCtrl["AuthController"]
        AuthGuard --> ClaimCtrl["ClaimController (Customer)"]
        AuthGuard --> RewardCtrl["RewardController"]
        AuthGuard --> AdminCtrl["AdminController"]
    end

    subgraph ServiceLayer["Business Logic Services (src/Services/)"]
        ClaimCtrl --> CodeClaimService["CodeClaimService (Pessimistic Row Lock)"]
        RewardCtrl --> RedemptionService["RedemptionService (Points Reservation)"]
        AdminCtrl --> CodeGeneratorService["CodeGeneratorService (CSPRNG & SHA-256)"]
        CodeClaimService --> PointsLedgerService["PointsLedgerService (Atomic Ledger)"]
        RedemptionService --> PointsLedgerService
    end

    subgraph DataStorage["Data Storage Layer"]
        PointsLedgerService --> Database["Database.php (PDO Singleton)"]
        Database --> MariaDB[("MariaDB 10.4 Database\n(rewardbox)")]
    end

    subgraph PresentationLayer["Presentation Layer (views/)"]
        AuthCtrl --> Views["View Renderer (views/ + layouts/base.php)"]
        ClaimCtrl --> Views
        AdminCtrl --> Views
        Views -->|Escaped HTML e()| Response["Response.php (HTML / JSON)"]
    end
    
    Response -->|HTTP Response| Client
```

---

## 2. Technology Choices and Rationale

| Layer | Technology Choice | Architectural Rationale |
| :--- | :--- | :--- |
| **Backend Language** | Pure Core PHP 8.2+ | Meets assignment constraint: no Laravel or frameworks. Enables full explainability of code flow, memory safety, and modern typed PHP 8.2 features (`strict_types`, constructor promotion, typed properties). |
| **Web Server** | Apache (XAMPP) | Industry-standard local development stack. Configured with `mod_rewrite` via `public/.htaccess` to enable clean RESTful URLs and front controller routing. |
| **Database** | MariaDB 10.4.32 (InnoDB) | Default database engine provided by XAMPP. Supports full transactional ACID properties, `SELECT ... FOR UPDATE` pessimistic locking, strict foreign key constraints, and utf8mb4 character sets. |
| **Frontend Framework** | Bootstrap 5.3 + Bootstrap Icons | Lightweight, responsive CSS framework for mobile-first scanning and desktop management interfaces without requiring npm build pipelines. |
| **Points Accounting** | Double-Entry Points Ledger | Prevents arbitrary point manipulation. Every balance change is traced back to a specific code claim, redemption hold, or refund transaction. |

---

## 3. Database Schema & Entity Relationships

The relational schema is defined in `database/schema.sql` and includes 9 core tables:

```mermaid
erDiagram
    users ||--o{ code_batches : "created by"
    users ||--o{ product_codes : "claimed by"
    users ||--o{ points_ledger : "owns"
    users ||--o{ redemptions : "requests"
    users ||--o{ audit_logs : "triggers"
    
    products ||--o{ code_batches : "batches"
    products ||--o{ product_codes : "associated with"
    
    code_batches ||--o{ product_codes : "contains"
    
    rewards ||--o{ redemptions : "redeemed in"
    
    users {
        int id PK
        string name
        string email UK
        string password_hash
        enum role
        enum status
        int current_points_balance
        datetime created_at
    }

    products {
        int id PK
        string name
        string sku UK
        int points_per_box
        boolean is_active
    }

    code_batches {
        int id PK
        string batch_number UK
        int product_id FK
        int quantity_generated
        int points_per_code
        int created_by_admin_id FK
    }

    product_codes {
        bigint id PK
        int batch_id FK
        int product_id FK
        string public_box_uid UK
        string secret_code_hash UK
        string secret_code_prefix
        int points_value
        enum status
        int claimed_by_user_id FK
        datetime claimed_at
    }

    points_ledger {
        bigint id PK
        int user_id FK
        enum transaction_type
        int points
        int balance_after
        enum reference_type
        bigint reference_id
        string description
        datetime created_at
    }

    rewards {
        int id PK
        string name
        int points_required
        int stock_quantity
        boolean is_active
    }

    redemptions {
        bigint id PK
        string redemption_code UK
        int user_id FK
        int reward_id FK
        int points_spent
        enum status
        text shipping_address
        int processed_by_admin_id FK
        datetime created_at
    }

    audit_logs {
        bigint id PK
        int user_id FK
        string action
        string entity_type
        bigint entity_id
        json old_values
        json new_values
        string ip_address
        datetime created_at
    }

    rate_limit_logs {
        bigint id PK
        string action_key
        string identifier
        int attempt_count
        datetime first_attempt_at
        datetime last_attempt_at
        boolean is_blocked
    }
```

---

## 4. Components and Responsibilities

### Core Foundation (`src/Core/`)
- **`Env.php`**: Native parser for `.env` files. Reads variables into `$_ENV` and provides typed accessors with fallback defaults.
- **`Config.php`**: Dot-notation configuration accessor (e.g. `Config::get('database.host')`) that lazily loads PHP array config files from `config/`.
- **`Database.php`**: Singleton connection manager wrapping PHP's `PDO`. Enforces prepared statement emulation off, UTF-8 encoding, and transactional control (`beginTransaction`, `commit`, `rollBack`). Provides credential-safe health pings.
- **`Request.php`**: Encapsulates incoming HTTP request method, URI, GET/POST inputs, and provides subfolder normalization for XAMPP environments.
- **`Response.php`**: Fluent HTTP response builder with static factories for JSON (`Response::json(...)`), redirects (`Response::redirect(...)`), and HTML (`Response::html(...)`).
- **`Session.php`**: Hardened native PHP session manager enforcing HttpOnly, SameSite, active lifetime timeouts, and CSRF token persistence.
- **`View.php`**: Template renderer that loads views inside master layouts (`views/layouts/base.php`) and exposes global escaping helpers.
- **`Router.php`**: Clean URL dispatcher mapping HTTP verbs and URI paths to closures or controller actions, with custom 404 and 500 handlers.

### Helpers (`src/Helpers/`)
- **`functions.php`**: Global helper functions:
  - `e($string)`: Safe HTML output escaping to prevent Cross-Site Scripting (XSS).
  - `url($path)`: Absolute URL generation aware of XAMPP subdirectories.
  - `csrf_token()` / `csrf_field()`: CSRF token helpers.
  - `auth($key)`: Authenticated user payload accessor.
  - `old($key)`: Flash input preservation helper.

### Business Services (`src/Services/`)
- **`AuthService.php`**: Customer registration, validation, BCRYPT authentication, and session regeneration.
- **`RateLimiterService.php`**: Database-backed lockout engine preventing brute-force login and claim attacks via `rate_limit_logs`.
- **`ProductService.php`**: Product catalog CRUD, SKU validation, and availability toggles.
- **`CodeGeneratorService.php`**: Cryptographic lot generator using CSPRNG (`random_bytes`), chunked multi-row insertions, and irreversible SHA-256 hash storage.
- **`QrCodeService.php`**: Pure PHP QR Code Model 2 engine implementing Galois Field arithmetic, Reed-Solomon Error Correction, and crisp vector SVG generation without Composer dependencies.
- **`AuditService.php`**: Administrative activity logging into `audit_logs`.
- **`PointsLedgerService.php`**: Immutable double-entry points ledger ensuring cryptographic auditability and atomic balance synchronization via pessimistic row-level locking (`SELECT ... FOR UPDATE`).
- **`CodeClaimService.php`**: Product code claim engine enforcing SHA-256 constant-time hash matching, double-claim prevention, box UID verification, and anti-brute-force defense.
- **`RewardService.php`**: Reward catalog CRUD, inventory stock level management, and customer store querying with affordability computations.
- **`RedemptionService.php`**: End-to-end reward redemption lifecycle orchestrator with atomic point reservation (`redeemed_hold`), stock row locking, unique voucher codes (`RDM-XXXX-XXXX`), and idempotent points refund & restock on rejection.
- **`AnalyticsService.php`**: Business intelligence aggregates, operational KPIs, time-series trend generation for Chart.js, and product demand metrics.
- **`FraudMonitoringService.php`**: Security surveillance engine auditing rate limit logs, anomalous velocity bursts, and administrative IP lockout management.

---

## 5. Security Architecture

1. **SQL Injection Protection:**
   - All database interaction occurs through PDO prepared statements with explicitly bound parameters.
   - Emulated prepares are disabled (`PDO::ATTR_EMULATE_PREPARES => false`), forcing true database-level statement compilation.
2. **Cross-Site Scripting (XSS) Prevention:**
   - All user-supplied data in views is escaped using `e($value)`, which executes `htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`.
3. **Cross-Site Request Forgery (CSRF):**
   - State-changing actions require a cryptographically secure token stored in the user's session and verified using timing-safe `hash_equals()`.
4. **Session Hardening:**
   - Cookies configured with `httponly = true`, `samesite = 'Lax'`, and dynamic lifetime expiration.
   - Session identifiers are regenerated upon login and privilege elevation (`session_regenerate_id(true)`).
5. **Double-Spend & Race Condition Prevention:**
   - Code claims use database transactions with **pessimistic row locking**:
     ```sql
     START TRANSACTION;
     SELECT * FROM product_codes WHERE secret_code_hash = :hash FOR UPDATE;
     -- Check status == 'active', update status = 'claimed', insert ledger credit
     COMMIT;
     ```
6. **Credential & Secret Protection:**
   - Database credentials and application secrets are excluded from Git via `.gitignore`.
   - `.htaccess` blocks public web access to `.env`, `.sql`, and `.log` files.
7. **Atomic Reward Redemption & Idempotent Refunds:**
   - Both user points balance and reward inventory stock are locked with pessimistic row locking (`SELECT ... FOR UPDATE`) before decrementing.
   - Point deductions are committed under immutable ledger transaction type `redeemed_hold`.
   - Upon order rejection or cancellation, the system validates whether a refund has already been recorded in `points_ledger` (`transaction_type = 'redeemed_refund' AND reference_type = 'redemptions' AND reference_id = :id`) before issuing a points credit and restocking 1 unit, preventing duplicate refunds under repeated requests.
