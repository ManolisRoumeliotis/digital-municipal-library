<?php

declare(strict_types=1);

/**
 * Project: Digital Municipal Library
 * Module: CN5006
 * Purpose: Secure PHP session configuration
 */

function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');

    $isHttps = !empty($_SERVER['HTTPS'])
        && $_SERVER['HTTPS'] !== 'off';

    session_name('DML_SESSION');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/CN5006/prototype/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}
