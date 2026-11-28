<?php

declare(strict_types=1);

// Application Constants for RewardBox

// User Roles
if (!defined('ROLE_CUSTOMER')) {
    define('ROLE_CUSTOMER', 'customer');
}
if (!defined('ROLE_ADMIN')) {
    define('ROLE_ADMIN', 'admin');
}

// User Statuses
if (!defined('USER_STATUS_ACTIVE')) {
    define('USER_STATUS_ACTIVE', 'active');
}
if (!defined('USER_STATUS_SUSPENDED')) {
    define('USER_STATUS_SUSPENDED', 'suspended');
}

// Product Code Statuses
if (!defined('CODE_STATUS_ACTIVE')) {
    define('CODE_STATUS_ACTIVE', 'active');
}
if (!defined('CODE_STATUS_CLAIMED')) {
    define('CODE_STATUS_CLAIMED', 'claimed');
}
if (!defined('CODE_STATUS_REVOKED')) {
    define('CODE_STATUS_REVOKED', 'revoked');
}

// Points Ledger Transaction Types
if (!defined('LEDGER_EARNED_CLAIM')) {
    define('LEDGER_EARNED_CLAIM', 'earned_claim');
}
if (!defined('LEDGER_REDEEMED_HOLD')) {
    define('LEDGER_REDEEMED_HOLD', 'redeemed_hold');
}
if (!defined('LEDGER_REDEEMED_FULFILL')) {
    define('LEDGER_REDEEMED_FULFILL', 'redeemed_fulfill');
}
if (!defined('LEDGER_REDEEMED_REFUND')) {
    define('LEDGER_REDEEMED_REFUND', 'redeemed_refund');
}
if (!defined('LEDGER_ADMIN_ADJUST')) {
    define('LEDGER_ADMIN_ADJUST', 'admin_adjustment');
}

// Redemption Statuses
if (!defined('REDEMPTION_PENDING')) {
    define('REDEMPTION_PENDING', 'pending');
}
if (!defined('REDEMPTION_APPROVED')) {
    define('REDEMPTION_APPROVED', 'approved');
}
if (!defined('REDEMPTION_REJECTED')) {
    define('REDEMPTION_REJECTED', 'rejected');
}
if (!defined('REDEMPTION_FULFILLED')) {
    define('REDEMPTION_FULFILLED', 'fulfilled');
}
