<?php

declare(strict_types=1);

namespace RewardBox\Services;

use PDO;
use RewardBox\Core\Database;
use RewardBox\Core\Session;

/**
 * Class AuthService
 * Handles customer registration, authentication, password verification, and session state.
 */
class AuthService
{
    /**
     * Register a new customer account.
     *
     * @param array $data Form submission data [name, email, phone, password, password_confirmation]
     * @return array ['success' => bool, 'user' => ?array, 'errors' => array]
     */
    public function registerCustomer(array $data): array
    {
        $name     = trim((string)($data['name'] ?? ''));
        $email    = strtolower(trim((string)($data['email'] ?? '')));
        $phone    = trim((string)($data['phone'] ?? ''));
        $password = (string)($data['password'] ?? '');
        $confirm  = (string)($data['password_confirmation'] ?? '');

        $errors = [];

        // 1. Validation rules
        if ($name === '' || mb_strlen($name) < 2) {
            $errors['name'] = 'Full name is required and must be at least 2 characters.';
        } elseif (mb_strlen($name) > 100) {
            $errors['name'] = 'Full name must not exceed 100 characters.';
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'A valid email address is required.';
        } elseif (mb_strlen($email) > 150) {
            $errors['email'] = 'Email address must not exceed 150 characters.';
        } else {
            // Check uniqueness in database
            if ($this->emailExists($email)) {
                $errors['email'] = 'This email address is already registered. Please log in instead.';
            }
        }

        if ($phone !== '' && mb_strlen($phone) > 20) {
            $errors['phone'] = 'Phone number must not exceed 20 characters.';
        }

        if (strlen($password) < 8) {
            $errors['password'] = 'Password must be at least 8 characters long.';
        }

        if ($password !== $confirm) {
            $errors['password_confirmation'] = 'Password confirmation does not match.';
        }

        if (!empty($errors)) {
            return [
                'success' => false,
                'user'    => null,
                'errors'  => $errors,
            ];
        }

        // 2. Hash password with bcrypt
        $passwordHash = password_hash($password, PASSWORD_BCRYPT);

        // 3. Insert into database
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('
            INSERT INTO users (name, email, phone, password_hash, role, status, current_points_balance)
            VALUES (:name, :email, :phone, :password_hash, :role, :status, 0)
        ');
        $stmt->execute([
            ':name'          => $name,
            ':email'         => $email,
            ':phone'         => $phone ?: null,
            ':password_hash' => $passwordHash,
            ':role'          => ROLE_CUSTOMER,
            ':status'        => USER_STATUS_ACTIVE,
        ]);

        $userId = (int)$db->lastInsertId();

        $user = [
            'id'                     => $userId,
            'name'                   => $name,
            'email'                  => $email,
            'phone'                  => $phone ?: null,
            'role'                   => ROLE_CUSTOMER,
            'status'                 => USER_STATUS_ACTIVE,
            'current_points_balance' => 0,
        ];

        // 4. Log in immediately
        Session::regenerate();
        Session::set('user', $user);

        return [
            'success' => true,
            'user'    => $user,
            'errors'  => [],
        ];
    }

    /**
     * Authenticate a user by email and password with rate limiting.
     *
     * @param string $email
     * @param string $password
     * @param string $ip Client IP address for rate limiting
     * @return array ['success' => bool, 'user' => ?array, 'error' => ?string]
     */
    public function login(string $email, string $password, string $ip): array
    {
        $email = strtolower(trim($email));

        // 1. Check Rate Limiter (Max 5 attempts in 15 minutes)
        if (RateLimiterService::tooManyAttempts('login', $ip, 5, 900)) {
            $remaining = RateLimiterService::availableIn('login', $ip);
            $minutes = max(1, (int)ceil($remaining / 60));
            return [
                'success' => false,
                'user'    => null,
                'error'   => "Too many failed login attempts. For security, your IP is temporarily blocked. Please try again in {$minutes} minute(s).",
            ];
        }

        if ($email === '' || $password === '') {
            return [
                'success' => false,
                'user'    => null,
                'error'   => 'Please enter both email address and password.',
            ];
        }

        // 2. Fetch user by email
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('
            SELECT id, name, email, phone, password_hash, role, status, current_points_balance 
            FROM users 
            WHERE email = :email 
            LIMIT 1
        ');
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        // 3. Verify password
        if (!$user || !password_verify($password, $user['password_hash'])) {
            RateLimiterService::hit('login', $ip);
            return [
                'success' => false,
                'user'    => null,
                'error'   => 'Invalid email address or password.',
            ];
        }

        // 4. Check account status
        if ($user['status'] === USER_STATUS_SUSPENDED) {
            return [
                'success' => false,
                'user'    => null,
                'error'   => 'Your account has been suspended. Please contact administrator support.',
            ];
        }

        // 5. Successful login: clear rate limiting and regenerate session
        RateLimiterService::clear('login', $ip);
        Session::regenerate();

        $safeUser = [
            'id'                     => (int)$user['id'],
            'name'                   => (string)$user['name'],
            'email'                  => (string)$user['email'],
            'phone'                  => $user['phone'] ? (string)$user['phone'] : null,
            'role'                   => (string)$user['role'],
            'status'                 => (string)$user['status'],
            'current_points_balance' => (int)$user['current_points_balance'],
        ];

        Session::set('user', $safeUser);

        return [
            'success' => true,
            'user'    => $safeUser,
            'error'   => null,
        ];
    }

    /**
     * Terminate the authenticated session.
     */
    public function logout(): void
    {
        Session::destroy();
    }

    /**
     * Check if an email is already registered in the users table.
     */
    public function emailExists(string $email): bool
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        return (bool)$stmt->fetchColumn();
    }
}
