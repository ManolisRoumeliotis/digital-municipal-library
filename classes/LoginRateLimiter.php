<?php

declare(strict_types=1);

/**
 * Project: Digital Municipal Library
 * Module: CN5006 - Web & Mobile Applications Development
 * File: LoginRateLimiter.php
 * Purpose: Database-backed login rate limiting.
 */

require_once __DIR__ . '/../config/database.php';

final class LoginRateLimiter
{
    private PDO $pdo;

    private const EMAIL_IP_LIMIT = 5;
    private const IP_LIMIT = 30;
    private const WINDOW_SECONDS = 900;

    public function __construct()
    {
        $this->pdo = getDatabaseConnection();
    }

    /**
     * Reserve a login attempt.
     *
     * Returns 0 when allowed or the number
     * of seconds remaining until another
     * attempt is permitted.
     */
    public function reserveAttempt(
        string $email,
        string $ip
    ): int {
        $email = strtolower(trim($email));

        $packedIp = inet_pton($ip);

        if ($packedIp === false) {
            throw new InvalidArgumentException(
                'Invalid IP address.'
            );
        }

        $ip = bin2hex($packedIp);

        $ipKey = hash(
            'sha256',
            'ip:' . $ip
        );

        $emailIpKey = hash(
            'sha256',
            'email-ip:' . $email . ':' . $ip
        );

        $this->pdo->beginTransaction();

        try {

            // Check the IP-wide limit first.

            $retryAfter = $this->consumeBucket(
                $ipKey,
                self::IP_LIMIT
            );

            if ($retryAfter === 0) {

                // Check the email and IP limit.

                $retryAfter = $this->consumeBucket(
                    $emailIpKey,
                    self::EMAIL_IP_LIMIT
                );
            }

            $this->pdo->commit();

            return $retryAfter;

        } catch (Throwable $e) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Atomically check and update a rate-limit bucket.
     */
    private function consumeBucket(
        string $key,
        int $limit
    ): int {
        $sql = "
            INSERT INTO login_rate_limits (
                rate_key,
                attempts,
                window_started_at
            )
            VALUES (
                :rate_key,
                0,
                UTC_TIMESTAMP(6)
            )
            ON DUPLICATE KEY UPDATE
                rate_key = rate_key
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'rate_key' => $key
        ]);

        // Lock the record during verification.

        $sql = "
            SELECT
                attempts,

                TIMESTAMPDIFF(
                    MICROSECOND,
                    window_started_at,
                    UTC_TIMESTAMP(6)
                ) AS elapsed_microseconds

            FROM login_rate_limits

            WHERE rate_key = :rate_key

            FOR UPDATE
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'rate_key' => $key
        ]);

        $record = $stmt->fetch();

        if (!$record) {
            throw new RuntimeException(
                'Rate limit record unavailable.'
            );
        }

        $attempts = (int) $record['attempts'];

        $elapsed = max(
            0,
            (int) $record['elapsed_microseconds']
        );

        $window = self::WINDOW_SECONDS * 1000000;

        // Reset an expired time window.

        if ($elapsed >= $window) {

            $sql = "
                UPDATE login_rate_limits

                SET attempts = 1,
                    window_started_at = UTC_TIMESTAMP(6)

                WHERE rate_key = :rate_key
            ";

            $stmt = $this->pdo->prepare($sql);

            $stmt->execute([
                'rate_key' => $key
            ]);

            return 0;
        }

        // Reject attempts exceeding the limit.

        if ($attempts >= $limit) {

            return max(
                1,
                (int) ceil(
                    ($window - $elapsed) / 1000000
                )
            );
        }

        // Record the permitted login attempt.

        $sql = "
            UPDATE login_rate_limits

            SET attempts = attempts + 1

            WHERE rate_key = :rate_key
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'rate_key' => $key
        ]);

        return 0;
    }

    /**
     * Remove expired rate-limit records.
     */
    public function cleanupExpired(): int
    {
        $sql = "
            DELETE FROM login_rate_limits

            WHERE window_started_at <
                UTC_TIMESTAMP(6) - INTERVAL 1 DAY
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute();

        return $stmt->rowCount();
    }
}

