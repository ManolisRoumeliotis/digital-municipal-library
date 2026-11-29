<?php

declare(strict_types=1);

/**
 * Project: Digital Municipal Library
 * Module: CN5006 - Web & Mobile Applications Development
 * File: login.php
 * Purpose: Secure authentication with login rate limiting.
 */

require_once __DIR__ . '/classes/Auth.php';
require_once __DIR__ . '/classes/LoginRateLimiter.php';

startSecureSession();

header('Cache-Control: no-store');

$error = '';
$email = '';

function postValue(string $key): string
{
    $value = $_POST[$key] ?? '';

    return is_string($value) ? $value : '';
}

function escapeHtml(string $value): string
{
    return htmlspecialchars(
        $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// Process login request.

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    requireValidCsrfToken();

    $email = trim(postValue('email'));
    $password = postValue('password');

    try {

        $ip = $_SERVER['REMOTE_ADDR'] ?? '';

        // Check login rate limits before authentication.

        $rateLimiter = new LoginRateLimiter();

        $retryAfter = $rateLimiter->reserveAttempt(
            $email,
            $ip
        );

        if ($retryAfter > 0) {

            http_response_code(429);

            header('Retry-After: ' . $retryAfter);

            $minutes = max(
                1,
                (int) ceil($retryAfter / 60)
            );

            $error =
                'Υπερβολικά πολλές προσπάθειες σύνδεσης. Δοκιμάστε ξανά σε '
                . $minutes
                . ($minutes === 1 ? ' λεπτό.' : ' λεπτά.');

        } else {

            // Authenticate only when the attempt is allowed.

            $auth = new Auth();

            if ($auth->login($email, $password)) {

                header(
                    'Location: dashboard.php',
                    true,
                    303
                );

                exit;
            }

            $error = 'Λανθασμένη διεύθυνση email ή κωδικός πρόσβασης.';
        }

    } catch (Throwable $e) {

        error_log(
            'Login failed: ' . get_class($e)
        );

        http_response_code(503);

        $error = 'Η σύνδεση δεν είναι προσωρινά διαθέσιμη. Δοκιμάστε ξανά αργότερα.';
    }
}

$csrfToken = generateCsrfToken();

?>
<!DOCTYPE html>
<html lang="el">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Σύνδεση | Δημοτική Βιβλιοθήκη</title>
    <link rel="stylesheet" href="assets/css/home.css">
    <link rel="stylesheet" href="assets/css/auth.css">
</head>
<body class="home-page auth-page">
<a class="skip-link" href="#main-content">Μετάβαση στο κύριο περιεχόμενο</a>
<header class="site-header">
    <div class="container header-inner">
        <a class="site-brand" href="index.php" aria-label="Δημοτική Βιβλιοθήκη – Αρχική">
            <span class="brand-mark" aria-hidden="true">ΔΒ</span>
            <span class="brand-name">Δημοτική Βιβλιοθήκη</span>
        </a>
        <nav class="site-nav" aria-label="Κύρια πλοήγηση">
            <a href="index.php">Αρχική</a>
            <a href="login.php" aria-current="page">Σύνδεση</a>
            <a class="button button-primary" href="register.php">Εγγραφή</a>
        </nav>
    </div>
</header>
<main id="main-content" class="auth-main">
    <div class="container auth-layout">
        <aside class="auth-intro" aria-label="Καλωσόρισμα">
            <div class="auth-intro-content">
                <p class="eyebrow">Δημοτική Βιβλιοθήκη</p>
                <h2>Η γνώση είναι για όλους.</h2>
                <p>Ένας χώρος για ανάγνωση, μάθηση και νέες ανακαλύψεις.</p>
            </div>
            <div class="auth-image-credit">Ενδεικτική φωτογραφία · <a href="https://commons.wikimedia.org/wiki/File:LibraryReadingRoom4.jpg">Wikimedia Commons (CC0)</a></div>
        </aside>
        <section class="auth-card" aria-labelledby="login-title">
            <p class="eyebrow">Καλώς ήρθατε</p>
            <h1 id="login-title">Σύνδεση</h1>
            <p class="auth-description">Συνδεθείτε στον λογαριασμό σας στη Δημοτική Βιβλιοθήκη.</p>
            <?php if ($error !== ''): ?>
                <div class="auth-alert" role="alert"><?= escapeHtml($error) ?></div>
            <?php endif; ?>
            <form id="login-form" class="auth-form" method="post" action="login.php">
                <input type="hidden" name="csrf_token" value="<?= escapeHtml($csrfToken) ?>">
                <div class="auth-field">
                    <label for="email">Διεύθυνση email</label>
                    <input type="email" id="email" name="email" maxlength="254"
                           autocomplete="username" value="<?= escapeHtml($email) ?>" required>
                </div>
                <div class="auth-field">
                    <label for="password">Κωδικός πρόσβασης</label>
                    <div class="password-field">
                        <input type="password" id="password" name="password" autocomplete="current-password" required>
                        <button class="password-toggle" id="password-toggle" type="button" aria-controls="password" hidden>Εμφάνιση</button>
                    </div>
                </div>
                <button class="button button-primary auth-submit" type="submit">Σύνδεση</button>
            </form>
            <p class="auth-switch">Δεν έχετε λογαριασμό; <a href="register.php">Δημιουργία λογαριασμού</a></p>
        </section>
    </div>
</main>
<footer class="site-footer">
    <div class="container footer-inner">
        <span>&copy; <?= date('Y') ?> Δημοτική Βιβλιοθήκη</span>
        <span>CN5006 – Ανάπτυξη εφαρμογών ιστού και κινητών συσκευών</span>
    </div>
</footer>
<script>
    'use strict';
    const form = document.getElementById('login-form');
    const password = document.getElementById('password');
    const email = document.getElementById('email');
    const toggle = document.getElementById('password-toggle');

    /** Ελέγχει το μήκος του κωδικού σε bytes, όπως στον αρχικό κώδικα. */
    function validatePassword() {
        const bytes = new TextEncoder().encode(password.value).length;
        password.setCustomValidity(bytes === 0 || bytes > 72
            ? 'Εισαγάγετε έναν κωδικό πρόσβασης έως 72 bytes.' : '');
    }

    /** Τοπικοποιεί τα μηνύματα εγκυρότητας της διεύθυνσης email. */
    function validateEmail() {
        email.setCustomValidity('');
        if (email.validity.valueMissing) {
            email.setCustomValidity('Εισαγάγετε τη διεύθυνση email σας.');
        } else if (email.validity.typeMismatch) {
            email.setCustomValidity('Εισαγάγετε μια έγκυρη διεύθυνση email.');
        }
    }

    password.addEventListener('input', validatePassword);
    password.addEventListener('invalid', validatePassword);
    email.addEventListener('input', validateEmail);
    email.addEventListener('invalid', validateEmail);
    form.addEventListener('submit', function (event) {
        validatePassword();
        validateEmail();
        if (!form.checkValidity()) {
            event.preventDefault();
            form.reportValidity();
        }
    });

    // Η εμφάνιση του κωδικού είναι προαιρετική και δεν αλλάζει την τιμή του.
    toggle.hidden = false;
    toggle.addEventListener('click', function () {
        const reveal = password.type === 'password';
        password.type = reveal ? 'text' : 'password';
        toggle.textContent = reveal ? 'Απόκρυψη' : 'Εμφάνιση';
    });
</script>
</body>
</html>
