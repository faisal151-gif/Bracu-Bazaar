<?php
$pageTitle = isset($title) ? $title : 'BRACU Bazaar';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/assets/style.css" rel="stylesheet">
</head>
<body<?= !empty($isAuthPage) ? ' class="auth-body"' : '' ?>>
<?php if (!empty($isAuthPage)): ?>
<header class="auth-header">
    <nav class="container auth-header-inner" aria-label="Main navigation">
        <a class="auth-wordmark" href="/" aria-label="BRACU Bazaar home">
            <span class="auth-wordmark-mark" aria-hidden="true">B</span>
            <span>BRACU <strong>Bazaar</strong></span>
        </a>
        <a class="auth-header-link" href="/">Back to marketplace <span aria-hidden="true">&rarr;</span></a>
    </nav>
</header>
<?php else: ?>
<header class="site-header">
    <nav class="navbar navbar-expand-lg navbar-dark container">
        <a class="navbar-brand fw-bold" href="/">BRACU Bazaar</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#featureNav" aria-controls="featureNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="featureNav">
            <div class="navbar-nav">
                <?php foreach ([
                    1 => 'Listings', 2 => 'Course Books', 3 => 'Search', 4 => 'Price Suggestion',
                    5 => 'Wishlist', 6 => 'Offers', 7 => 'Chat', 8 => 'Meetups',
                    9 => 'Wanted Board', 10 => 'Transactions', 11 => 'Lost & Found',
                    12 => 'Lending', 13 => 'Book Swaps', 14 => 'Giveaways', 15 => 'Sale Events',
                    16 => 'Reviews', 17 => 'Reports', 18 => 'Moderation',
                    19 => 'Recommendations', 20 => 'Notifications'
                ] as $id => $label): ?>
                    <a class="nav-link" href="/f<?= $id ?>"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></a>
                <?php endforeach; ?>
                <a class="nav-link" href="/login">Sign in</a>
                <a class="nav-link" href="/register">Register</a>
                <a class="nav-link" href="/logout">Sign out</a>
            </div>
        </div>
    </nav>
</header>
<?php endif; ?>
<main class="<?= !empty($isAuthPage) ? 'auth-main' : 'container py-4' ?>">
