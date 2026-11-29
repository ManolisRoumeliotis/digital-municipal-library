<?php

declare(strict_types=1);

/**
 * Project: Digital Municipal Library
 * Module: CN5006 - Web & Mobile Applications Development
 * File: Auth.php
 * Purpose: Authentication, registration and role-based
 * access control.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/csrf.php';

final class Auth
{
    private PDO $pdo;

    private const BASE_URL = '/CN5006/prototype/';

    private const REGISTRATION_CODES = [
        'member' => 'MEMB2026',
        'librarian' => 'LIBR2026'
    ];

    /**
     * Initialise the database connection and session.
     */
    public function __construct()
    {
        startSecureSession();

        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new RuntimeException(
                'Session unavailable.'
            );
        }

        $this->pdo = getDatabaseConnection();
    }

    /**
     * Register a new member or librarian.
     */
    public function register(
        string $username,
        string $email,
        string $password,
        string $role,
        string $registrationCode
    ): bool {
        $username = trim($username);
        $email = trim($email);
        $role = trim($role);
        $registrationCode = trim($registrationCode);

        // Validate username.

        if (!preg_match(
            '/^[a-zA-Z0-9_]{3,50}$/',
            $username
        )) {
            throw new InvalidArgumentException(
                'Username must contain 3 to 50 letters, numbers or underscores.'
            );
        }

        // Validate email address.

        if (strlen($email) > 254 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException(
                'Invalid email address.'
            );
        }

        // Validate password.

        if (strlen($password) < 12 ||
            strlen($password) > 72 ||
            str_contains($password, "\0")) {
            throw new InvalidArgumentException(
                'Password must be between 12 and 72 bytes.'
            );
        }

        // Validate selected role.

        if (!array_key_exists(
            $role,
            self::REGISTRATION_CODES
        )) {
            throw new InvalidArgumentException(
                'Invalid user role.'
            );
        }

        // Validate the special registration code.

        if (!hash_equals(
            self::REGISTRATION_CODES[$role],
            $registrationCode
        )) {
            throw new InvalidArgumentException(
                'Invalid registration code.'
            );
        }

        // Hash password before database storage.

        $passwordHash = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        $sql = "
            INSERT INTO users (
                role_id,
                username,
                email,
                password_hash
            )
            SELECT
                role_id,
                :username,
                :email,
                :password_hash
            FROM roles
            WHERE role_name = :role_name
        ";

        try {
            $stmt = $this->pdo->prepare($sql);

            $stmt->execute([
                'username' => $username,
                'email' => $email,
                'password_hash' => $passwordHash,
                'role_name' => $role
            ]);

            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException(
                    'Selected role is unavailable.'
                );
            }

            return true;

        } catch (PDOException $e) {

            // Handle duplicate username or email.

            if ($e->getCode() === '23000'
                && (int) ($e->errorInfo[1] ?? 0) === 1062) {
                return false;
            }

            throw $e;
        }
    }

    /**
     * Authenticate a user using email and password.
     */
    public function login(
        string $email,
        string $password
    ): bool {
        $email = trim($email);

        if (strlen($email) > 254 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        if ($password === '' ||
            strlen($password) > 72 ||
            str_contains($password, "\0")) {
            return false;
        }

        $sql = "
            SELECT
                u.user_id,
                u.username,
                u.email,
                u.password_hash,
                u.role_id,
                r.role_name
            FROM users u
            INNER JOIN roles r
                ON u.role_id = r.role_id
            WHERE u.email = :email
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'email' => $email
        ]);

        $user = $stmt->fetch();

        if (!$user || !password_verify(
                $password,
                $user['password_hash']
            )) {
            return false;
        }

        if (!in_array(
            $user['role_name'],
            ['member', 'librarian'],
            true
        )) {
            return false;
        }

        // Regenerate session ID to prevent session fixation.

        if (!session_regenerate_id(true)) {
            throw new RuntimeException(
                'Session regeneration failed.'
            );
        }

        // Remove previous session data.

        $_SESSION = [];

        // Store required session information.

        $_SESSION['user_id'] = (int) $user['user_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role_id'] = (int) $user['role_id'];
        $_SESSION['role_name'] = $user['role_name'];

        // Generate a new CSRF token.

        $_SESSION['csrf_token'] =
            bin2hex(random_bytes(32));

        $_SESSION['login_time'] = time();

        return true;
    }

    /**
     * Retrieve the currently authenticated user.
     */
    public function currentUser(): ?array
    {
        if (!isset($_SESSION['user_id'])) {
            return null;
        }

        $sql = "
            SELECT
                u.user_id,
                u.username,
                u.email,
                u.role_id,
                r.role_name
            FROM users u
            INNER JOIN roles r
                ON u.role_id = r.role_id
            WHERE u.user_id = :user_id
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'user_id' => $_SESSION['user_id']
        ]);

        $user = $stmt->fetch();

        if (!$user || !in_array(
                $user['role_name'],
                ['member', 'librarian'],
                true
            )) {
            return null;
        }

        return $user;
    }

    /**
     * Check whether the user is authenticated.
     */
    public function isLoggedIn(): bool
    {
        return $this->currentUser() !== null;
    }

    /**
     * Check whether the user has the specified role.
     */
    public function hasRole(string $role): bool
    {
        $user = $this->currentUser();

        return $user !== null
            && $user['role_name'] === $role;
    }

    /**
     * Restrict access to authenticated users.
     */
    public function requireLogin(): void
    {
        if (!$this->isLoggedIn()) {
            header(
                'Location: ' . self::BASE_URL . 'login.php'
            );

            exit;
        }
    }

    /**
     * Restrict access to users with the specified role.
     */
    public function requireRole(string $role): void
    {
        $user = $this->currentUser();

        if ($user === null) {
            header(
                'Location: ' . self::BASE_URL . 'login.php'
            );

            exit;
        }

        if ($user['role_name'] !== $role) {
            http_response_code(403);

            exit('Forbidden Action');
        }
    }

    /**
     * Destroy the authenticated session.
     */
    public function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {

            $params = session_get_cookie_params();

            setcookie(session_name(), '', [
                'expires' => time() - 3600,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite']
            ]);
        }

        session_destroy();
    }
}
