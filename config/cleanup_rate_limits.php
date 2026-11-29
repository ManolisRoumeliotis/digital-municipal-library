<?php

declare(strict_types=1);

/**
 * Project: Digital Municipal Library
 * Module: CN5006
 * File: cleanup_rate_limits.php
 * Purpose: Remove expired security records.
 */

// Allow command-line execution only.

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden Action');
}

require_once __DIR__ . '/../classes/LoginRateLimiter.php';

try {

    $rateLimiter = new LoginRateLimiter();

    $deleted = $rateLimiter->cleanupExpired();

    echo "SECURITY CLEANUP SUCCESSFUL" . PHP_EOL;

    echo "Deleted records: " . $deleted . PHP_EOL;

    exit(0);

} catch (Throwable $e) {

    fwrite(
        STDERR,
        "SECURITY CLEANUP FAILED" . PHP_EOL
    );

    exit(1);
}

