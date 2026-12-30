<?php
// ============================================================
// Profil : modifier ses informations ou supprimer son compte.
// ============================================================

// 1. Charger les outils et vérifier l'accès
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../database/auth.php';
require_once __DIR__ . '/../../includes/validation.php';

requireLogin();

// 2. Charger le compte depuis la base
$user = getUserById(currentUser()['id']);
if (!$user) {
    redirect('/auth/logout.php');
}

$errors = [];
$form = [
    'display_name' => $user['display_name'],
    'email' => $user['email'],
];

// 3. Traiter l'un des deux formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Bouton "Supprimer mon compte"
    if (isset($_POST['delete_account'])) {
        delete('users', ['id' => $user['id']]);
        redirect('/auth/logout.php');
    }

    // Bouton "Enregistrer"
    $form = [
        'display_name' => trim($_POST['display_name'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'password' => $_POST['password'] ?? '',
        'confirmation' => $_POST['confirmation'] ?? '',
    ];

    $errors = validateProfileData($form);
    if (empty($errors['email']) && emailExists($form['email'], $user['id'])) {
        $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
    }

    if (empty($errors)) {
        $userData = [
            'display_name' => $form['display_name'],
            'email' => $form['email'],
        ];

        // On change le mot de passe seulement si un nouveau est saisi.
        if ($form['password'] !== '') {
            $userData['password_hash'] = password_hash($form['password'], PASSWORD_DEFAULT);
        }

        update('users', $userData, ['id' => $user['id']]);

        // On met aussi la session à jour.
        $_SESSION['user']['display_name'] = $form['display_name'];
        $_SESSION['user']['email'] = $form['email'];

        setFlash('success', 'Profil mis à jour.');
        redirect('profile.php');
    }
}

// 4. Afficher la page
$roleLabel = 'membre';
if ($user['role'] === 'admin') {
    $roleLabel = 'administrateur';
}

$pageTitle = 'Mon profil';
require __DIR__ . '/../../includes/header.php';
?>
<section class="hero">
    <h1>Mon profil</h1>
    <p>Inscrit le <?= escapeHtml(formatDateTime($user['registered_at'])) ?> — rôle : <?= escapeHtml($roleLabel) ?></p>
</section>

<form class="stack-form panel" method="POST">
    <label for="display_name">Nom affiché</label>
    <input type="text" id="display_name" name="display_name" value="<?= escapeHtml($form['display_name']) ?>">
    <?php if (!empty($errors['display_name'])): ?>
        <span class="field-error"><?= escapeHtml($errors['display_name']) ?></span>
    <?php endif; ?>

    <label for="email">Adresse e-mail</label>
    <input type="email" id="email" name="email" value="<?= escapeHtml($form['email']) ?>">
    <?php if (!empty($errors['email'])): ?>
        <span class="field-error"><?= escapeHtml($errors['email']) ?></span>
    <?php endif; ?>

    <label for="password">Nouveau mot de passe</label>
    <input type="password" id="password" name="password" placeholder="Laisser vide pour conserver l'actuel">
    <?php if (!empty($errors['password'])): ?>
        <span class="field-error"><?= escapeHtml($errors['password']) ?></span>
    <?php endif; ?>

    <label for="confirmation">Confirmer le mot de passe</label>
    <input type="password" id="confirmation" name="confirmation">
    <?php if (!empty($errors['confirmation'])): ?>
        <span class="field-error"><?= escapeHtml($errors['confirmation']) ?></span>
    <?php endif; ?>

    <button class="btn" type="submit">Enregistrer</button>
</form>

<form class="panel" method="POST" onsubmit="return confirm('Supprimer définitivement votre compte ?');">
    <p>La suppression du compte retire aussi vos excursions organisées et vos réservations. Les destinations restent en base.</p>
    <button class="btn btn-danger" type="submit" name="delete_account" value="1">Supprimer mon compte</button>
</form>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
