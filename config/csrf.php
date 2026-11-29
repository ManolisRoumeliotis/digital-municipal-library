<?php

declare(strict_types=1);

/**
 * Project: Digital Municipal Library
 * Module: CN5006
 * Purpose: CSRF protection
 */

require_once __DIR__ . '/session.php';

function generateCsrfToken(): string
{
    startSecureSession();

    if (session_status() !== PHP_SESSION_ACTIVE) {
        throw new RuntimeException('Session unavailable.');
    }

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function validateCsrfToken(mixed $token): bool
{
    startSecureSession();

    return session_status() === PHP_SESSION_ACTIVE
        && is_string($token)
        && $token !== ''
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function requireValidCsrfToken(): void
{
    if (!validateCsrfToken($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Invalid CSRF token.');
    }
}
