<?php
// Formulaire d'inscription. Il est traité par auth.php.
require_once __DIR__ . '/../includes/helpers.php';
requireGuest();

$errors = getFormErrors();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription | TripMate</title>
    <link rel="stylesheet" href="../public/css/auth.css">
</head>
<body class="auth-page">
    <section class="auth-left">
        <a href="../public/index.php" class="auth-brand">Trip<span>Mate.</span></a>
        <div class="auth-presentation">
            <span class="auth-tag">REJOIGNEZ TRIPMATE</span>
            <h1>Organisez et réservez des excursions.</h1>
            <p>Créez un compte membre pour publier vos sorties et réserver celles des autres organisateurs.</p>
        </div>
        <div class="auth-left-footer">TRIPMATE — ORGANISER, EXPLORER, PARTAGER.</div>
    </section>

    <section class="auth-right">
        <div class="auth-form-container">
            <a href="../public/index.php" class="mobile-brand">Trip<span>Mate.</span></a>
            <div class="form-heading">
                <span class="form-label">NOUVEAU MEMBRE</span>
                <h2>Créez votre compte.</h2>
                <p>Quelques informations suffisent.</p>
            </div>

            <form action="auth.php" method="POST" class="auth-form">
                <div class="form-group">
                    <label for="display_name">Nom affiché</label>
                    <input type="text" id="display_name" name="display_name" value="<?= escapeHtml(formValue('display_name')) ?>" autocomplete="name">
                    <?php if (!empty($errors['display_name'])): ?><span class="field-error"><?= escapeHtml($errors['display_name']) ?></span><?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="email">Adresse e-mail</label>
                    <input type="email" id="email" name="email" value="<?= escapeHtml(formValue('email')) ?>" autocomplete="email">
                    <?php if (!empty($errors['email'])): ?><span class="field-error"><?= escapeHtml($errors['email']) ?></span><?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <input type="password" id="password" name="password" autocomplete="new-password">
                    <?php if (!empty($errors['password'])): ?><span class="field-error"><?= escapeHtml($errors['password']) ?></span><?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="confirmation">Confirmer le mot de passe</label>
                    <input type="password" id="confirmation" name="confirmation" autocomplete="new-password">
                    <?php if (!empty($errors['confirmation'])): ?><span class="field-error"><?= escapeHtml($errors['confirmation']) ?></span><?php endif; ?>
                </div>
                <button type="submit" name="register_submit" class="submit-button">Créer mon compte <span>→</span></button>
            </form>

            <div class="form-footer">
                <p>Vous avez déjà un compte ?</p>
                <a href="login.php" class="outline-button">Se connecter</a>
            </div>
            <a href="../public/index.php" class="back-link">← Retour aux excursions</a>
        </div>
    </section>
</body>
</html>
<?php clearFormValues(); ?>
