<?php

declare(strict_types=1);

/**
 * Project: Digital Municipal Library
 * Module: CN5006 - Web & Mobile Applications Development
 * File: logout.php
 * Purpose: Secure user logout.
 */

require_once __DIR__ . '/classes/Auth.php';

header('Cache-Control: no-store');

// Allow only POST requests.

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header('Allow: POST');

    http_response_code(405);

    exit('Method Not Allowed');
}

// Validate the CSRF token.

requireValidCsrfToken();

try {

    $auth = new Auth();

    // Destroy the authenticated session.

    $auth->logout();

    // Redirect the user to the public homepage.

    header('Location: index.php', true, 303);

    exit;

} catch (Throwable $e) {

    error_log(
        'Logout failed: ' . get_class($e)
    );

    http_response_code(503);

    exit('Logout is temporarily unavailable.');
}

