<?php
// ============================================================
// Formulaire de destination (admin) : création ET modification.
// ============================================================

// 1. Charger les outils et vérifier l'accès
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../database/queries.php';
require_once __DIR__ . '/../../includes/validation.php';

requireAdmin();

// 2. Préparer les valeurs du formulaire
$errors = [];
$destinationId = 0;
$isEdit = false;
$pageTitle = 'Ajouter une destination';
$buttonLabel = 'Ajouter';
$form = ['name' => '', 'country' => '', 'description' => ''];

// 3. En modification, remplir le formulaire
if (isset($_GET['id'])) {
    if (!isValidId($_GET['id'])) {
        setFlash('error', 'Destination introuvable.');
        redirect('destinations.php');
    }

    $destinationId = (int) $_GET['id'];
    $form = findById('destinations', $destinationId);

    if (!$form) {
        setFlash('error', 'Destination introuvable.');
        redirect('destinations.php');
    }

    $isEdit = true;
    $pageTitle = 'Modifier une destination';
    $buttonLabel = 'Enregistrer';
}

// 4. Traiter le formulaire quand il est envoyé
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = [
        'name' => trim($_POST['name'] ?? ''),
        'country' => trim($_POST['country'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
    ];

    $errors = validateDestinationData($form);
    if (empty($errors['name']) && destinationNameExists($form['name'], $destinationId)) {
        $errors['name'] = 'Une destination porte déjà ce nom.';
    }

    if (empty($errors)) {
        try {
            if ($isEdit) {
                update('destinations', $form, ['id' => $destinationId]);
                setFlash('success', 'Destination mise à jour.');
            } else {
                create('destinations', $form);
                setFlash('success', 'Destination ajoutée.');
            }
            redirect('destinations.php');
        } catch (Exception $error) {
            setFlash('error', 'Enregistrement impossible. Le nom est peut-être déjà utilisé.');
        }
    }
}

// 5. Afficher la page
require __DIR__ . '/../../includes/header.php';
?>
<section class="hero">
    <h1><?= escapeHtml($pageTitle) ?></h1>
</section>

<form class="stack-form panel" method="POST">
    <label for="name">Nom</label>
    <input type="text" id="name" name="name" value="<?= escapeHtml($form['name']) ?>">
    <?php if (!empty($errors['name'])): ?>
        <span class="field-error"><?= escapeHtml($errors['name']) ?></span>
    <?php endif; ?>

    <label for="country">Pays</label>
    <input type="text" id="country" name="country" value="<?= escapeHtml($form['country']) ?>">
    <?php if (!empty($errors['country'])): ?>
        <span class="field-error"><?= escapeHtml($errors['country']) ?></span>
    <?php endif; ?>

    <label for="description">Description</label>
    <textarea id="description" name="description" rows="5"><?= escapeHtml($form['description']) ?></textarea>
    <?php if (!empty($errors['description'])): ?>
        <span class="field-error"><?= escapeHtml($errors['description']) ?></span>
    <?php endif; ?>

    <button class="btn" type="submit"><?= escapeHtml($buttonLabel) ?></button>
</form>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
