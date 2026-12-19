<?php
$pageTitle = isset($title) ? $title : 'BRACU Bazaar';
$isSignedIn = !empty($currentUserId) || !empty($_SESSION['user_id']);
$displayUserName = !empty($currentUserName) ? (string)$currentUserName : (string)($_SESSION['user_name'] ?? 'Student');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/style.css') ?>?v=3" rel="stylesheet">
</head>
<body<?= !empty($isAuthPage) ? ' class="auth-body"' : '' ?>>
<?php if (!empty($isAuthPage)): ?>
<header class="auth-header">
    <nav class="container auth-header-inner" aria-label="Main navigation">
        <a class="auth-wordmark" href="<?= site_url('') ?>" aria-label="BRACU Bazaar home">
            <span class="auth-wordmark-mark" aria-hidden="true">B</span>
            <span>BRACU <strong>Bazaar</strong></span>
        </a>
        <a class="auth-header-link" href="<?= site_url('') ?>">Back to marketplace <span aria-hidden="true">&rarr;</span></a>
    </nav>
</header>
<?php else: ?>
<header class="site-header">
    <nav class="navbar navbar-expand-lg navbar-dark container">
        <a class="navbar-brand fw-bold" href="<?= site_url('') ?>">BRACU Bazaar</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#featureNav" aria-controls="featureNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="featureNav">
            <div class="navbar-nav me-auto">
                <?php foreach ([
                    1 => 'Listings', 2 => 'Course Books', 3 => 'Search', 4 => 'Price Suggestion',
                    5 => 'Wishlist', 6 => 'Offers', 7 => 'Chat', 8 => 'Meetups',
                    9 => 'Wanted Board', 10 => 'Transactions', 11 => 'Lost & Found',
                    12 => 'Lending', 13 => 'Book Swaps', 14 => 'Giveaways', 15 => 'Sale Events',
                    16 => 'Reviews', 17 => 'Reports', 18 => 'Moderation',
                    19 => 'Recommendations', 20 => 'Notifications'
                ] as $id => $label): ?>
                    <?php if ($id === 18 && empty($isAdmin)) { continue; } ?>
                    <a class="nav-link" href="<?= site_url('f' . ($id)) ?>"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?><?php if ($id === 20 && !empty($unreadNotifications)): ?> <span class="badge text-bg-warning" title="Unread notifications"><?= (int)$unreadNotifications ?></span><?php endif; ?></a>
                <?php endforeach; ?>
            </div>

            <div class="dropdown profile-dropdown ms-lg-3 mt-2 mt-lg-0">
                <button class="btn profile-toggle dropdown-toggle d-inline-flex align-items-center gap-2" type="button" id="profileMenuButton" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account menu">
                    <img src="<?= base_url('assets/user.png') ?>" alt="Profile" width="20" height="20" class="profile-icon-img">
                    <?php if ($isSignedIn): ?>
                        <span class="profile-dot" aria-hidden="true"></span>
                    <?php endif; ?>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow profile-dropdown-menu" aria-labelledby="profileMenuButton">
                    <?php if ($isSignedIn): ?>
                        <li class="dropdown-header profile-menu-header">
                            Signed in as<br>
                            <strong><?= htmlspecialchars($displayUserName, ENT_QUOTES, 'UTF-8') ?></strong>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?= site_url('profile') ?>">View profile</a></li>
                        <li><a class="dropdown-item text-danger" href="<?= site_url('logout') ?>">Sign out</a></li>
                    <?php else: ?>
                        <li class="dropdown-header profile-menu-header">Account</li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?= site_url('login') ?>">Sign in</a></li>
                        <li><a class="dropdown-item" href="<?= site_url('register') ?>">Register</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
</header>
<?php endif; ?>
<main class="<?= !empty($isAuthPage) ? 'auth-main' : 'container py-4' ?>">
