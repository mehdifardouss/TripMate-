<?php
// Formulaire de connexion. Il est traité par auth.php.
require_once __DIR__ . '/../includes/helpers.php';
requireGuest();

$errors = getFormErrors();
$error = getFlash('error');
$success = getFlash('success');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion | TripMate</title>
    <link rel="stylesheet" href="../public/css/auth.css">
</head>
<body class="auth-page">
    <section class="auth-left">
        <a href="../public/index.php" class="auth-brand">Trip<span>Mate.</span></a>
        <div class="auth-presentation">
            <span class="auth-tag">AGENCE LOCALE</span>
            <h1>Partez plus loin, réservez plus simple.</h1>
            <p>Connectez-vous pour publier vos excursions, suivre les participants et gérer vos réservations.</p>
        </div>
        <div class="auth-left-footer">TRIPMATE — ORGANISER, EXPLORER, PARTAGER.</div>
    </section>

    <section class="auth-right">
        <div class="auth-form-container">
            <a href="../public/index.php" class="mobile-brand">Trip<span>Mate.</span></a>
            <div class="form-heading">
                <span class="form-label">ESPACE MEMBRE</span>
                <h2>Bon retour.</h2>
                <p>Connectez-vous pour continuer.</p>
            </div>

            <?php if ($success): ?><div class="form-message success-message"><?= escapeHtml($success) ?></div><?php endif; ?>
            <?php if ($error): ?><div class="form-message error-message"><?= escapeHtml($error) ?></div><?php endif; ?>

            <form action="auth.php" method="POST" class="auth-form">
                <div class="form-group">
                    <label for="email">Adresse e-mail</label>
                    <input type="email" id="email" name="email" value="<?= escapeHtml(formValue('email')) ?>" autocomplete="email">
                    <?php if (!empty($errors['email'])): ?><span class="field-error"><?= escapeHtml($errors['email']) ?></span><?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <input type="password" id="password" name="password" autocomplete="current-password">
                    <?php if (!empty($errors['password'])): ?><span class="field-error"><?= escapeHtml($errors['password']) ?></span><?php endif; ?>
                </div>
                <button type="submit" name="login_submit" class="submit-button">Se connecter <span>→</span></button>
            </form>

            <div class="form-footer">
                <p>Vous n'avez pas encore de compte ?</p>
                <a href="register.php" class="outline-button">Créer un compte</a>
            </div>
            <a href="../public/index.php" class="back-link">← Retour aux excursions</a>
        </div>
    </section>
</body>
</html>
<?php clearFormValues(); ?>
