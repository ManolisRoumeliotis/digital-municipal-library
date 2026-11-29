<?php
declare(strict_types=1);

/** Escape text for HTML output. */
function dashboardEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Render trusted, static interface icons. */
function dashboardIcon(string $name): string
{
    $paths = [
        'home' => '<path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/>',
        'search' => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/>',
        'bookmark' => '<path d="M6 4h12v17l-6-4-6 4z"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18m-14 5h4m3 0h3"/>',
        'book' => '<path d="M12 5c-3-2-6-2-9-1v15c3-1 6-1 9 1 3-2 6-2 9-1V4c-3-1-6-1-9 1zm0 0v15"/>',
        'clipboard' => '<rect x="5" y="5" width="14" height="16" rx="2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6m-6 4h6"/>',
        'return' => '<path d="M8 5 3 10l5 5m-5-5h11a5 5 0 0 1 0 10h-3"/>',
        'logout' => '<path d="M10 4H4v16h6m4-13 5 5-5 5m-6-5h11"/>',
        'arrow' => '<path d="M5 12h14m-6-6 6 6-6 6"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>',
        'grid' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
    ];
    return '<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">' . ($paths[$name] ?? $paths['book']) . '</svg>';
}

/**
 * Render the common dashboard or a role-protected Part B placeholder.
 * Role and page arguments are fixed in the entry scripts, not request parameters.
 */
function renderLibraryDashboard(string $base, ?string $requiredRole = null, ?string $pageKey = null): void
{
    require_once __DIR__ . '/../classes/Auth.php';
    header('Cache-Control: no-store');
    try {
        $auth = new Auth();
        $user = $auth->currentUser();
        if ($user === null) {
            header('Location: ' . $base . 'login.php');
            exit;
        }
        $role = $user['role_name'];
        if (!in_array($role, ['member', 'librarian'], true) ||
            ($requiredRole !== null && $role !== $requiredRole)) {
            http_response_code(403);
            exit('Forbidden Action');
        }
        $csrfToken = generateCsrfToken();
    } catch (Throwable $e) {
        error_log('Dashboard failed: ' . get_class($e));
        http_response_code(503);
        exit('Η υπηρεσία δεν είναι προσωρινά διαθέσιμη.');
    }

    $menus = [
        'member' => [
            'search_books' => ['title' => 'Αναζήτηση βιβλίων', 'description' => 'Αναζητήστε βιβλία στον κατάλογο της βιβλιοθήκης.', 'icon' => 'search'],
            'reserve_books' => ['title' => 'Κράτηση βιβλίων', 'description' => 'Κρατήστε διαθέσιμα αντίτυπα βιβλίων.', 'icon' => 'bookmark'],
            'my_reservations' => ['title' => 'Οι κρατήσεις μου', 'description' => 'Δείτε και διαχειριστείτε τις κρατήσεις σας.', 'icon' => 'calendar'],
            'my_loans' => ['title' => 'Οι δανεισμοί μου', 'description' => 'Δείτε τους δανεισμούς και το ιστορικό σας.', 'icon' => 'book'],
        ],
        'librarian' => [
            'book_management' => ['title' => 'Διαχείριση βιβλίων', 'description' => 'Οργανώστε και ενημερώστε τον κατάλογο βιβλίων.', 'icon' => 'book'],
            'reservation_management' => ['title' => 'Διαχείριση κρατήσεων', 'description' => 'Δείτε τις κρατήσεις των μελών.', 'icon' => 'calendar'],
            'loan_management' => ['title' => 'Διαχείριση δανεισμών', 'description' => 'Διαχειριστείτε τους δανεισμούς των μελών.', 'icon' => 'clipboard'],
            'book_returns' => ['title' => 'Επιστροφές βιβλίων', 'description' => 'Καταγράψτε τις επιστροφές βιβλίων.', 'icon' => 'return'],
        ],
    ];
    $items = $menus[$role];
    if ($pageKey !== null && !isset($items[$pageKey])) {
        http_response_code(404);
        exit('Η σελίδα δεν βρέθηκε.');
    }
    $roleLabel = $role === 'member' ? 'Μέλος' : 'Βιβλιοθηκονόμος';
    $page = $pageKey === null ? null : $items[$pageKey];
    $title = $page['title'] ?? 'Πίνακας ελέγχου';
    $e = 'dashboardEscape';
    ?>
<!DOCTYPE html>
<html lang="el">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($title) ?> | Δημοτική Βιβλιοθήκη</title>
    <link rel="stylesheet" href="<?= $e($base) ?>assets/css/dashboard.css">
</head>
<body>
<a class="skip-link" href="#main-content">Μετάβαση στο περιεχόμενο</a>
<header class="topbar">
    <div class="topbar-inner">
        <a class="brand" href="<?= $e($base) ?>index.php"><span class="brand-mark">ΔΒ</span><span>Δημοτική Βιβλιοθήκη</span></a>
        <div class="top-actions">
            <a class="home-link" href="<?= $e($base) ?>index.php"><?= dashboardIcon('home') ?> Αρχική</a>
            <form method="post" action="<?= $e($base) ?>logout.php">
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                <button class="logout" type="submit"><?= dashboardIcon('logout') ?> Αποσύνδεση</button>
            </form>
        </div>
    </div>
</header>
<div class="workspace">
    <aside class="sidebar" aria-label="Πλευρικό μενού">
        <div class="identity"><span class="avatar"><?= dashboardIcon('user') ?></span><div><strong><?= $e($user['username']) ?></strong><span><?= $e($roleLabel) ?></span></div></div>
        <p class="nav-label">ΠΛΟΗΓΗΣΗ</p>
        <nav aria-label="Μενού χρήστη" class="side-nav">
            <a href="<?= $e($base) ?>dashboard.php" <?= $pageKey === null ? 'aria-current="page"' : '' ?>><?= dashboardIcon('grid') ?><span>Επισκόπηση</span></a>
            <?php foreach ($items as $key => $item): ?>
                <a href="<?= $e($base . $role . '/' . $key . '.php') ?>" <?= $pageKey === $key ? 'aria-current="page"' : '' ?>><?= dashboardIcon($item['icon']) ?><span><?= $e($item['title']) ?></span></a>
            <?php endforeach; ?>
        </nav>
        <div class="side-note"><strong>Δημοτική Βιβλιοθήκη</strong><span>Εκπαιδευτικό πρωτότυπο · Μέρος Α΄</span></div>
    </aside>
    <main id="main-content" class="main-content" tabindex="-1">
        <div class="breadcrumb"><a href="<?= $e($base) ?>dashboard.php">Πίνακας ελέγχου</a><?php if ($page !== null): ?><span aria-hidden="true"> / </span><span><?= $e($title) ?></span><?php endif; ?></div>
        <?php if ($page === null): ?>
            <section class="welcome" aria-labelledby="welcome-title">
                <div><p class="eyebrow">Ο ΛΟΓΑΡΙΑΣΜΟΣ ΣΑΣ</p><h1 id="welcome-title">Καλώς ήρθατε, <?= $e($user['username']) ?></h1><p>Έχετε συνδεθεί επιτυχώς. Επιλέξτε την υπηρεσία που σας ενδιαφέρει.</p></div>
                <span class="role-tag"><?= $e($roleLabel) ?></span>
            </section>
            <section aria-labelledby="services-title" class="services">
                <div class="section-heading"><h2 id="services-title">Υπηρεσίες <?= $role === 'member' ? 'μέλους' : 'βιβλιοθηκονόμου' ?></h2><p>Οι επιλογές αντιστοιχούν στον ρόλο σας.</p></div>
                <div class="service-grid">
                    <?php foreach ($items as $key => $item): ?>
                        <a class="service-card" href="<?= $e($base . $role . '/' . $key . '.php') ?>">
                            <span class="service-icon"><?= dashboardIcon($item['icon']) ?></span>
                            <h3><?= $e($item['title']) ?></h3><p><?= $e($item['description']) ?></p>
                            <span class="card-bottom"><span>Μέρος Β΄</span><?= dashboardIcon('arrow') ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
            <section class="account" aria-labelledby="account-title">
                <div class="section-heading"><h2 id="account-title">Στοιχεία λογαριασμού</h2><p>Τα στοιχεία του συνδεδεμένου χρήστη.</p></div>
                <dl><div><dt>Όνομα χρήστη</dt><dd><?= $e($user['username']) ?></dd></div><div><dt>Διεύθυνση email</dt><dd><?= $e($user['email']) ?></dd></div><div><dt>Ρόλος</dt><dd><?= $e($roleLabel) ?></dd></div><div><dt>Κωδικός χρήστη</dt><dd><?= (int) $user['user_id'] ?></dd></div><div><dt>Κωδικός ρόλου</dt><dd><?= (int) $user['role_id'] ?></dd></div></dl>
            </section>
        <?php else: ?>
            <section class="placeholder" aria-labelledby="page-title">
                <span class="service-icon"><?= dashboardIcon($page['icon']) ?></span>
                <p class="eyebrow">ΥΠΗΡΕΣΙΕΣ · <?= $e($roleLabel) ?></p>
                <h1 id="page-title"><?= $e($title) ?></h1>
                <p><?= $e($page['description']) ?></p>
                <div class="notice"><strong>Η υπηρεσία δεν είναι ακόμη διαθέσιμη.</strong><p>Η πλήρης λειτουργικότητα θα υλοποιηθεί στο Β΄ Μέρος της εργασίας.</p></div>
                <a class="back-link" href="<?= $e($base) ?>dashboard.php">Επιστροφή στον πίνακα ελέγχου</a>
            </section>
        <?php endif; ?>
    </main>
</div>
<footer class="footer"><div><span>&copy; <?= date('Y') ?> Δημοτική Βιβλιοθήκη</span><span>CN5006 – Ανάπτυξη εφαρμογών ιστού και κινητών συσκευών</span></div></footer>
</body>
</html>
<?php
}
