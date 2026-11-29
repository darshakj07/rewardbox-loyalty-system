# ASSUMPTIONS.md – RewardBox System Assumptions & Architectural Decisions

This document records the foundational assumptions, domain decisions, and business rules adopted for **RewardBox**. These decisions clarify areas where the assignment specification allows multiple implementation paths.

---

## 1. Physical Packaging & QR Code Mechanism

- **Assumption:** Each product box contains **two distinct identifiers**:
  1. **An Exterior Public Box QR Code:** Printed on the outer carton or insert. When scanned by a customer's smartphone or entered into a browser, it opens the application's claim URL (`/claim?box_uid=...`). It does **not** contain or reveal the redeemable secret code.
  2. **An Interior Concealed Secret Claim Code:** Printed inside the packaging (e.g., under a scratch-off layer or inner seal). Customers must manually enter this secret code on the claim screen to complete points verification.
- **Rationale:** The assignment specification explicitly states: *"The QR code must not expose the redeemable secret code directly. The redeemable code should be concealed inside the packaging."* This two-factor physical packaging design prevents retail tampering or unauthorized scanning prior to purchase.

---

## 2. Customer Authentication & Points Attribution

- **Assumption:** Customers **must be registered and logged into an active account** to claim product points.
- **Rationale:** Anonymous or guest claiming would create orphaned points or require fragile session-based cookies. Enforcing authentication ensures points are permanently recorded to an immutable ledger linked to a verified user profile.
- **Unauthenticated Flow:** If an unauthenticated user scans the exterior QR code, the system stores the public box reference in the session and redirects the user to the login/register screen, then redirects back to the claim screen upon successful login.

---

## 3. Points Redemption Holding & Release Mechanics

- **Assumption:** Submitting a reward redemption request transitions through four distinct states:
  - `pending` $\rightarrow$ Points are immediately deducted from the user's available balance and placed on `redeemed_hold`. Stock quantity is decremented to prevent over-allocation.
  - `approved` $\rightarrow$ Admin confirms the order is valid and queued for packaging. Points remain held.
  - `rejected` $\rightarrow$ Admin rejects the request (e.g. invalid shipping address). The held points are refunded back to the customer's ledger via a `redeemed_refund` transaction, and reward stock is replenished.
  - `fulfilled` $\rightarrow$ The item is shipped or digital voucher dispatched. The held transaction is finalized as `redeemed_fulfill`.
- **Rationale:** Without an immediate hold upon submission, a customer with 100 points could open three concurrent browser tabs and submit three 100-point reward requests before an administrator has reviewed any of them. The hold mechanism eliminates double-spending race conditions.

---

## 4. Cryptographic Claim Code Storage & Hashing

- **Assumption:** Secret claim codes are generated using cryptographically secure pseudo-random bytes (`random_bytes`), but the database only stores the **SHA-256 hash** (`secret_code_hash`) alongside an optional non-sensitive 4-character prefix for customer support references.
- **Rationale:** Even if the database is exposed or dumped, the unredeemed secret codes cannot be reversed or stolen. The actual redeemable codes are only exposed once during the batch export (CSV / print packaging generation) by the factory administrator.

---

## 5. Points System Precision & Whole Integers

- **Assumption:** Points are stored and calculated strictly as non-negative whole integers (`INT UNSIGNED`).
- **Rationale:** Loyalty points for industrial boxes do not require fractional or floating-point decimals. Integer math avoids IEEE 754 floating-point rounding errors and simplifies ledger balance recalculation.

---

## 6. Database Setup via phpMyAdmin (Zero Migration Frameworks)

- **Assumption:** The database setup must remain straightforward for evaluation and deployment on standard XAMPP without requiring third-party migration tools (e.g., Phinx, Doctrine, or Laravel Artisan).
- **Rationale:** The complete schema is maintained in `database/schema.sql` and demo data in `database/seed.sql`, allowing any evaluator or developer to import the database into phpMyAdmin in under 60 seconds.

---

## 7. URL Routing & Subfolder Compatibility in XAMPP

- **Assumption:** The project may be run either as a virtual host root (`http://rewardbox.local/`) or directly inside the standard XAMPP web root subfolder (`http://localhost/rewardbox-loyalty-system/public/`).
- **Rationale:** The Core `Request` and `Router` classes implement dynamic script path normalization (`normalizePath()`), ensuring all routes match correctly regardless of Apache's subfolder configuration.

---

## 8. Role-Based Access Control (RBAC)

- **Assumption:** The system defines two primary roles stored in the `users.role` enum:
  - `customer`: Access to personal dashboard, code claim, points ledger, reward catalog, redemption tracking, and profile updates.
  - `admin`: Access to factory analytics, product catalog, batch code generation/export, customer management, reward inventory, redemption approval/fulfillment, fraud monitoring, and audit logs.
- **Rationale:** Separation of concerns is enforced via middleware/guards in the controller dispatch loop rather than complex external RBAC packages.

---

## 9. Batch Generation Limits & Performance Scaling

- **Assumption:** The code batch generation form imposes a minimum of 1 and a maximum of 500 codes per batch operation.
- **Rationale:** Web requests on default PHP configurations are bounded by `max_execution_time = 30` seconds. Generating, hashing, and chunk-inserting up to 500 items runs in under 150 milliseconds on standard MariaDB installations, avoiding timeouts while accommodating typical manufacturing lot sizes. Larger requirements can execute across multiple lots.

---

## 10. Packaging Export Plaintext Lifecycle

- **Assumption:** Plaintext secret claim codes exist in application memory solely during the initial batch generation and are immediately streamed to the factory owner via packaging CSV export or printable insert sheets.
- **Rationale:** The database stores strictly irreversible SHA-256 hashes (`secret_code_hash`). No background cron, database administrator, or leaked backup can reconstruct unredeemed codes. Plaintext codes are discarded from session storage after manufacturing download.
