<?php

declare(strict_types=1);

namespace RewardBox\Controllers;

use RewardBox\Core\Request;
use RewardBox\Core\Response;
use RewardBox\Core\Session;
use RewardBox\Core\View;
use RewardBox\Services\AuthService;

/**
 * Class AuthController
 * Handles user authentication lifecycle: registration, login, and logout.
 */
class AuthController
{
    private AuthService $authService;

    public function __construct()
    {
        $this->authService = new AuthService();
    }

    /**
     * Display the login form.
     */
    public function showLogin(Request $request): Response
    {
        $html = View::render('auth/login', [
            'title'     => 'Sign In – RewardBox',
            'activeNav' => 'login',
        ], 'base');

        return Response::html($html);
    }

    /**
     * Process a login submission.
     */
    public function processLogin(Request $request): Response
    {
        $email    = (string)$request->post('email', '');
        $password = (string)$request->post('password', '');
        $ip       = (string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');

        $result = $this->authService->login($email, $password, $ip);

        if (!$result['success']) {
            Session::flash('error', $result['error']);
            Session::flash('old_inputs', ['email' => $email]);
            return Response::redirect(url('/login'));
        }

        $user = $result['user'];
        Session::flash('success', "Welcome back, {$user['name']}!");

        // Handle intended URL if set (e.g. from bookmark or auth redirect)
        $intendedUrl = Session::get('intended_url');
        if ($intendedUrl) {
            Session::remove('intended_url');
            return Response::redirect($intendedUrl);
        }

        // Direct to appropriate role dashboard
        if ($user['role'] === ROLE_ADMIN) {
            return Response::redirect(url('/admin/dashboard'));
        }

        return Response::redirect(url('/customer/dashboard'));
    }

    /**
     * Display the registration form.
     */
    public function showRegister(Request $request): Response
    {
        $html = View::render('auth/register', [
            'title'     => 'Customer Registration – RewardBox',
            'activeNav' => 'register',
        ], 'base');

        return Response::html($html);
    }

    /**
     * Process a customer registration submission.
     */
    public function processRegister(Request $request): Response
    {
        $result = $this->authService->registerCustomer($request->all());

        if (!$result['success']) {
            Session::flash('errors', $result['errors']);
            Session::flash('old_inputs', [
                'name'  => $request->post('name'),
                'email' => $request->post('email'),
                'phone' => $request->post('phone'),
            ]);
            return Response::redirect(url('/register'));
        }

        Session::flash('success', 'Account created successfully! Welcome to your RewardBox loyalty dashboard.');
        return Response::redirect(url('/customer/dashboard'));
    }

    /**
     * Log out the current user and redirect to login.
     */
    public function logout(Request $request): Response
    {
        $this->authService->logout();
        Session::flash('success', 'You have been logged out securely.');
        return Response::redirect(url('/login'));
    }
}
