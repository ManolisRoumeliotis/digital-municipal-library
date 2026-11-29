<?php

declare(strict_types=1);

/**
 * Έργο: Δημοτική Βιβλιοθήκη
 * Μάθημα: CN5006 - Ανάπτυξη εφαρμογών ιστού και κινητών συσκευών
 * Αρχείο: index.php
 * Σκοπός: Δημόσια αρχική σελίδα της βιβλιοθήκης.
 */

header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="el">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Γνωρίστε τη Δημοτική Βιβλιοθήκη και τις ηλεκτρονικές υπηρεσίες της.">
    <title>Δημοτική Βιβλιοθήκη | Αρχική</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="anonymous">
    <script defer src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin="anonymous"></script>
    <script defer src="assets/js/library-map.js"></script>
    <?php if (is_file(__DIR__ . '/assets/css/home.css')): ?>
        <link rel="stylesheet" href="assets/css/home.css">
    <?php endif; ?>
</head>
<body class="home-page">
<a class="skip-link" href="#main-content">Μετάβαση στο κύριο περιεχόμενο</a>
<header class="site-header">
    <div class="container header-inner">
        <a class="site-brand" href="index.php" aria-label="Δημοτική Βιβλιοθήκη – Αρχική">
            <span class="brand-mark" aria-hidden="true">ΔΒ</span>
            <span class="brand-name">Δημοτική Βιβλιοθήκη</span>
        </a>
        <nav class="site-nav" aria-label="Κύρια πλοήγηση">
            <a href="index.php" aria-current="page">Αρχική</a>
            <a href="#about">Η βιβλιοθήκη</a>
            <a href="#services">Υπηρεσίες</a>
            <a href="#visit">Πρόσβαση</a>
            <a class="button button-secondary" href="login.php">Σύνδεση</a>
            <a class="button button-primary" href="register.php">Εγγραφή</a>
        </nav>
    </div>
</header>

<main id="main-content">
    <section class="hero" aria-labelledby="hero-title">
        <div class="container hero-inner">
            <div class="hero-content">
                <p class="eyebrow">Διαβάζουμε. Ανακαλύπτουμε. Μαθαίνουμε.</p>
                <h1 id="hero-title">Η βιβλιοθήκη σου.<br>Η επόμενη ανακάλυψή σου.</h1>
                <p>Καλώς ήρθατε στη Δημοτική Βιβλιοθήκη, έναν χώρο ανάγνωσης, μάθησης και πρόσβασης στη γνώση.</p>
                <div class="hero-actions">
                    <a class="button button-primary" href="register.php">Δημιουργία λογαριασμού</a>
                    <a class="button button-secondary" href="login.php">Σύνδεση</a>
                </div>
            </div>
            <?php if (is_file(__DIR__ . '/pictures/library-reading-room.jpg')): ?>
                <figure class="hero-photo">
                    <img src="pictures/library-reading-room.jpg" width="1280" height="848" alt="Ράφια βιβλίων και χώρος ανάγνωσης σε βιβλιοθήκη" fetchpriority="high">
                    <figcaption>Ενδεικτική φωτογραφία βιβλιοθήκης · <a href="https://commons.wikimedia.org/wiki/File:LibraryReadingRoom4.jpg">Πηγή: Wikimedia Commons (CC0)</a></figcaption>
                </figure>
            <?php else: ?>
                <div class="hero-visual" aria-hidden="true"></div>
            <?php endif; ?>
        </div>
    </section>

    <section id="about" class="section about-section" aria-labelledby="about-title">
        <div class="container about-inner">
            <p class="eyebrow">Σχετικά με τη βιβλιοθήκη</p>
            <h2 id="about-title">Η γνώση για όλους</h2>
            <p>Η δημοτική βιβλιοθήκη είναι ένας ανοιχτός χώρος για αναγνώστες, μαθητές, φοιτητές και όσους αγαπούν τη μάθηση. Η ηλεκτρονική μας πλατφόρμα σχεδιάστηκε για να διευκολύνει την πρόσβαση στις υπηρεσίες και στον κατάλογο της βιβλιοθήκης.</p>
        </div>
    </section>

    <section id="services" class="section services-section" aria-labelledby="services-title">
        <div class="container">
            <p class="eyebrow">Υπηρεσίες βιβλιοθήκης</p>
            <h2 id="services-title">Ανακαλύψτε τις υπηρεσίες μας</h2>
            <p class="section-intro">Η εγγραφή και η σύνδεση είναι διαθέσιμες. Ο κατάλογος βιβλίων, οι κρατήσεις και οι δανεισμοί θα είναι διαθέσιμοι στην επόμενη φάση.</p>
            <div class="services-grid">
                <article class="service-card">
                    <h3>Κατάλογος βιβλίων</h3>
                    <p>Αναζήτηση βιβλίων με βάση τον τίτλο, τον συγγραφέα ή την κατηγορία.</p>
                    <span class="service-status">Σύντομα διαθέσιμο</span>
                </article>
                <article class="service-card">
                    <h3>Κρατήσεις</h3>
                    <p>Κράτηση διαθέσιμων βιβλίων μέσω του λογαριασμού μέλους.</p>
                    <span class="service-status">Σύντομα διαθέσιμο</span>
                </article>
                <article class="service-card">
                    <h3>Δανεισμοί και επιστροφές</h3>
                    <p>Παρακολούθηση δανεισμένων βιβλίων, ημερομηνιών επιστροφής και ιστορικού δανεισμών.</p>
                    <span class="service-status">Σύντομα διαθέσιμο</span>
                </article>
            </div>
        </div>
    </section>

    <section id="visit" class="section visit-section" aria-labelledby="visit-title">
        <div class="container">
            <p class="eyebrow">Επισκεφθείτε τη βιβλιοθήκη</p>
            <h2 id="visit-title">Πώς θα μας βρείτε</h2>
            <p>Αθήνα, Ελλάδα. Το σημείο στον χάρτη είναι ενδεικτικό για το εκπαιδευτικό πρωτότυπο και δεν αποτελεί πραγματική διεύθυνση βιβλιοθήκης.</p>
            <div id="library-map" class="library-map" role="region" aria-label="Διαδραστικός χάρτης ενδεικτικής τοποθεσίας" aria-describedby="map-help" hidden></div>
            <p id="map-help" style="margin-top: 12px;">Χρησιμοποιήστε τα πλήκτρα + και − για αλλαγή μεγέθυνσης και επιλέξτε τον δείκτη για πληροφορίες.</p>
            <p id="map-status" role="status" style="margin-top: 8px;"></p>
            <noscript><p>Ενεργοποιήστε τη JavaScript για να εμφανιστεί ο διαδραστικός χάρτης.</p></noscript>
            <p style="margin-top: 12px;"><a href="https://www.openstreetmap.org/?mlat=37.9755&amp;mlon=23.7348#map=15/37.9755/23.7348">Προβολή ενδεικτικής τοποθεσίας στο OpenStreetMap</a></p>
        </div>
    </section>

    <section class="section account-section" aria-labelledby="account-title">
        <div class="container account-inner">
            <h2 id="account-title">Γίνετε μέλος της βιβλιοθήκης</h2>
            <p>Δημιουργήστε λογαριασμό ή συνδεθείτε με τα στοιχεία σας.</p>
            <div class="account-actions">
                <a class="button button-primary" href="register.php">Εγγραφή</a>
                <a class="button button-secondary" href="login.php">Σύνδεση</a>
            </div>
        </div>
    </section>
</main>

<footer class="site-footer">
    <div class="container footer-inner">
        <p>&copy; <?= date('Y') ?> Δημοτική Βιβλιοθήκη</p>
        <p>CN5006 – Ανάπτυξη εφαρμογών ιστού και κινητών συσκευών</p>
    </div>
</footer>
</body>
</html>
