<?php

declare(strict_types=1);

/**
 * Project: Digital Municipal Library
 * Module: CN5006 - Web & Mobile Applications Development
 * File: register.php
 * Purpose: User registration interface and controller.
 */

require_once __DIR__ . '/classes/Auth.php';

startSecureSession();

header('Cache-Control: no-store');

$error = '';
$success = '';
$username = '';
$email = '';
$role = 'member';

/**
 * Safely retrieve a submitted form value.
 */
function postValue(string $key): string
{
    $value = $_POST[$key] ?? '';

    return is_string($value) ? $value : '';
}

/**
 * Escape output to prevent HTML injection.
 */
function escapeHtml(string $value): string
{
    return htmlspecialchars(
        $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// Display success message after redirection.

if (isset($_SESSION['registration_success'])) {
    $success = 'Η εγγραφή ολοκληρώθηκε με επιτυχία.';
    unset($_SESSION['registration_success']);
}

// Process registration form.

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    requireValidCsrfToken();

    $username = trim(postValue('username'));
    $email = trim(postValue('email'));
    $password = postValue('password');
    $confirmPassword = postValue('confirm_password');
    $role = postValue('role');
    $registrationCode = postValue('registration_code');

    try {

        if ($password !== $confirmPassword) {
            throw new InvalidArgumentException(
                'Οι κωδικοί πρόσβασης δεν ταυτίζονται.'
            );
        }

        $auth = new Auth();

        $registered = $auth->register(
            $username,
            $email,
            $password,
            $role,
            $registrationCode
        );

        if ($registered) {

            $_SESSION['registration_success'] = true;

            header('Location: register.php', true, 303);

            exit;
        }

        $error = 'Το όνομα χρήστη ή η διεύθυνση email χρησιμοποιείται ήδη.';

    } catch (InvalidArgumentException $e) {

        // Μεταφράζουμε τα σφάλματα επικύρωσης χωρίς να αλλάζουμε την Auth.
        $message = strtolower($e->getMessage());
        $error = match (true) {
            $password !== $confirmPassword => 'Οι κωδικοί πρόσβασης δεν ταυτίζονται.',
            str_contains($message, 'registration code') => 'Ο ειδικός κωδικός εγγραφής δεν είναι έγκυρος για τον επιλεγμένο ρόλο.',
            str_contains($message, 'role') => 'Ελέγξτε τον επιλεγμένο ρόλο και τον ειδικό κωδικό εγγραφής.',
            str_contains($message, 'username') => 'Το όνομα χρήστη πρέπει να έχει 3–50 λατινικούς χαρακτήρες, αριθμούς ή κάτω παύλες (_).',
            str_contains($message, 'email') => 'Εισαγάγετε μια έγκυρη διεύθυνση email.',
            str_contains($message, 'password') => 'Εισαγάγετε έγκυρο κωδικό πρόσβασης μήκους 12–72 byte.',
            default => 'Τα στοιχεία εγγραφής δεν είναι έγκυρα. Ελέγξτε όλα τα πεδία και τον ειδικό κωδικό εγγραφής.'
        };

    } catch (Throwable $e) {

        error_log(
            'Registration failed: ' . get_class($e)
        );

        $error = 'Η εγγραφή δεν είναι προσωρινά διαθέσιμη. Δοκιμάστε ξανά αργότερα.';
    }
}

$csrfToken = generateCsrfToken();

?>
<!DOCTYPE html>
<html lang="el">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Εγγραφή | Δημοτική Βιβλιοθήκη</title>
    <link rel="stylesheet" href="assets/css/home.css">
    <link rel="stylesheet" href="assets/css/auth.css">
    <link rel="stylesheet" href="assets/css/register.css?v=2">
</head>
<body class="home-page auth-page register-page">
<a class="skip-link" href="#main-content">Μετάβαση στο κύριο περιεχόμενο</a>
<header class="site-header">
    <div class="container header-inner">
        <a class="site-brand" href="index.php" aria-label="Δημοτική Βιβλιοθήκη – Αρχική">
            <span class="brand-mark" aria-hidden="true">ΔΒ</span>
            <span class="brand-name">Δημοτική Βιβλιοθήκη</span>
        </a>
        <nav class="site-nav" aria-label="Κύρια πλοήγηση">
            <a href="index.php">Αρχική</a>
            <a href="login.php">Σύνδεση</a>
            <a class="button button-primary" href="register.php" aria-current="page">Εγγραφή</a>
        </nav>
    </div>
</header>
<main id="main-content" class="auth-main">
    <div class="container auth-layout">
        <aside class="auth-intro" aria-label="Καλωσόρισμα">
            <div class="auth-intro-content">
                <p class="eyebrow">Δημοτική Βιβλιοθήκη</p>
                <h2>Κάθε βιβλίο, μια νέα αρχή.</h2>
                <p>Γίνετε μέρος μιας κοινότητας ανάγνωσης, μάθησης και ανακάλυψης.</p>
            </div>
            <div class="auth-image-credit">Ενδεικτική φωτογραφία · <a href="https://commons.wikimedia.org/wiki/File:LibraryReadingRoom4.jpg">Wikimedia Commons (CC0)</a></div>
        </aside>
        <section class="auth-card" aria-labelledby="registration-title">
            <p class="eyebrow">Δημιουργία λογαριασμού</p>
            <h1 id="registration-title">Εγγραφή</h1>
            <p class="auth-description">Εγγραφείτε ως μέλος ή βιβλιοθηκονόμος. Όλα τα πεδία είναι υποχρεωτικά.</p>
            <?php if ($error !== ''): ?>
                <div class="auth-alert" role="alert"><?= escapeHtml($error) ?></div>
            <?php endif; ?>
            <?php if ($success !== ''): ?>
                <div class="registration-success" role="status">
                    <?= escapeHtml($success) ?> <a href="login.php">Μετάβαση στη σύνδεση</a>
                </div>
            <?php endif; ?>
            <form id="registration-form" class="auth-form registration-form" method="post" action="register.php">
                <input type="hidden" name="csrf_token" value="<?= escapeHtml($csrfToken) ?>">
                <div class="auth-field">
                    <label for="username">Όνομα χρήστη</label>
                    <input type="text" id="username" name="username" minlength="3" maxlength="50"
                           pattern="[A-Za-z0-9_]{3,50}" autocomplete="username" aria-describedby="username-help"
                           value="<?= escapeHtml($username) ?>" required>
                    <small id="username-help">3–50 λατινικά γράμματα, αριθμοί ή κάτω παύλες (_).</small>
                </div>
                <div class="auth-field">
                    <label for="email">Διεύθυνση email</label>
                    <input type="email" id="email" name="email" maxlength="254" autocomplete="email"
                           value="<?= escapeHtml($email) ?>" required>
                </div>
                <div class="auth-field">
                    <label for="password">Κωδικός πρόσβασης</label>
                    <div class="password-field">
                        <input type="password" id="password" name="password" autocomplete="new-password" aria-describedby="password-help" required>
                        <button class="password-toggle" type="button" aria-controls="password" hidden>Εμφάνιση</button>
                    </div>
                    <small id="password-help">12–72 byte σε UTF-8. Οι λατινικοί χαρακτήρες αντιστοιχούν σε 1 byte ο καθένας.</small>
                </div>
                <div class="auth-field">
                    <label for="confirm_password">Επιβεβαίωση κωδικού πρόσβασης</label>
                    <div class="password-field">
                        <input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" required>
                        <button class="password-toggle" type="button" aria-controls="confirm_password" hidden>Εμφάνιση</button>
                    </div>
                </div>
                <div class="auth-field">
                    <label for="role">Τύπος λογαριασμού</label>
                    <select id="role" name="role" required>
                        <option value="member" <?= $role === 'member' ? 'selected' : '' ?>>Μέλος</option>
                        <option value="librarian" <?= $role === 'librarian' ? 'selected' : '' ?>>Βιβλιοθηκονόμος</option>
                    </select>
                </div>
                <div class="auth-field">
                    <label for="registration_code">Ειδικός κωδικός εγγραφής</label>
                    <input type="password" id="registration_code" name="registration_code" maxlength="64" autocomplete="off" aria-describedby="code-help" required>
                    <small id="code-help">Εισαγάγετε τον κωδικό που σας έδωσε η βιβλιοθήκη για τον ρόλο σας.</small>
                </div>
                <button class="button button-primary auth-submit" type="submit">Δημιουργία λογαριασμού</button>
            </form>
            <p class="auth-switch">Έχετε ήδη λογαριασμό; <a href="login.php">Σύνδεση</a></p>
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
    const form = document.getElementById('registration-form');
    const password = document.getElementById('password');
    const confirmation = document.getElementById('confirm_password');
    const encoder = new TextEncoder();

    /** Ελέγχει τα πεδία και εμφανίζει ελληνικά μηνύματα εγκυρότητας. */
    function validateField(field) {
        field.setCustomValidity('');
        if (field.validity.valueMissing) {
            field.setCustomValidity('Συμπληρώστε αυτό το πεδίο.');
        } else if (field.id === 'username' && !/^[A-Za-z0-9_]{3,50}$/.test(field.value)) {
            field.setCustomValidity('Χρησιμοποιήστε 3–50 λατινικά γράμματα, αριθμούς ή κάτω παύλες (_).');
        } else if (field.id === 'email' && (field.validity.typeMismatch || field.value.length > 254)) {
            field.setCustomValidity('Εισαγάγετε μια έγκυρη διεύθυνση email.');
        } else if (field === password && (encoder.encode(field.value).length < 12 || encoder.encode(field.value).length > 72)) {
            field.setCustomValidity('Ο κωδικός πρέπει να έχει μήκος 12–72 byte.');
        } else if (field === confirmation && field.value !== password.value) {
            field.setCustomValidity('Οι κωδικοί πρόσβασης δεν ταυτίζονται.');
        } else if (field.id === 'role' && !['member', 'librarian'].includes(field.value)) {
            field.setCustomValidity('Επιλέξτε έγκυρο τύπο λογαριασμού.');
        }
    }

    const fields = Array.from(form.querySelectorAll('input:not([type="hidden"]), select'));
    fields.forEach(function (field) {
        field.addEventListener('input', function () {
            validateField(field);
            if (field === password) validateField(confirmation);
        });
        field.addEventListener('change', function () { validateField(field); });
        field.addEventListener('invalid', function () { validateField(field); });
    });
    form.addEventListener('submit', function (event) {
        fields.forEach(validateField);
        if (!form.checkValidity()) {
            event.preventDefault();
            form.reportValidity();
        }
    });

    // Η εμφάνιση κωδικών δεν αλλάζει τις τιμές ή τα ονόματα των πεδίων.
    form.querySelectorAll('.password-toggle').forEach(function (button) {
        const field = document.getElementById(button.getAttribute('aria-controls'));
        button.hidden = false;
        button.addEventListener('click', function () {
            const reveal = field.type === 'password';
            field.type = reveal ? 'text' : 'password';
            button.textContent = reveal ? 'Απόκρυψη' : 'Εμφάνιση';
        });
    });
</script>
</body>
</html>
