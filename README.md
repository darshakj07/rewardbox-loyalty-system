# RewardBox – Smart Customer Loyalty Rewards System

RewardBox is a product-based customer loyalty rewards web application designed for physical manufacturing companies. Customers earn loyalty points by scanning product box QR codes and claiming unique concealed codes found inside the packaging, which they can later redeem for physical and digital catalog rewards.

This project is built using **Pure Core PHP 8.2+** and **MariaDB / MySQL**, with a lightweight Model-View-Controller (MVC) architecture, strict audit-grade points ledgers, and zero mandatory external framework dependencies.

---

## Table of Contents

- [Features Overview](#features-overview)
- [Technology Stack](#technology-stack)
- [Phase Implementation Status (Phases 1–6 Completed)](#phase-implementation-status)
- [Prerequisites & Requirements](#prerequisites--requirements)
- [Installation & Setup Instructions](#installation--setup-instructions)
  - [Step 1: Clone or Place in XAMPP](#step-1-clone-or-place-in-xampp)
  - [Step 2: Environment Configuration](#step-2-environment-configuration)
  - [Step 3: Database Setup via phpMyAdmin](#step-3-database-setup-via-phpmyadmin)
  - [Step 4: Launch Apache and MySQL](#step-4-launch-apache-and-mysql)
- [How to Run and Test the Application](#how-to-run-and-test-the-application)
- [Demo Credentials](#demo-credentials)
- [Project Architecture & Directory Structure](#project-architecture--directory-structure)
- [Testing & Quality Assurance](#testing--quality-assurance)
- [Documentation Roadmap](#documentation-roadmap)

---

## Features Overview

### Customer Experience
- **Account Registration & Login:** Secure authentication with BCRYPT hashing and session hardening.
- **Points Balance Card:** Live points balance backed by an immutable double-entry ledger.
- **Two-Factor Packaging Claim Flow:**
  - Exterior QR code directs user directly to the claim page (`/claim?box_uid=...`).
  - Concealed scratch-off code inside the box (`RB-XXXX-XXXX-XXXX`) is submitted for validation.
  - Built-in camera QR scanner utilizing browser `navigator.mediaDevices.getUserMedia`.
- **Points Earning History:** Complete audit trail of all transactions and points delta.
- **Rewards Catalog:** Browse available merchandise and vouchers with live stock status and affordability calculations.
- **Redemption Request Tracker:** Real-time multi-stage status tracking (`pending`, `approved`, `rejected`, `fulfilled`).

### Factory Owner / Admin Portal
- **Executive Analytics Dashboard:** Chart.js visualizations for 7-day claims, redemptions, and points velocity.
- **Product Management:** Manage manufacturing items, SKUs, and points-per-box allocations.
- **Cryptographic Batch Code Generator:** Generate bulk CSPRNG claim codes, store irreversible SHA-256 hashes, and export print-ready CSVs and packaging QR codes.
- **Redemption Lifecycle Management:** Review, approve, reject with automatic points refund and inventory restock, or mark fulfilled.
- **Fraud Prevention & Security Monitor:** Track failed claim attempts, rate-limited IPs, and suspicious burst activity.
- **Audit Logs:** Immutable audit trail of administrative modifications with JSON payload inspection.

---

## Technology Stack

- **Backend:** Pure Core PHP 8.2+ (No Laravel, Symfony, or other frameworks)
- **Database:** MariaDB 10.4.32+ / MySQL (InnoDB engine, strict foreign keys, pessimistic row locking)
- **Frontend:** HTML5, CSS3, JavaScript (ES6+)
- **UI Framework:** Bootstrap 5.3 (Responsive desktop, tablet, and mobile)
- **Local Development Environment:** XAMPP (Apache + MariaDB)
- **Data Visualizations:** Chart.js 4.4+
- **QR Codes:** Embedded pure PHP Vector SVG QR engine (no external libraries)
- **Version Control:** Git & GitHub

---

## Phase Implementation Status

### Phase 1: Project Skeleton & Foundation (Completed)
- [x] Initialized Git repository and set up `.gitignore`
- [x] Environment configuration loader (`.env.example` and native `Env.php`)
- [x] MariaDB schema (`database/schema.sql`) and demo seed (`database/seed.sql`)
- [x] Core PHP foundation (`Database.php`, `Router.php`, `Request.php`, `Response.php`, `Session.php`, `View.php`)
- [x] Front controller (`public/index.php`) and Apache rewrite rules (`.htaccess`)
- [x] System Health check route (`/health`) and JSON Diagnostics API (`/api/health`)
- [x] Automated Phase 1 verification test suite (`tests/test_phase1.php`)

### Phase 2: Authentication, Security Middleware & Role Layouts (Completed)
- [x] Customer registration with server-side validation & duplicate email prevention
- [x] Customer & Admin unified login with BCRYPT `password_verify()`
- [x] Session regeneration (`session_regenerate_id(true)`) on successful authentication
- [x] CSRF protection via cryptographically secure tokens (`CsrfMiddleware`)
- [x] Rate limiting defense against login brute-force attacks (`RateLimiterService`)
- [x] Role-Based Access Control (`AuthMiddleware::customer()` and `AuthMiddleware::admin()`)
- [x] Guest middleware (`GuestMiddleware`) redirecting logged-in users away from auth forms
- [x] Customer portal layout with live points pill (`views/layouts/customer.php`)
- [x] Factory administrator console layout with navigation sidebar (`views/layouts/admin.php`)
- [x] Automated Phase 2 verification test suite with 27 assertions (`tests/test_phase2.php`)

### Phase 3: Product Management, Code Batches & QR Infrastructure (Completed)
- [x] Admin product management (Add, Edit, View, Activate/Deactivate, Duplicate SKU rejection)
- [x] Cryptographic batch code generation using secure CSPRNG (`random_bytes`)
- [x] Irreversible SHA-256 secret claim code hash storage in `product_codes`
- [x] Pure PHP QR Code generator (`QrCodeService`) generating scalable vector graphics (SVG)
- [x] Two-Factor physical packaging separation (exterior public box QR vs concealed inner scratch code)
- [x] Industrial packaging CSV export (`/admin/batches/download-csv?id=X`)
- [x] Printable packaging cards preview with rendered QR codes (`/admin/batches/print-packaging?id=X`)
- [x] Administrative audit logging (`AuditService`) on all product and batch operations
- [x] Automated Phase 3 verification test suite with 26 assertions (`tests/test_phase3.php`)

### Phase 4: Customer Code Claiming & Points Ledger Engine (Completed)
- [x] Immutable double-entry points ledger (`PointsLedgerService`) with pessimistic row-level locking (`SELECT ... FOR UPDATE`)
- [x] Customer code claiming engine (`CodeClaimService`) with constant-time SHA-256 hash lookup
- [x] Anti-brute-force rate limiting (5 failed attempts per 15 min per IP / user)
- [x] Strict double-claim prevention guaranteeing one-time redemption per manufactured box
- [x] Box UID validation and two-factor physical packaging integrity check
- [x] Public QR code deep link resolution (`/claim?box_uid=BOX-...`) with post-login session redirection
- [x] Interactive customer claim portal with browser camera QR scanner (`views/customer/claim.php`)
- [x] Customer points ledger history statement (`/customer/history`) with transaction type filters
- [x] Upgraded customer dashboard with real-time balance and recent activity ledger
- [x] Automated Phase 4 verification test suite with 27 assertions (`tests/test_phase4.php`)

### Phase 5: Rewards Catalogue & Redemption System (Completed)
- [x] Admin reward CRUD, stock management, points cost, and activation/deactivation (`RewardService`)
- [x] Customer rewards store (`/rewards`) with affordability computations and points filters
- [x] Redemption request engine with unique voucher code generation (`RDM-XXXX-XXXX`)
- [x] Atomic point reservation (`redeemed_hold`) and stock reservation using pessimistic row-level locking
- [x] Admin redemption management console (`/admin/redemptions`) with status transitions (pending, approved, fulfilled, rejected)
- [x] Idempotent points refund (`redeemed_refund`) and inventory restock upon order rejection
- [x] Customer redemption history and status tracking portal (`/customer/redemptions`)
- [x] Automated Phase 5 verification test suite with 26 assertions (`tests/test_phase5.php`)

### Phase 6: Fraud Prevention, Admin Analytics & Chart.js Visualizations (Completed)
- [x] Executive factory loyalty analytics dashboard with operational KPIs (Customers, Claims, Circulation, Rates)
- [x] Time-series Chart.js trend visualizations (Claims vs Redemptions & Points Velocity)
- [x] Top Claimed Products league table by customer demand and points distributed
- [x] Real-time Fraud Monitoring console (`/admin/fraud`) tracking blocked IPs, failed claim bursts, and lockout logs
- [x] Administrative manual unblock capability with CSRF protection and audit logging
- [x] Searchable, filterable audit log viewer (`/admin/audit-logs`) with JSON payload inspector
- [x] Automated Phase 6 verification test suite with 21 assertions (`tests/test_phase6.php`)

---

## Prerequisites & Requirements

- **XAMPP for Windows** (or Linux/macOS equivalent) with **PHP 8.2+** and **MariaDB 10.4+**.
- Modern web browser (Chrome, Edge, Firefox, Safari).
- Composer is **NOT required** for Phase 1.

---

## Installation & Setup Instructions

Follow these simple, beginner-friendly steps to set up RewardBox on your local machine:

### Step 1: Clone or Place in XAMPP
Ensure the project is located inside your XAMPP `htdocs` folder:
```
C:\xampp\htdocs\rewardbox-loyalty-system
```

### Step 2: Environment Configuration
1. In the project root, a `.env.example` template is provided.
2. The local `.env` file is already pre-configured for standard XAMPP defaults:
   ```ini
   APP_NAME=RewardBox
   APP_ENV=development
   APP_URL=http://localhost/rewardbox-loyalty-system/public
   APP_DEBUG=true

   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=rewardbox
   DB_USERNAME=root
   DB_PASSWORD=

   SESSION_LIFETIME=1800
   ```
*(If your local MySQL root password is non-empty, update `DB_PASSWORD` in `.env` accordingly).*

### Step 3: Database Setup via phpMyAdmin
1. Open your browser and navigate to **phpMyAdmin**:
   ```
   http://localhost/phpmyadmin
   ```
2. Click on the **Databases** tab in the top navigation.
3. In the **Create database** field, enter:
   - Database name: `rewardbox`
   - Collation: `utf8mb4_unicode_ci`
4. Click **Create**.
5. Select the newly created `rewardbox` database from the left sidebar.
6. Click on the **Import** tab at the top.
7. Click **Choose File** and select:
   ```
   C:\xampp\htdocs\rewardbox-loyalty-system\database\schema.sql
   ```
8. Click **Import** at the bottom of the page.
9. *(Optional Demo Data)*: To import sample products, rewards, and demo accounts, repeat the import step using:
   ```
   C:\xampp\htdocs\rewardbox-loyalty-system\database\seed.sql
   ```

### Step 4: Launch Apache and MySQL
1. Open the **XAMPP Control Panel**.
2. Click **Start** next to **Apache**.
3. Click **Start** next to **MySQL**.
4. Ensure both modules display green indicators.

---

## How to Run and Test the Application

Once Apache and MySQL are running:

### 1. View Application Homepage
Open your web browser and navigate to:
```
http://localhost/rewardbox-loyalty-system/public/
```
*(Or via root redirect: `http://localhost/rewardbox-loyalty-system/`)*

### 2. View System Health & Database Diagnostics
Navigate to:
```
http://localhost/rewardbox-loyalty-system/public/health
```
This page performs a live database ping via PDO and confirms:
- Application status and environment
- PHP runtime version
- MariaDB connection status, active database name, and server version (without revealing sensitive passwords)

### 3. Automated JSON Health Check
For automated monitoring or CLI checks, access:
```
http://localhost/rewardbox-loyalty-system/public/api/health
```

### 4. Running the Built-in Automated Test Scripts
From your terminal in the project directory, run:
```bash
# Phase 1: Environment, router, view escaping, and database connectivity checks
php tests/test_phase1.php

# Phase 2: Authentication, BCRYPT hashing, CSRF tokens, rate limiter, and role guards
php tests/test_phase2.php

# Phase 3: Product CRUD, batch code generation, SHA-256 hashes, vector QR SVG, and packaging export
php tests/test_phase3.php
```

### 5. Application URLs & Navigation (Phases 1–3)
Once MariaDB and Apache are active:
- **Homepage:** `http://localhost/rewardbox-loyalty-system/public/`
- **System Health:** `http://localhost/rewardbox-loyalty-system/public/health`
- **Sign In Page:** `http://localhost/rewardbox-loyalty-system/public/login`
- **Customer Registration:** `http://localhost/rewardbox-loyalty-system/public/register`
- **Customer Dashboard:** `http://localhost/rewardbox-loyalty-system/public/customer/dashboard` *(Protected)*
- **Customer Claim Center:** `http://localhost/rewardbox-loyalty-system/public/claim` *(Protected)*
- **Customer Points History:** `http://localhost/rewardbox-loyalty-system/public/customer/history` *(Protected)*
- **Customer Rewards Store:** `http://localhost/rewardbox-loyalty-system/public/rewards` *(Protected)*
- **Customer Redemptions:** `http://localhost/rewardbox-loyalty-system/public/customer/redemptions` *(Protected)*
- **Admin Console:** `http://localhost/rewardbox-loyalty-system/public/admin/dashboard` *(Protected)*
- **Admin Products Catalog:** `http://localhost/rewardbox-loyalty-system/public/admin/products` *(Protected)*
- **Admin Code Batches:** `http://localhost/rewardbox-loyalty-system/public/admin/batches` *(Protected)*
- **Admin Rewards Catalog:** `http://localhost/rewardbox-loyalty-system/public/admin/rewards` *(Protected)*
- **Admin Customer Redemptions:** `http://localhost/rewardbox-loyalty-system/public/admin/redemptions` *(Protected)*
- **Admin Fraud & Security Monitor:** `http://localhost/rewardbox-loyalty-system/public/admin/fraud` *(Protected)*
- **Admin System Audit Logs:** `http://localhost/rewardbox-loyalty-system/public/admin/audit-logs` *(Protected)*

---

## Manufacturing Packaging & Code Export Process

RewardBox resolves the physical retail tampering dilemma through a **two-factor packaging architecture**:

```
+-----------------------------------------------------------------------------------------+
|                                    PHYSICAL PRODUCT BOX                                 |
|                                                                                         |
|   [EXTERIOR PACKAGING / STICKER]                     [INTERIOR CONCEALED LABEL]         |
|   Public QR Code:                                    Concealed Secret Claim Code:       |
|   https://domain/claim?box_uid=BOX-8F21A79B3D4E      RB-984F-21A7-67D2                  |
|   (Directs to portal; safe if viewed in retail store) (Concealed under scratch-off/seal)|
+-----------------------------------------------------------------------------------------+
```

1. **Lot Generation:** Factory admin selects an active product model and specifies quantity (1–500 boxes).
2. **Cryptographic Entropy:** `CodeGeneratorService` produces CSPRNG codes (`RB-XXXX-XXXX-XXXX`) and unique public box identifiers (`BOX-XXXX...`).
3. **Irreversible Database Hashing:** The database stores `secret_code_hash = hash('sha256', $secretCode)`. Plaintext codes are **never** stored in the database.
4. **Manufacturing Export:** 
   - **CSV Download (`/admin/batches/download-csv?id=X`):** Provides a standard CSV with columns `Box UID`, `Public QR Claim URL`, `Concealed Secret Code`, `Prefix`, `SKU`, `Product`, `Points`.
   - **Printable Card Sheet (`/admin/batches/print-packaging?id=X`):** Printable sheet of box inserts formatted with vector SVG QR codes and scratch-off panels.

---

## Demo Credentials

*(Available after importing `database/seed.sql` in Phase 2)*

| Role | Email | Password | Default Points |
| :--- | :--- | :--- | :--- |
| **Factory Administrator** | `admin@rewardbox.local` | `Admin@123` | N/A |
| **Verified Customer** | `customer@rewardbox.local` | `Customer@123` | 50 Points |

---

## Project Architecture & Directory Structure

```
rewardbox-loyalty-system/
├── .env.example             # Safe environment variable template
├── .gitignore               # Excludes secrets, temporary files, and uploads
├── README.md                # Main documentation and setup guide
├── ASSUMPTIONS.md           # Business and technical decisions log
├── ARCHITECTURE.md          # Technical design, component overview, and data flows
├── TESTING.md               # Test cases, security verification, and results
├── AI_LOG.md                # Transparent record of AI interactions and bug fixes
│
├── config/                  # Configuration definitions
│   ├── app.php              # Application settings (session, timezone)
│   ├── database.php         # PDO connection parameters
│   └── constants.php        # Roles, statuses, and ledger transaction enums
│
├── database/                # Database definitions for phpMyAdmin
│   ├── schema.sql           # Complete relational schema (InnoDB, foreign keys, indexes)
│   └── seed.sql             # Optional initial accounts, products, and rewards
│
├── src/                     # Core application source code
│   ├── bootstrap.php        # Application bootstrap & PSR-4 autoloader
│   ├── Core/                # Framework-independent architectural components
│   │   ├── Config.php       # Dot-notation configuration reader
│   │   ├── Database.php     # Singleton PDO wrapper & transaction manager
│   │   ├── Env.php          # Native .env parser
│   │   ├── Request.php      # HTTP request encapsulation & subfolder normalizer
│   │   ├── Response.php     # HTTP response helper (JSON, HTML, redirects)
│   │   ├── Router.php       # Clean URL routing engine with 404/500 handling
│   │   ├── Session.php      # Secure session manager (HttpOnly, SameSite)
│   │   └── View.php         # PHP view renderer with layout support
│   └── Helpers/
│       └── functions.php    # Global XSS escape e() and URL helper url()
│
├── views/                   # Template views
│   ├── layouts/
│   │   └── base.php         # Responsive Bootstrap 5 master layout
│   ├── home/
│   │   └── index.php        # Landing and Phase 1 status overview
│   └── health/
│       └── index.php        # Real-time health diagnostic dashboard
│
├── public/                  # Web server document root
│   ├── .htaccess            # Apache rewrite rules & sensitive file protection
│   ├── index.php            # Front controller (single entry point)
│   └── uploads/             # User and reward assets (.gitkeep preserved)
│
└── tests/                   # Verification test suites
    ├── test_phase1.php      # Phase 1 automated regression & component check (9 tests)
    ├── test_phase2.php      # Phase 2 auth & security check (27 tests)
    ├── test_phase3.php      # Phase 3 products, CSPRNG & QR check (26 tests)
    ├── test_phase4.php      # Phase 4 code claims & points ledger check (27 tests)
    ├── test_phase5.php      # Phase 5 rewards catalogue & redemptions check (26 tests)
    └── test_phase6.php      # Phase 6 analytics, fraud monitor & audit check (21 tests)
```

---

## Testing & Quality Assurance

All architectural components in Phases 1, 2, 3, 4, 5, and 6 have been verified with automated checks (136 passing tests total). To run all test suites:

```bash
php tests/test_phase1.php
php tests/test_phase2.php
php tests/test_phase3.php
php tests/test_phase4.php
php tests/test_phase5.php
php tests/test_phase6.php
```

For full test case descriptions, edge-case evaluations, and reproduction steps, see [TESTING.md](file:///c:/xampp/htdocs/rewardbox-loyalty-system/TESTING.md).

---

## Documentation Roadmap

- **[ASSUMPTIONS.md](file:///c:/xampp/htdocs/rewardbox-loyalty-system/ASSUMPTIONS.md):** Business rules, QR code logic, ledger holding mechanics.
- **[ARCHITECTURE.md](file:///c:/xampp/htdocs/rewardbox-loyalty-system/ARCHITECTURE.md):** Architectural design, database ER diagram, security plan.
- **[TESTING.md](file:///c:/xampp/htdocs/rewardbox-loyalty-system/TESTING.md):** Executed tests, security audits, and bug resolution logs.
- **[AI_LOG.md](file:///c:/xampp/htdocs/rewardbox-loyalty-system/AI_LOG.md):** Honest log of AI interactions, mistakes discovered, and corrections made.
