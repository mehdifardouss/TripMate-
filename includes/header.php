<?php
// Haut de page commun. La page qui l'inclut définit d'abord $pageTitle.
// On utilise des noms de variables différents pour ne pas écraser ceux de la page.
require_once __DIR__ . '/helpers.php';

$loggedInUser = currentUser();
$flashSuccess = getFlash('success');
$flashError = getFlash('error');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= escapeHtml($pageTitle) ?> | TripMate</title>
    <link rel="stylesheet" href="/public/css/styles.css">
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="/public/index.php">Trip<span>Mate.</span></a>
            <nav class="site-nav">
                <a href="/public/index.php">Excursions</a>
                <a href="/public/statistics.php">Statistiques</a>
                <?php if ($loggedInUser): ?>
                    <a href="/pages/member/index.php">Mes excursions</a>
                    <a href="/pages/member/reservations.php">Mes réservations</a>
                    <a href="/pages/member/profile.php">Profil</a>
                    <?php if ($loggedInUser['role'] === 'admin'): ?>
                        <a href="/pages/admin/destinations.php">Destinations</a>
                    <?php endif; ?>
                    <a href="/auth/logout.php">Déconnexion</a>
                <?php else: ?>
                    <a href="/auth/login.php">Connexion</a>
                    <a class="btn btn-small" href="/auth/register.php">Inscription</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    <main class="container page">
        <?php if ($flashSuccess): ?>
            <div class="alert alert-success"><?= escapeHtml($flashSuccess) ?></div>
        <?php endif; ?>
        <?php if ($flashError): ?>
            <div class="alert alert-error"><?= escapeHtml($flashError) ?></div>
        <?php endif; ?>
